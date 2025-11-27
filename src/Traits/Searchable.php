<?php

namespace Developer\FastSearch\Traits;

use Developer\FastSearch\Engine\Indexer;
use Developer\FastSearch\Engine\SearchEngine;
use Developer\FastSearch\Jobs\IndexModelJob;
use Developer\FastSearch\Models\SearchIndex;
use Illuminate\Support\Facades\Queue;
use Illuminate\Database\Eloquent\Builder;

trait Searchable
{
    // Model fields
    public function searchableFields(): array
    {
        return $this->searchable ?? config('fast-search.default_fields');
    }

    // Model events
    protected static function bootSearchable()
    {
        // Only register events if auto_index is enabled
        if (!config('fast-search.indexing.auto_index', true)) {
            return;
        }

        static::created(function ($model) {
            // Check if queueable indexing is enabled
            if (config('fast-search.queue.enabled', false)) {
                $connection = config('fast-search.queue.connection');
                $queueName = config('fast-search.queue.queue', 'default');
                
                // Use proper Job class for better compatibility with all queue drivers
                $job = new IndexModelJob($model);
                
                // Set connection and queue name from config
                if ($connection) {
                    $job->onConnection($connection);
                }
                $job->onQueue($queueName);
                
                // Dispatch the job
                dispatch($job);
            } else {
                // Synchronous indexing (immediate)
                Indexer::indexModel($model);
            }
        });
        
        static::updated(function ($model) {
            if (config('fast-search.queue.enabled', false)) {
                $connection = config('fast-search.queue.connection');
                $queueName = config('fast-search.queue.queue', 'default');
                
                // Use proper Job class for better compatibility with all queue drivers
                $job = new IndexModelJob($model);
                
                // Set connection and queue name from config
                if ($connection) {
                    $job->onConnection($connection);
                }
                $job->onQueue($queueName);
                
                // Dispatch the job
                dispatch($job);
            } else {
                // Synchronous indexing (immediate)
                Indexer::indexModel($model);
            }
        });
        
        static::deleted(fn ($m) => Indexer::deleteModel($m));
    }

    /**
     * Search scope - allows searching like: Product::search('query')->get()
     * 
     * @param Builder $query
     * @param string $keyword Search keyword
     * @param array $options Search options (limit, useRelevance, etc.)
     * @return Builder
     */
    public function scopeSearch(Builder $query, string $keyword, array $options = [])
    {
        if (empty($keyword)) {
            return $query->whereRaw('1 = 0'); // Return empty result
        }

        $useRelevance = $options['useRelevance'] ?? true;
        $modelClass = get_class($query->getModel());
        
        // Add model filter to options
        $searchOptions = array_merge($options, [
            'model' => $modelClass,
        ]);

        // Use relevance search by default for better results
        if ($useRelevance) {
            $searchResults = SearchEngine::searchWithRelevance($keyword, $searchOptions);
        } else {
            $searchResults = SearchEngine::search($keyword, $searchOptions);
        }

        // Get model IDs from search results
        $modelIds = $searchResults->map(function ($index) {
            return $index->model_id;
        })->filter()->unique()->values()->toArray();

        if (empty($modelIds)) {
            return $query->whereRaw('1 = 0'); // No results
        }

        // Get table name from model
        $model = $query->getModel();
        $tableName = $model->getTable();
        $primaryKey = $model->getKeyName();
        
        // Return query builder with whereIn for model IDs
        // Preserve order from search results using database-agnostic approach
        $connection = $query->getConnection();
        $driver = $connection->getDriverName();
        
        if ($driver === 'mysql' || $driver === 'mariadb') {
            // MySQL/MariaDB: Use FIELD() function
            return $query->whereIn($tableName . '.' . $primaryKey, $modelIds)
                ->orderByRaw('FIELD(' . $tableName . '.' . $primaryKey . ', ' . implode(',', array_map('intval', $modelIds)) . ')');
        } elseif ($driver === 'pgsql') {
            // PostgreSQL: Use array_position
            $idsString = implode(',', array_map('intval', $modelIds));
            return $query->whereIn($tableName . '.' . $primaryKey, $modelIds)
                ->orderByRaw("array_position(ARRAY[{$idsString}]::bigint[], {$tableName}.{$primaryKey})");
        } else {
            // SQLite, SQL Server: Use CASE statement
            // Build CASE statement for ordering
            $cases = [];
            foreach ($modelIds as $index => $id) {
                $id = is_numeric($id) ? (int)$id : $connection->getPdo()->quote($id);
                $cases[] = "WHEN {$id} THEN {$index}";
            }
            $caseStatement = 'CASE ' . $tableName . '.' . $primaryKey . ' ' . implode(' ', $cases) . ' END';
            
            return $query->whereIn($tableName . '.' . $primaryKey, $modelIds)
                ->orderByRaw($caseStatement);
        }
    }

    /**
     * Search with relevance (alias for scopeSearch with useRelevance=true)
     * 
     * @param Builder $query
     * @param string $keyword
     * @param array $options
     * @return Builder
     */
    public function scopeSearchRelevance(Builder $query, string $keyword, array $options = [])
    {
        return $this->scopeSearch($query, $keyword, array_merge($options, ['useRelevance' => true]));
    }

    /**
     * Simple search (without relevance scoring, faster but less accurate)
     * 
     * @param Builder $query
     * @param string $keyword
     * @param array $options
     * @return Builder
     */
    public function scopeSearchSimple(Builder $query, string $keyword, array $options = [])
    {
        return $this->scopeSearch($query, $keyword, array_merge($options, ['useRelevance' => false]));
    }
}
