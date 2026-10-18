<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * ShardRouter is responsible for mapping a customer ID to its designated database shard.
 *
 * Routing Strategy (Educational Modulo Allocation):
 * shard_id = customer_id % 4
 *
 * Remainder 0 -> shard_0
 * Remainder 1 -> shard_1
 * Remainder 2 -> shard_2
 * Remainder 3 -> shard_3
 */
class ShardRouter
{
    /**
     * The supported database shard connection names.
     *
     * @var array<int, string>
     */
    protected array $shards = [
        0 => 'shard_0',
        1 => 'shard_1',
        2 => 'shard_2',
        3 => 'shard_3',
    ];

    /**
     * Resolve the database connection name for a given customer ID.
     *
     * @return string Connection name (e.g. 'shard_0')
     */
    public function resolveShard(int $customerId): string
    {
        $index = $this->getShardIndex($customerId);

        return $this->shards[$index];
    }

    /**
     * Calculate the numeric shard index for a given customer ID.
     *
     * @return int Shard index (0, 1, 2, or 3)
     */
    public function getShardIndex(int $customerId): int
    {
        if ($customerId < 0) {
            throw new InvalidArgumentException('Customer ID must be a non-negative integer.');
        }

        return $customerId % count($this->shards);
    }

    /**
     * Get a list of all configured shard connection names.
     *
     * @return array<int, string>
     */
    public function allShards(): array
    {
        return array_values($this->shards);
    }

    /**
     * Total number of shards in this cluster.
     */
    public function shardCount(): int
    {
        return count($this->shards);
    }

    /**
     * Check if a connection name is a valid configured shard.
     */
    public function isValidShard(string $connection): bool
    {
        return in_array($connection, $this->shards, true);
    }

    /**
     * Provide a human-readable and structured explanation of the routing calculation.
     *
     * @return array{customer_id: int, shard_index: int, connection: string, database: string|null, calculation: string, explanation: string}
     */
    public function explainRouting(int $customerId): array
    {
        $index = $this->getShardIndex($customerId);
        $connection = $this->shards[$index];
        $database = config("database.connections.{$connection}.database");

        return [
            'customer_id' => $customerId,
            'shard_index' => $index,
            'connection' => $connection,
            'database' => $database,
            'calculation' => "{$customerId} % 4 = {$index}",
            'explanation' => "Customer ID {$customerId} divided by 4 leaves remainder {$index}. Routing to {$connection} ({$database}).",
        ];
    }
}
