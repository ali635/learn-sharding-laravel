<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * CustomerIdAllocator generates globally unique, monotonically increasing customer IDs
 * compatible with the educational modulo routing strategy (customer_id % 4 = shard_id).
 *
 * Why this is necessary in Sharded Systems:
 * If each MySQL shard used standard AUTO_INCREMENT independently, multiple shards would produce
 * duplicate IDs (e.g. Shard 0 produces ID 1, Shard 1 also produces ID 1).
 * Furthermore, an ID of 1 on Shard 0 would violate the formula 1 % 4 = 1.
 *
 * Our central allocator ensures every ID is unique across the entire cluster and cycles evenly
 * through all four shards: 100 (shard 0), 101 (shard 1), 102 (shard 2), 103 (shard 3)...
 */
class CustomerIdAllocator
{
    protected string $sequenceFilePath;

    public function __construct(
        protected ShardRouter $router,
        ?string $storagePath = null
    ) {
        $this->sequenceFilePath = $storagePath ?? storage_path('app/customer_id_sequence.txt');
    }

    /**
     * Get the next globally unique customer ID in the global sequence.
     */
    public function getNextId(): int
    {
        return $this->incrementSequence();
    }

    /**
     * Get the next globally unique customer ID specifically allocated for a designated shard.
     *
     * @param  int  $targetShardIndex  (0, 1, 2, or 3)
     */
    public function getNextIdForShard(int $targetShardIndex): int
    {
        if ($targetShardIndex < 0 || $targetShardIndex >= $this->router->shardCount()) {
            $targetShardIndex = 0;
        }

        // Loop until an ID is found that matches the target shard
        while (true) {
            $candidateId = $this->incrementSequence();
            if ($this->router->getShardIndex($candidateId) === $targetShardIndex) {
                return $candidateId;
            }
        }
    }

    /**
     * Atomically increment and return the sequence number.
     */
    protected function incrementSequence(): int
    {
        $dir = dirname($this->sequenceFilePath);
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true, true);
        }

        $fp = fopen($this->sequenceFilePath, 'c+');
        if (! $fp) {
            return $this->findClusterMaxId() + 1;
        }

        try {
            flock($fp, LOCK_EX);

            $currentVal = trim((string) stream_get_contents($fp));

            if ($currentVal === '' || ! is_numeric($currentVal)) {
                // Initialize sequence based on highest existing ID across shards, or default to 100
                $highestExisting = $this->findClusterMaxId();
                $nextVal = max(100, $highestExisting + 1);
            } else {
                $nextVal = (int) $currentVal + 1;
            }

            // Rewind and write updated sequence value
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, (string) $nextVal);
            fflush($fp);

            flock($fp, LOCK_UN);
            fclose($fp);

            return $nextVal;
        } catch (Throwable) {
            if (is_resource($fp)) {
                flock($fp, LOCK_UN);
                fclose($fp);
            }

            return $this->findClusterMaxId() + 1;
        }
    }

    /**
     * Query all available shards to find the maximum existing customer ID.
     */
    public function findClusterMaxId(): int
    {
        $maxId = 99; // Default starting floor so first generated ID is 100

        foreach ($this->router->allShards() as $shardConnection) {
            try {
                $res = DB::connection($shardConnection)->table('customers')->max('id');
                if ($res !== null && (int) $res > $maxId) {
                    $maxId = (int) $res;
                }
            } catch (Throwable) {
                // Ignore unreachable shards or missing tables during initial boot
            }
        }

        return $maxId;
    }
}
