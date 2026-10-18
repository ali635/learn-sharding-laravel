<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class CustomerService
{
    public function __construct(
        public ShardRouter $router,
        public CustomerIdAllocator $allocator,
    ) {}

    /**
     * Create a new customer on the appropriate shard.
     *
     * @param  array{name: string, email: string, city?: string|null}  $data
     * @param  int|null  $forcedId  Optional ID to use instead of generating one
     * @return array{customer: Customer, shard: string, routing: array}
     */
    public function createCustomer(array $data, ?int $forcedId = null): array
    {
        $id = $forcedId ?? $this->allocator->getNextId();
        $shard = $this->router->resolveShard($id);

        $customer = new Customer;
        $customer->setConnection($shard);
        $customer->id = $id;
        $customer->name = $data['name'];
        $customer->email = $data['email'];
        $customer->city = $data['city'] ?? null;
        $customer->save();

        return [
            'customer' => $customer,
            'shard' => $shard,
            'routing' => $this->router->explainRouting($id),
        ];
    }

    /**
     * Find a customer by ID using targeted single-shard lookup.
     *
     * @return array{customer: Customer, shard: string, routing: array}|null
     */
    public function findCustomerById(int $id): ?array
    {
        $shard = $this->router->resolveShard($id);

        $customer = Customer::onShard($shard)->find($id);

        if (! $customer) {
            return null;
        }

        return [
            'customer' => $customer,
            'shard' => $shard,
            'routing' => $this->router->explainRouting($id),
        ];
    }

    /**
     * Update an existing customer on their destination shard.
     *
     * @param  array{name?: string, email?: string, city?: string|null}  $data
     * @return array{customer: Customer, shard: string, routing: array}|null
     */
    public function updateCustomer(int $id, array $data): ?array
    {
        $shard = $this->router->resolveShard($id);
        $customer = Customer::onShard($shard)->find($id);

        if (! $customer) {
            return null;
        }

        if (isset($data['name'])) {
            $customer->name = $data['name'];
        }
        if (isset($data['email'])) {
            $customer->email = $data['email'];
        }
        if (array_key_exists('city', $data)) {
            $customer->city = $data['city'];
        }

        $customer->save();

        return [
            'customer' => $customer,
            'shard' => $shard,
            'routing' => $this->router->explainRouting($id),
        ];
    }

    /**
     * Delete a customer from their designated shard.
     */
    public function deleteCustomer(int $id): bool
    {
        $shard = $this->router->resolveShard($id);
        $customer = Customer::onShard($shard)->find($id);

        if (! $customer) {
            return false;
        }

        return (bool) $customer->delete();
    }

    /**
     * List customers on a specific shard with pagination and search.
     *
     * @return array{data: array<int, array>, total: int, per_page: int, current_page: int, last_page: int, shard: string}
     */
    public function listCustomersOnShard(string $shard, int $perPage = 15, int $page = 1, ?string $search = null): array
    {
        if (! $this->router->isValidShard($shard)) {
            throw new InvalidArgumentException("Invalid shard connection: {$shard}");
        }

        try {
            $query = Customer::onShard($shard);

            if ($search) {
                $query->where(function ($q) use ($search) {
                    if (is_numeric($search)) {
                        $q->where('id', (int) $search);
                    }
                    $q->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            }

            $total = (clone $query)->count();
            $items = $query->orderBy('id', 'desc')
                ->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get()
                ->map(fn (Customer $c) => array_merge($c->toArray(), ['shard' => $shard]))
                ->toArray();

            $lastPage = (int) ceil(max(1, $total) / $perPage);

            return [
                'data' => $items,
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => $lastPage,
                'shard' => $shard,
            ];
        } catch (Throwable $e) {
            return [
                'data' => [],
                'total' => 0,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => 1,
                'shard' => $shard,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Count customers on each shard.
     *
     * @return array<string, array{count: int|null, status: string, error?: string}>
     */
    public function countCustomersPerShard(): array
    {
        $counts = [];

        foreach ($this->router->allShards() as $shard) {
            try {
                $count = (int) DB::connection($shard)->table('customers')->count();
                $counts[$shard] = [
                    'count' => $count,
                    'status' => 'healthy',
                ];
            } catch (Throwable $e) {
                $counts[$shard] = [
                    'count' => null,
                    'status' => 'unavailable',
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $counts;
    }

    /**
     * Search customers on a specific shard.
     *
     * @return array<int, array>
     */
    public function searchCustomersOnShard(string $shard, string $term, int $limit = 20): array
    {
        try {
            return Customer::onShard($shard)
                ->where(function ($q) use ($term) {
                    if (is_numeric($term)) {
                        $q->where('id', (int) $term);
                    }
                    $q->orWhere('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('city', 'like', "%{$term}%");
                })
                ->limit($limit)
                ->get()
                ->map(fn (Customer $c) => array_merge($c->toArray(), ['shard' => $shard]))
                ->toArray();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Scatter-gather search across all shards.
     * Queries each shard independently, annotates with shard name, and aggregates results.
     *
     * @return array{results: array<int, array>, healthy_shards: array<string>, failed_shards: array<string, string>, total_matches: int}
     */
    public function searchCustomersAcrossShards(string $term, int $limit = 50): array
    {
        $results = [];
        $healthy = [];
        $failed = [];

        foreach ($this->router->allShards() as $shard) {
            try {
                $shardResults = $this->searchCustomersOnShard($shard, $term, $limit);
                $healthy[] = $shard;
                $results = array_merge($results, $shardResults);
            } catch (Throwable $e) {
                $failed[$shard] = $e->getMessage();
            }
        }

        // Slice to the global limit
        $truncated = array_slice($results, 0, $limit);

        return [
            'results' => $truncated,
            'healthy_shards' => $healthy,
            'failed_shards' => $failed,
            'total_matches' => count($results),
        ];
    }

    /**
     * Inspect cluster health, connection latencies, MySQL versions, and record counts.
     *
     * @return array<string, array{
     *     shard: string,
     *     status: string,
     *     database: string|null,
     *     host: string|null,
     *     port: int|string|null,
     *     mysql_version: string|null,
     *     customer_count: int|null,
     *     latency_ms: float|null,
     *     error: string|null
     * }>
     */
    public function getShardHealthSummary(): array
    {
        $summary = [];

        foreach ($this->router->allShards() as $shard) {
            $config = config("database.connections.{$shard}", []);
            $host = $config['host'] ?? '127.0.0.1';
            $port = $config['port'] ?? 3306;
            $database = $config['database'] ?? null;

            $start = hrtime(true);
            try {
                $versionRow = DB::connection($shard)->select('SELECT VERSION() as v, DATABASE() as db');
                $version = $versionRow[0]->v ?? 'Unknown';
                $dbName = $versionRow[0]->db ?? $database;
                $count = (int) DB::connection($shard)->table('customers')->count();
                $latencyMs = round((hrtime(true) - $start) / 1e6, 2);

                $summary[$shard] = [
                    'shard' => $shard,
                    'status' => 'healthy',
                    'database' => $dbName,
                    'host' => $host,
                    'port' => $port,
                    'mysql_version' => $version,
                    'customer_count' => $count,
                    'latency_ms' => $latencyMs,
                    'error' => null,
                ];
            } catch (Throwable $e) {
                $latencyMs = round((hrtime(true) - $start) / 1e6, 2);
                $summary[$shard] = [
                    'shard' => $shard,
                    'status' => 'unavailable',
                    'database' => $database,
                    'host' => $host,
                    'port' => $port,
                    'mysql_version' => null,
                    'customer_count' => null,
                    'latency_ms' => $latencyMs,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return $summary;
    }
}
