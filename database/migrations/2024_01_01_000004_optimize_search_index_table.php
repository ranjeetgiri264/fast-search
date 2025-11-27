<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class OptimizeSearchIndexTable extends Migration
{
    /**
     * Run the migrations.
     * Adds optimized indexes to existing search_index table
     */
    public function up()
    {
        $driver = DB::connection()->getDriverName();
        
        // Check if indexes already exist before adding
        $indexes = $this->getExistingIndexes();
        
        // CRITICAL: Add UNIQUE constraint on model + model_id to prevent duplicates
        // This is required for upsert() to work correctly
        $hasUniqueConstraint = false;
        foreach ($indexes as $indexName => $indexInfo) {
            if (isset($indexInfo['unique']) && $indexInfo['unique'] === true) {
                if (isset($indexInfo['columns']) && 
                    in_array('model', $indexInfo['columns']) && 
                    in_array('model_id', $indexInfo['columns'])) {
                    $hasUniqueConstraint = true;
                    break;
                }
            }
        }
        
        if (!$hasUniqueConstraint) {
            Schema::table('search_index', function (Blueprint $table) {
                $table->unique(['model', 'model_id'], 'unique_model_model_id');
            });
        }
        
        // Add index on model alone if it doesn't exist
        if (!isset($indexes['idx_model']) && !isset($indexes['model'])) {
            Schema::table('search_index', function (Blueprint $table) {
                $table->index('model', 'idx_model');
            });
        }
        
        // Add index on model_id if it doesn't exist
        if (!isset($indexes['idx_model_id']) && !isset($indexes['model_id'])) {
            Schema::table('search_index', function (Blueprint $table) {
                $table->index('model_id', 'idx_model_id');
            });
        }
        
        // Ensure composite index/unique constraint exists
        // Check if unique constraint exists (which also acts as an index)
        $hasUniqueOrIndex = false;
        foreach ($indexes as $indexName => $indexInfo) {
            if (isset($indexInfo['columns']) && 
                in_array('model', $indexInfo['columns']) && 
                in_array('model_id', $indexInfo['columns'])) {
                $hasUniqueOrIndex = true;
                break;
            }
        }
        
        // Only add regular index if unique constraint doesn't exist
        // (Unique constraint already acts as an index)
        if (!$hasUniqueOrIndex) {
            Schema::table('search_index', function (Blueprint $table) {
                $table->index(['model', 'model_id'], 'idx_model_model_id');
            });
        }
        
        // Add fulltext index for MySQL/MariaDB if not exists
        if (in_array($driver, ['mysql', 'mariadb'])) {
            if (!isset($indexes['fulltext_content'])) {
                try {
                    DB::statement('ALTER TABLE search_index ADD FULLTEXT INDEX fulltext_content (content)');
                } catch (\Exception $e) {
                    // Fulltext index might already exist or not be supported
                }
            }
        } elseif ($driver === 'pgsql') {
            if (!isset($indexes['idx_content_gin'])) {
                try {
                    DB::statement('CREATE INDEX IF NOT EXISTS idx_content_gin ON search_index USING gin(to_tsvector(\'english\', content))');
                } catch (\Exception $e) {
                    // GIN index might not be supported
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        $driver = DB::connection()->getDriverName();
        
        Schema::table('search_index', function (Blueprint $table) {
            // Drop unique constraint if it exists (added by this migration)
            try {
                $table->dropUnique('unique_model_model_id');
            } catch (\Exception $e) {
                // Unique constraint might not exist
            }
            
            // Drop indexes if they exist
            try {
                $table->dropIndex('idx_model');
            } catch (\Exception $e) {
                // Index might not exist
            }
            
            try {
                $table->dropIndex('idx_model_id');
            } catch (\Exception $e) {
                // Index might not exist
            }
            
            try {
                $table->dropIndex('idx_model_model_id');
            } catch (\Exception $e) {
                // Index might not exist
            }
        });
        
        // Drop fulltext indexes
        if (in_array($driver, ['mysql', 'mariadb'])) {
            try {
                DB::statement('ALTER TABLE search_index DROP INDEX fulltext_content');
            } catch (\Exception $e) {
                // Index might not exist
            }
        } elseif ($driver === 'pgsql') {
            try {
                DB::statement('DROP INDEX IF EXISTS idx_content_gin');
            } catch (\Exception $e) {
                // Index might not exist
            }
        }
    }
    
    /**
     * Get existing indexes on search_index table
     */
    private function getExistingIndexes()
    {
        $driver = DB::connection()->getDriverName();
        $indexes = [];
        
        try {
            if (in_array($driver, ['mysql', 'mariadb'])) {
                $results = DB::select("SHOW INDEXES FROM search_index");
                foreach ($results as $result) {
                    $indexName = $result->Key_name;
                    if (!isset($indexes[$indexName])) {
                        $indexes[$indexName] = [
                            'columns' => [],
                            'unique' => $result->Non_unique == 0
                        ];
                    }
                    $indexes[$indexName]['columns'][] = $result->Column_name;
                }
            } elseif ($driver === 'pgsql') {
                $results = DB::select("
                    SELECT 
                        indexname,
                        indexdef
                    FROM pg_indexes 
                    WHERE tablename = 'search_index'
                ");
                foreach ($results as $result) {
                    $indexName = $result->indexname;
                    // Extract column names from index definition
                    preg_match('/\(([^)]+)\)/', $result->indexdef, $matches);
                    $columns = $matches[1] ?? [];
                    $indexes[$indexName] = [
                        'columns' => is_array($columns) ? $columns : explode(',', $columns),
                        'unique' => strpos($result->indexdef, 'UNIQUE') !== false
                    ];
                }
            } elseif ($driver === 'sqlite') {
                $results = DB::select("PRAGMA index_list('search_index')");
                foreach ($results as $result) {
                    $indexName = $result->name;
                    $indexInfo = DB::select("PRAGMA index_info('{$indexName}')");
                    $columns = [];
                    foreach ($indexInfo as $info) {
                        $columns[] = $info->name;
                    }
                    $indexes[$indexName] = [
                        'columns' => $columns,
                        'unique' => $result->unique == 1
                    ];
                }
            }
        } catch (\Exception $e) {
            // If we can't get indexes, return empty array
        }
        
        return $indexes;
    }
}

