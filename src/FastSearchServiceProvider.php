<?php

namespace Developer\FastSearch;

use Illuminate\Support\ServiceProvider;
use Developer\FastSearch\Console\IndexCommand;
use Developer\FastSearch\Console\FlushCommand;
use Developer\FastSearch\Console\StatusCommand;
use Developer\FastSearch\Console\ViewIndexCommand;
use Developer\FastSearch\Console\QueueIndexCommand;
use Developer\FastSearch\Console\ManageStopwordsCommand;
use Developer\FastSearch\Console\ManageSynonymsCommand;
use Developer\FastSearch\Console\AnalyzeSearchCommand;

class FastSearchServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/fast-search.php', 'fast-search');
    }

    public function boot()
    {
        // Publish config
        $this->publishes([
            __DIR__.'/../config/fast-search.php' => config_path('fast-search.php'),
        ], 'config');

        // Publish migrations
        if ($this->app->runningInConsole()) {
            // Define all migrations with their target filenames
            $migrations = [
                '2024_01_01_000000_create_search_index_table.php' => 'create_search_index_table.php',
                '2024_01_01_000001_create_stopwords_table.php' => 'create_stopwords_table.php',
                '2024_01_01_000002_create_synonyms_table.php' => 'create_synonyms_table.php',
                '2024_01_01_000003_create_search_analytics_table.php' => 'create_search_analytics_table.php',
                '2024_01_01_000004_optimize_search_index_table.php' => 'optimize_search_index_table.php',
                '2024_01_01_000005_add_partitioning_to_search_index.php' => 'add_partitioning_to_search_index.php',
            ];
            
            // Build migration publish array with proper timestamps
            $publishMigrations = [];
            $baseTimestamp = time();
            $counter = 0;
            
            foreach ($migrations as $sourceFile => $targetFile) {
                $timestamp = date('Y_m_d_His', $baseTimestamp + $counter);
                $publishMigrations[__DIR__ . '/../database/migrations/' . $sourceFile] = 
                    database_path('migrations/' . $timestamp . '_' . $targetFile);
                $counter++;
            }
            
            // Publish migrations with timestamps (tag: 'migrations')
            $this->publishes($publishMigrations, 'migrations');
            
            // Also publish all migrations together with a tag (for easy bulk publishing)
            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'fast-search-migrations');
        }

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                IndexCommand::class,
                FlushCommand::class,
                StatusCommand::class,
                ViewIndexCommand::class,
                QueueIndexCommand::class,
                ManageStopwordsCommand::class,
                ManageSynonymsCommand::class,
                AnalyzeSearchCommand::class,
            ]);
        }
    }
}
