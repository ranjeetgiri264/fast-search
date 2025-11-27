<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Engine\Indexer;
use Illuminate\Support\Facades\DB;

class IndexCommand extends Command
{
    protected $signature = 'search:index 
                            {--model= : Index specific model class}
                            {--chunk=500 : Number of records to process per chunk}
                            {--force : Force re-index even if already indexed}';

    protected $description = 'Rebuild full search index for all models or specific model';

    public function handle()
    {
        $chunkSize = (int) $this->option('chunk');
        $specificModel = $this->option('model');
        $force = $this->option('force');

        // Get models to index
        $models = $this->getModelsToIndex($specificModel);

        if (empty($models)) {
            $this->warn('No models found to index.');
            $this->info('Make sure your models use the Searchable trait or are listed in config/fast-search.php');
            return 0;
        }

        $this->info('Starting bulk indexing...');
        $this->newLine();

        $totalIndexed = 0;
        $startTime = microtime(true);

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

            $this->info("Indexing {$modelClass}: {$count} records");
            
            $bar = $this->output->createProgressBar($count);
            $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% %elapsed:6s%/%estimated:-6s% %memory:6s%');
            $bar->start();

            $indexed = 0;
            $errors = [];
            
            $modelClass::chunk($chunkSize, function ($models) use (&$indexed, &$errors, $bar, $modelClass) {
                try {
                    // Use bulk indexing for 5-10x better performance
                    // If bulk operation fails, exception will be thrown (no fallback to one-by-one)
                    $count = Indexer::bulkIndexModels($models, $modelClass);
                    $indexed += $count;
                    
                    // Advance progress bar by number of successfully indexed records
                    for ($i = 0; $i < $count; $i++) {
                        $bar->advance();
                    }
                    
                    // If some records failed during processing, advance bar for them too
                    $failed = count($models) - $count;
                    for ($i = 0; $i < $failed; $i++) {
                        $bar->advance();
                    }
                } catch (\Exception $e) {
                    // If bulk operation fails, show error and continue with next chunk
                    // No fallback to one-by-one indexing - bulk operation failed completely
                    $modelIds = $models->pluck('id')->toArray();
                    $errorMsg = "Bulk indexing failed for chunk (IDs: " . implode(', ', $modelIds) . "): " . $e->getMessage();
                    $errors[] = $errorMsg;
                    
                    $this->newLine();
                    $this->error($errorMsg);
                    $this->warn("No records were updated in this chunk. Continuing with next chunk...");
                    
                    // Advance progress bar for all models in this chunk (they failed)
                    for ($i = 0; $i < count($models); $i++) {
                        $bar->advance();
                    }
                }
            });
            
            // Show summary of errors if any
            if (!empty($errors)) {
                $this->newLine();
                $this->warn("⚠ " . count($errors) . " chunk(s) failed during bulk indexing.");
                $this->warn("Failed chunks were not indexed (no fallback to one-by-one).");
            }

            $bar->finish();
            $this->newLine();
            $this->info("  ✓ Indexed {$indexed} records");
            $this->newLine();

            $totalIndexed += $indexed;
        }

        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 2);

        $this->newLine();
        $this->info("✓ Indexing complete!");
        $this->info("  Total records indexed: {$totalIndexed}");
        $this->info("  Time taken: {$duration} seconds");
        $this->info("  Average: " . round($totalIndexed / max($duration, 1), 2) . " records/second");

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
