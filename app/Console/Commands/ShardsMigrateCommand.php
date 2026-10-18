<?php

namespace App\Console\Commands;

use App\Services\ShardRouter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

class ShardsMigrateCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'shards:migrate {--shard= : Migrate a specific shard only}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run shard migrations independently across all four MySQL shards';

    /**
     * Execute the console command.
     */
    public function handle(ShardRouter $router): int
    {
        $specificShard = $this->option('shard');
        $shards = $specificShard ? [$specificShard] : $router->allShards();

        $this->info('Starting independent migrations across database shards...');
        $this->line(str_repeat('-', 60));

        $hasFailures = false;

        foreach ($shards as $shard) {
            $this->output->write("Migrating [{$shard}] ... ");

            try {
                // Verify basic connectivity first
                DB::connection($shard)->select('SELECT 1');

                // Run migration targeting the shard migration directory
                $exitCode = Artisan::call('migrate', [
                    '--database' => $shard,
                    '--path' => 'database/migrations/shards',
                    '--force' => true,
                ]);

                if ($exitCode === 0) {
                    $this->info('SUCCESS');
                    $output = trim(Artisan::output());
                    if ($output) {
                        $this->line("  > {$output}");
                    }
                } else {
                    $this->error('FAILED');
                    $this->line('  > '.trim(Artisan::output()));
                    $hasFailures = true;
                }
            } catch (Throwable $e) {
                $this->error('CONNECTION ERROR');
                $this->line("  > Error: {$e->getMessage()}");
                $hasFailures = true;
            }
        }

        $this->line(str_repeat('-', 60));

        if ($hasFailures) {
            $this->warn('Some shards encountered migration failures. Check the errors above.');

            return self::FAILURE;
        }

        $this->info('All shards migrated successfully!');

        return self::SUCCESS;
    }
}
