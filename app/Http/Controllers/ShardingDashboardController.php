<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use App\Services\ShardRouter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class ShardingDashboardController extends Controller
{
    public function __construct(
        protected CustomerService $customerService,
        protected ShardRouter $router
    ) {}

    /**
     * Display the main Sharding Learning Dashboard.
     */
    public function index(Request $request): View
    {
        $healthSummary = $this->customerService->getShardHealthSummary();
        $totalCustomers = 0;
        $healthyCount = 0;
        $unavailableCount = 0;

        foreach ($healthSummary as $shardInfo) {
            if ($shardInfo['status'] === 'healthy') {
                $healthyCount++;
                $totalCustomers += ($shardInfo['customer_count'] ?? 0);
            } else {
                $unavailableCount++;
            }
        }

        $overview = [
            'total_customers' => $totalCustomers,
            'healthy_shards' => $healthyCount,
            'unavailable_shards' => $unavailableCount,
            'shard_count' => count($healthSummary),
        ];

        return view('sharding.dashboard', [
            'overview' => $overview,
            'healthSummary' => $healthSummary,
            'shards' => $this->router->allShards(),
        ]);
    }

    /**
     * API: Get real-time cluster statistics and shard health.
     */
    public function apiStats(): JsonResponse
    {
        $healthSummary = $this->customerService->getShardHealthSummary();
        $totalCustomers = 0;
        $healthyCount = 0;
        $unavailableCount = 0;

        foreach ($healthSummary as $shardInfo) {
            if ($shardInfo['status'] === 'healthy') {
                $healthyCount++;
                $totalCustomers += ($shardInfo['customer_count'] ?? 0);
            } else {
                $unavailableCount++;
            }
        }

        return response()->json([
            'overview' => [
                'total_customers' => $totalCustomers,
                'healthy_shards' => $healthyCount,
                'unavailable_shards' => $unavailableCount,
                'shard_count' => count($healthSummary),
            ],
            'shards' => $healthSummary,
        ]);
    }

    /**
     * API: Browse customers with pagination and filtering.
     */
    public function apiCustomers(Request $request): JsonResponse
    {
        $shard = $request->query('shard', 'all');
        $search = $request->query('search');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(5, min(50, (int) $request->query('per_page', 10)));

        if ($shard !== 'all') {
            if (! $this->router->isValidShard($shard)) {
                return response()->json(['error' => "Invalid shard connection: {$shard}"], 400);
            }

            $result = $this->customerService->listCustomersOnShard($shard, $perPage, $page, $search);

            return response()->json($result);
        }

        // Cross-shard query ('all' shards selected)
        $allData = [];
        $totalAcrossShards = 0;
        $failedShards = [];

        foreach ($this->router->allShards() as $s) {
            try {
                $query = Customer::onShard($s);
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

                $totalAcrossShards += (clone $query)->count();

                // Fetch a reasonable batch from each shard to merge in memory for pagination
                $items = $query->orderBy('id', 'desc')->limit(100)->get();
                foreach ($items as $item) {
                    $arr = $item->toArray();
                    $arr['shard'] = $s;
                    $allData[] = $arr;
                }
            } catch (Throwable $e) {
                $failedShards[$s] = $e->getMessage();
            }
        }

        // Sort merged data by ID descending
        usort($allData, fn ($a, $b) => $b['id'] <=> $a['id']);

        $slice = array_slice($allData, ($page - 1) * $perPage, $perPage);
        $lastPage = (int) ceil(max(1, $totalAcrossShards) / $perPage);

        return response()->json([
            'data' => $slice,
            'total' => $totalAcrossShards,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => $lastPage,
            'shard' => 'all',
            'failed_shards' => $failedShards,
        ]);
    }

    /**
     * API: Store a new customer.
     */
    public function apiStoreCustomer(StoreCustomerRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $forcedId = $validated['forced_id'] ?? null;

        try {
            $result = $this->customerService->createCustomer([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'city' => $validated['city'] ?? null,
            ], $forcedId);

            return response()->json([
                'success' => true,
                'message' => "Customer created successfully on {$result['shard']}!",
                'customer' => $result['customer'],
                'shard' => $result['shard'],
                'routing' => $result['routing'],
            ], 201);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create customer: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * API: Targeted lookup for customer details by ID.
     */
    public function apiShowCustomer(int $id): JsonResponse
    {
        $result = $this->customerService->findCustomerById($id);

        if (! $result) {
            $expectedShard = $this->router->resolveShard($id);

            return response()->json([
                'found' => false,
                'message' => "Customer with ID {$id} was not found on {$expectedShard}.",
                'routing' => $this->router->explainRouting($id),
            ], 404);
        }

        return response()->json([
            'found' => true,
            'customer' => $result['customer'],
            'shard' => $result['shard'],
            'routing' => $result['routing'],
        ]);
    }

    /**
     * API: Update customer.
     */
    public function apiUpdateCustomer(UpdateCustomerRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->customerService->updateCustomer($id, $validated);

        if (! $result) {
            return response()->json(['error' => "Customer ID {$id} not found."], 404);
        }

        return response()->json([
            'success' => true,
            'message' => "Customer updated on {$result['shard']}.",
            'customer' => $result['customer'],
            'shard' => $result['shard'],
        ]);
    }

    /**
     * API: Delete customer.
     */
    public function apiDeleteCustomer(int $id): JsonResponse
    {
        $deleted = $this->customerService->deleteCustomer($id);

        if (! $deleted) {
            return response()->json(['error' => "Customer ID {$id} not found."], 404);
        }

        return response()->json([
            'success' => true,
            'message' => "Customer ID {$id} deleted from {$this->router->resolveShard($id)}.",
        ]);
    }

    /**
     * API: Run one of the 6 Interactive Query Experiments.
     */
    public function apiRunExperiment(Request $request): JsonResponse
    {
        $experiment = $request->input('experiment');

        return match ($experiment) {
            'find_by_id' => $this->runFindByIdExperiment((int) $request->input('customer_id', 100)),
            'list_on_shard' => $this->runListOnShardExperiment((string) $request->input('shard', 'shard_0')),
            'count_all_shards' => $this->runCountAllShardsExperiment(),
            'scatter_gather_search' => $this->runScatterGatherExperiment((string) $request->input('term', 'a')),
            'compare_lookup' => $this->runCompareLookupExperiment((int) $request->input('customer_id', 100)),
            'aggregate_cities' => $this->runAggregateCitiesExperiment((string) $request->input('shard', 'all')),
            default => response()->json(['error' => 'Unknown experiment.'], 400),
        };
    }

    /**
     * Experiment 1: Targeted single-shard lookup by ID.
     */
    protected function runFindByIdExperiment(int $customerId): JsonResponse
    {
        $expectedShard = $this->router->resolveShard($customerId);
        $explanation = $this->router->explainRouting($customerId);

        $start = hrtime(true);
        $record = DB::connection($expectedShard)
            ->table('customers')
            ->where('id', $customerId)
            ->first();
        $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);

        $sqlTemplate = 'SELECT * FROM customers WHERE id = ? LIMIT 1; [Bind: '.$customerId.']';

        return response()->json([
            'experiment_name' => '1. Targeted Shard Lookup by ID',
            'routing_explanation' => $explanation['explanation'],
            'shards_queried' => [$expectedShard],
            'db_calls_count' => 1,
            'execution_time_ms' => $elapsedMs,
            'records_count' => $record ? 1 : 0,
            'sql_template' => $sqlTemplate,
            'results' => $record ? [array_merge((array) $record, ['shard' => $expectedShard])] : [],
            'concept_notes' => 'Because we know the Sharding Key (customer_id), the application routes directly to exactly 1 database shard. Other shards receive 0 queries, preserving their resources.',
        ]);
    }

    /**
     * Experiment 2: List customers on one specific shard.
     */
    protected function runListOnShardExperiment(string $shard): JsonResponse
    {
        if (! $this->router->isValidShard($shard)) {
            $shard = 'shard_0';
        }

        $start = hrtime(true);
        $records = DB::connection($shard)
            ->table('customers')
            ->orderBy('id', 'desc')
            ->limit(10)
            ->get();
        $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);

        $sqlTemplate = 'SELECT * FROM customers ORDER BY id DESC LIMIT 10; (Connection: '.$shard.')';

        $mapped = collect($records)->map(fn ($r) => array_merge((array) $r, ['shard' => $shard]))->toArray();

        return response()->json([
            'experiment_name' => "2. List Customers on [{$shard}]",
            'routing_explanation' => "Querying specifically the independent database [{$shard}] without touching any other shard.",
            'shards_queried' => [$shard],
            'db_calls_count' => 1,
            'execution_time_ms' => $elapsedMs,
            'records_count' => count($mapped),
            'sql_template' => $sqlTemplate,
            'results' => $mapped,
            'concept_notes' => 'When a query specifies a single shard, it executes with standard MySQL speed and zero cross-shard coordination overhead.',
        ]);
    }

    /**
     * Experiment 3: Count customers across all shards.
     */
    protected function runCountAllShardsExperiment(): JsonResponse
    {
        $start = hrtime(true);
        $results = [];
        $total = 0;
        $shardsQueried = [];

        foreach ($this->router->allShards() as $shard) {
            $shardsQueried[] = $shard;
            try {
                $count = DB::connection($shard)->table('customers')->count();
                $total += $count;
                $results[] = [
                    'shard' => $shard,
                    'database' => config("database.connections.{$shard}.database"),
                    'customer_count' => $count,
                    'status' => 'healthy',
                ];
            } catch (Throwable $e) {
                $results[] = [
                    'shard' => $shard,
                    'database' => config("database.connections.{$shard}.database"),
                    'customer_count' => null,
                    'status' => 'unavailable',
                    'error' => $e->getMessage(),
                ];
            }
        }

        $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);

        return response()->json([
            'experiment_name' => '3. Count Customers Across All Shards',
            'routing_explanation' => 'Sent independent COUNT(*) queries to all 4 shards and aggregated the total in the application layer.',
            'shards_queried' => $shardsQueried,
            'db_calls_count' => count($shardsQueried),
            'execution_time_ms' => $elapsedMs,
            'records_count' => $total,
            'sql_template' => 'SELECT COUNT(*) FROM customers; (Executed once on each shard)',
            'results' => $results,
            'concept_notes' => 'Global aggregate queries (like COUNT, SUM, AVG) cannot be executed by MySQL across multiple physical servers. The application must perform a Scatter-Gather: query each shard independently and sum the numbers.',
        ]);
    }

    /**
     * Experiment 4: Scatter-gather search across all shards.
     */
    protected function runScatterGatherExperiment(string $term): JsonResponse
    {
        $start = hrtime(true);
        $data = $this->customerService->searchCustomersAcrossShards($term, 15);
        $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);

        $shardsQueried = $this->router->allShards();

        return response()->json([
            'experiment_name' => '4. Scatter-Gather Search Across All Shards',
            'routing_explanation' => "Searching for '{$term}' without an ID requires scattering the query across all available shards and gathering the results.",
            'shards_queried' => $shardsQueried,
            'db_calls_count' => count($shardsQueried),
            'execution_time_ms' => $elapsedMs,
            'records_count' => count($data['results']),
            'sql_template' => 'SELECT * FROM customers WHERE name LIKE ? OR email LIKE ? OR city LIKE ? LIMIT 15; [Scatter across all 4 shards]',
            'results' => $data['results'],
            'failed_shards' => $data['failed_shards'],
            'concept_notes' => 'When searching without the Shard Key (e.g. searching by name or city), the application does not know which shard holds the record. It must broadcast the query to EVERY shard (Scatter-Gather). In production, large-scale systems use dedicated search engines (Elasticsearch/Meilisearch) to avoid scattering.',
        ]);
    }

    /**
     * Experiment 5: Side-by-side comparison of Targeted vs Scatter-Gather lookup.
     */
    protected function runCompareLookupExperiment(int $customerId): JsonResponse
    {
        $expectedShard = $this->router->resolveShard($customerId);

        // 1. Targeted lookup
        $t1 = hrtime(true);
        $targetedRecord = DB::connection($expectedShard)->table('customers')->where('id', $customerId)->first();
        $targetedTime = round((hrtime(true) - $t1) / 1e6, 2);

        // 2. Scatter-gather lookup (pretending we don't know the shard)
        $t2 = hrtime(true);
        $scatterResults = [];
        $scatterCalls = 0;
        foreach ($this->router->allShards() as $shard) {
            $scatterCalls++;
            try {
                $rec = DB::connection($shard)->table('customers')->where('id', $customerId)->first();
                if ($rec) {
                    $scatterResults[] = array_merge((array) $rec, ['shard' => $shard]);
                }
            } catch (Throwable) {
                // Ignore failure for comparison
            }
        }
        $scatterTime = round((hrtime(true) - $t2) / 1e6, 2);

        return response()->json([
            'experiment_name' => '5. Targeted Lookup vs Scatter-Gather Lookup',
            'routing_explanation' => "Comparison for Customer ID {$customerId}: Targeted routes directly to {$expectedShard} (1 call). Scatter-gather queries every shard (4 calls).",
            'shards_queried' => $this->router->allShards(),
            'db_calls_count' => 1 + $scatterCalls,
            'execution_time_ms' => round($targetedTime + $scatterTime, 2),
            'records_count' => $targetedRecord ? 1 : 0,
            'sql_template' => 'Targeted: SELECT * FROM customers WHERE id = ? on '.$expectedShard.' (1 call) vs Scatter: SELECT on ALL 4 shards (4 calls)',
            'comparison' => [
                'targeted' => [
                    'shard_queried' => $expectedShard,
                    'database_calls' => 1,
                    'latency_ms' => $targetedTime,
                    'found' => (bool) $targetedRecord,
                ],
                'scatter_gather' => [
                    'shards_queried' => 'All 4 Shards',
                    'database_calls' => $scatterCalls,
                    'latency_ms' => $scatterTime,
                    'found' => count($scatterResults) > 0,
                ],
                'efficiency_gain' => $scatterCalls > 0 ? 'Targeted lookup made 75% fewer database calls and preserved shard I/O capacity.' : 'N/A',
            ],
            'results' => $targetedRecord ? [array_merge((array) $targetedRecord, ['shard' => $expectedShard])] : [],
            'concept_notes' => 'Targeted lookups scale with O(1) shard load. Scatter-gather lookups scale with O(N) shard load where N is the number of shards. If you have 100 shards, a scatter-gather places load on 100 servers for a single request!',
        ]);
    }

    /**
     * Experiment 6: Aggregate report (Customers grouped by City).
     */
    protected function runAggregateCitiesExperiment(string $shard): JsonResponse
    {
        $start = hrtime(true);
        $dbCalls = 0;
        $shardsQueried = [];
        $cityCounts = [];

        $targetShards = ($shard === 'all' || ! $this->router->isValidShard($shard))
            ? $this->router->allShards()
            : [$shard];

        foreach ($targetShards as $s) {
            $shardsQueried[] = $s;
            $dbCalls++;
            try {
                $rows = DB::connection($s)->table('customers')
                    ->select('city', DB::raw('COUNT(*) as total'))
                    ->whereNotNull('city')
                    ->groupBy('city')
                    ->get();

                foreach ($rows as $row) {
                    $city = $row->city;
                    $cityCounts[$city] = ($cityCounts[$city] ?? 0) + (int) $row->total;
                }
            } catch (Throwable) {
                // Ignore failed shard
            }
        }

        $elapsedMs = round((hrtime(true) - $start) / 1e6, 2);

        // Sort descending by total
        arsort($cityCounts);

        $results = [];
        foreach ($cityCounts as $city => $total) {
            $results[] = [
                'city' => $city,
                'customer_count' => $total,
            ];
        }

        return response()->json([
            'experiment_name' => '6. Aggregate Report: Customers by City',
            'routing_explanation' => $shard === 'all'
                ? 'Executed GROUP BY city on each shard individually, then merged and summed the totals in the Laravel application.'
                : "Executed GROUP BY city strictly on [{$shard}].",
            'shards_queried' => $shardsQueried,
            'db_calls_count' => $dbCalls,
            'execution_time_ms' => $elapsedMs,
            'records_count' => count($results),
            'sql_template' => 'SELECT city, COUNT(*) as total FROM customers WHERE city IS NOT NULL GROUP BY city;',
            'results' => $results,
            'concept_notes' => 'In a single database, MySQL handles aggregation natively in C++. In a sharded database, the database engine cannot aggregate across network boundaries. The application or a dedicated analytical warehouse (OLAP / ClickHouse / BigQuery) must perform the merge.',
        ]);
    }
}
