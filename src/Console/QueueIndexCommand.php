<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Engine\Indexer;
use Developer\FastSearch\Jobs\IndexModelJob;
use Illuminate\Support\Facades\Config;

class QueueIndexCommand extends Command
{
    protected $signature = 'search:index:queue 
                            {--model= : Queue specific model class}
                            {--chunk=100 : Number of records to process per chunk}';

    protected $description = 'Queue indexing jobs for large datasets (recommended for 10k+ records)';

    public function handle()
    {
        $specificModel = $this->option('model');
        $chunkSize = (int) $this->option('chunk');
        
        // Get models to index
        $models = $this->getModelsToIndex($specificModel);
        
        if (empty($models)) {
            $this->warn('No models found to index.');
            $this->info('Make sure your models use the Searchable trait or are listed in config/fast-search.php');
            return 0;
        }
        
        $totalQueued = 0;
        $connection = config('fast-search.queue.connection');
        $queueName = config('fast-search.queue.queue', 'default');
        
        $this->info('Queuing indexing jobs...');
        $this->newLine();
        
        foreach ($models as $modelClass) {
            if (!class_exists($modelClass)) {
                $this->warn("Model class {$modelClass} does not exist. Skipping.");
                continue;
            }
            
            $count = $modelClass::count();
            
            if ($count === 0) {
                $this->info("Skipping {$modelClass}: No records found.");
                continue;
            }
            
            $this->info("Queuing {$modelClass}: {$count} records");
            
            $bar = $this->output->createProgressBar($count);
            $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s%');
            $bar->start();
            
            $queued = 0;
            $modelClass::chunk($chunkSize, function ($models) use (&$queued, &$totalQueued, $connection, $queueName, $bar) {
                foreach ($models as $model) {
                    try {
                        // Use proper Job class for better compatibility
                        $job = new IndexModelJob($model);
                        
                        // Set connection and queue name from config
                        if ($connection) {
                            $job->onConnection($connection);
                        }
                        $job->onQueue($queueName);
                        
                        // Dispatch the job
                        dispatch($job);
                        
                        $queued++;
                        $totalQueued++;
                        $bar->advance();
                    } catch (\Exception $e) {
                        $this->newLine();
                        $this->error("Error queuing model ID {$model->id}: " . $e->getMessage());
                        $bar->advance();
                    }
                }
            });
            
            $bar->finish();
            $this->newLine();
            $this->info("  ✓ Queued {$queued} jobs");
            $this->newLine();
        }
        
        $this->newLine();
        $this->info("✓ Queued {$totalQueued} indexing jobs total.");
        $this->info("Run queue worker: php artisan queue:work");
        $this->info("Or for specific queue: php artisan queue:work --queue={$queueName}");
        
        return 0;
    }
    
    /**
     * Get models to index
     */
    private function getModelsToIndex(?string $specificModel = null): array
    {
        $models = [];

        // If specific model provided, use only that
        if ($specificModel) {
            if (class_exists($specificModel)) {
                return [$specificModel];
            }
            $this->error("Model class {$specificModel} does not exist.");
            return [];
        }

        // Get models from config
        $configModels = config('fast-search.models', []);
        if (!empty($configModels)) {
            $models = array_merge($models, $configModels);
        }

        // Also find models that use Searchable trait (if possible)
        // This is a fallback if models aren't in config
        if (empty($models)) {
            $this->warn('No models found in config/fast-search.php');
            $this->info('Tip: Add your models to config/fast-search.php or use --model option');
        }

        return array_unique($models);
    }
}


