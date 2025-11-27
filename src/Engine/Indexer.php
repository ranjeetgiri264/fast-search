<?php

namespace Developer\FastSearch\Engine;

use Developer\FastSearch\Models\SearchIndex;
use Developer\FastSearch\Helpers\TextNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;

class Indexer
{
    /**
     * Index a single model (used for auto-indexing on create/update)
     *
     * @param Model $model
     * @return void
     */
    public static function indexModel($model)
    {
        $fields = method_exists($model, 'searchableFields') ? $model->searchableFields() : (property_exists($model, 'searchable') ? $model->searchable : config('fast-search.default_fields'));

        $content = collect($fields)
            ->map(fn ($field) => $model->$field ?? '')
            ->filter() // Remove empty values
            ->implode(' ');
        
        // Apply synonyms during indexing
        $content = TextNormalizer::applySynonyms($content);

        SearchIndex::updateOrCreate(
            [
                'model' => get_class($model),
                'model_id' => $model->id
            ],
            [
                'content' => TextNormalizer::clean($content),
                'phonetic' => Phonetic::encode(TextNormalizer::clean($content))
            ]
        );
    }

    /**
     * Bulk index multiple models at once (optimized for large datasets)
     * Uses database bulk insert/update operations for 5-10x better performance
     *
     * @param Collection|array $models Collection or array of model instances
     * @param string|null $modelClass Optional model class name (for performance)
     * @return int Number of models successfully indexed
     */
    public static function bulkIndexModels($models, ?string $modelClass = null): int 
    {
        if (empty($models)) {
            return 0;
        }

        // Convert to array if Collection
        $modelsArray = $models instanceof Collection ? $models->all() : $models;
        
        if (empty($modelsArray)) {
            return 0;
        }

        // Get model class from first model if not provided
        if (!$modelClass) {
            $modelClass = get_class($modelsArray[0]);
        }

        // Get searchable fields (assume all models of same class have same fields)
        $firstModel = $modelsArray[0];
        $fields = method_exists($firstModel, 'searchableFields') 
            ? $firstModel->searchableFields() 
            : (property_exists($firstModel, 'searchable') 
                ? $firstModel->searchable 
                : config('fast-search.default_fields'));

        $now = now();
        $indexData = [];

        // Process all models in memory
        foreach ($modelsArray as $model) {
            try {
                // Extract searchable fields
                $content = collect($fields)
                    ->map(fn ($field) => $model->$field ?? '')
                    ->filter() // Remove empty values
                    ->implode(' ');
                
                // Apply synonyms during indexing
                $content = TextNormalizer::applySynonyms($content);
                
                // Clean and normalize content
                $cleanedContent = TextNormalizer::clean($content);
                
                // Encode phonetic
                $phonetic = Phonetic::encode($cleanedContent);

                // Build data array for bulk insert
                $indexData[] = [
                    'model' => $modelClass,
                    'model_id' => $model->id,
                    'content' => $cleanedContent,
                    'phonetic' => $phonetic,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

            } catch (\Exception $e) {
                // Skip models that fail to process, but continue with others
                Log::warning("Failed to process model {$modelClass} ID {$model->id}: " . $e->getMessage());
                continue;
            }
        }

        if (empty($indexData)) {
            return 0;
        }

        // Bulk upsert (insert or update) - database-agnostic
        // Uses INSERT ... ON DUPLICATE KEY UPDATE (MySQL)
        // Uses INSERT ... ON CONFLICT UPDATE (PostgreSQL)
        // Uses INSERT OR REPLACE (SQLite)
        // If any error occurs, throw exception (no fallback to one-by-one)
        SearchIndex::upsert(
            $indexData,
            ['model', 'model_id'], // Unique columns for conflict detection
            ['content', 'phonetic', 'updated_at'] // Columns to update if record exists
        );

        return count($indexData);
    }

    public static function deleteModel($model)
    {
        SearchIndex::where('model', get_class($model))
            ->where('model_id', $model->id)
            ->delete();
    }

    /**
     * Full reindex using bulk operations (optimized)
     *
     * @param int $chunkSize Number of records to process per chunk
     * @return void
     */
    public static function fullReindex($chunkSize = 500)
    {
        foreach (config('fast-search.models', []) as $modelClass) {
            if (!class_exists($modelClass)) {
                continue;
            }
            
            $modelClass::chunk($chunkSize, function ($models) use ($modelClass) {
                self::bulkIndexModels($models, $modelClass);
            });
        }
    }
}
