<?php

namespace App\Console\Commands;

use App\Services\CustomerService;
use App\Services\ShardRouter;
use Illuminate\Console\Command;

class ShardsSeedCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shards:seed {--count=100 : Number of test customers to generate across all shards}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed fictional test customers evenly distributed across all four MySQL shards';

    protected array $firstNames = [
        'Ahmed', 'Sara', 'Omar', 'Fatima', 'Youssef', 'Nour', 'Khaled', 'Laila',
        'Zaid', 'Mona', 'Tariq', 'Huda', 'Karim', 'Amina', 'Sami', 'Rania',
        'Adam', 'Salma', 'Bilal', 'Yasmin', 'Liam', 'Emma', 'Noah', 'Olivia',
        'Ethan', 'Sophia', 'Lucas', 'Mia', 'Alexander', 'Isabella',
    ];

    protected array $lastNames = [
        'Al-Mansoor', 'Hassan', 'Khalil', 'Nasser', 'Suleiman', 'Farouk', 'Khoury', 'Zahrani',
        'Smith', 'Johnson', 'Williams', 'Brown', 'Jones', 'Miller', 'Davis', 'Wilson',
        'Anderson', 'Taylor', 'Thomas', 'Moore', 'Martin', 'Jackson', 'Thompson', 'White',
    ];

    protected array $cities = [
        'Riyadh', 'Jeddah', 'Dammam', 'Dubai', 'Abu Dhabi', 'Cairo', 'Alexandria', 'Amman',
        'London', 'Manchester', 'New York', 'San Francisco', 'Chicago', 'Toronto', 'Berlin',
    ];

    /**
     * Execute the console command.
     */
    public function handle(CustomerService $customerService, ShardRouter $router): int
    {
        $count = (int) $this->option('count');
        if ($count <= 0) {
            $this->error('The count option must be a positive integer.');

            return self::FAILURE;
        }

        $this->info("Seeding {$count} customers across all four shards...");

        $distribution = [
            'shard_0' => 0,
            'shard_1' => 0,
            'shard_2' => 0,
            'shard_3' => 0,
        ];

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        for ($i = 0; $i < $count; $i++) {
            $firstName = $this->firstNames[array_rand($this->firstNames)];
            $lastName = $this->lastNames[array_rand($this->lastNames)];
            $fullName = "{$firstName} {$lastName}";
            $city = $this->cities[array_rand($this->cities)];

            // Generate an ID to guarantee deterministic routing and uniqueness
            $id = $customerService->allocator->getNextId();
            $shard = $router->resolveShard($id);

            // Clean, guaranteed unique email per ID
            $cleanName = strtolower(preg_replace('/[^a-z0-9]/i', '', $firstName));
            $email = "{$cleanName}.{$id}@example.com";

            $customerService->createCustomer([
                'name' => $fullName,
                'email' => $email,
                'city' => $city,
            ], $id);

            $distribution[$shard]++;
            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->info('Seeding completed successfully! Distribution report:');
        $headers = ['Shard', 'Target Database', 'Records Seeded in this Batch', 'Shard Total Count'];

        $summary = $customerService->countCustomersPerShard();

        $rows = [];
        foreach ($router->allShards() as $shard) {
            $dbName = config("database.connections.{$shard}.database");
            $batchCreated = $distribution[$shard];
            $totalCount = $summary[$shard]['count'] ?? 'N/A';
            $rows[] = [$shard, $dbName, $batchCreated, $totalCount];
        }

        $this->table($headers, $rows);

        return self::SUCCESS;
    }
}
