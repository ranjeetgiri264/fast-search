<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AddPartitioningToSearchIndex extends Migration
{
    /**
     * Run the migrations.
     * 
     * IMPORTANT: How Partitioning Affects LIKE Queries
     * 
     * ✅ LIKE queries WILL WORK with partitions (functionally)
     * ❌ BUT partitioning DOESN'T IMPROVE LIKE query performance
     * 
     * Why?
     * - LIKE queries with '%keyword%' (wildcard at start) can't use partition pruning
     * - MySQL/PostgreSQL must search ALL partitions for LIKE queries
     * - Fulltext indexes are still the best solution for content searches
     * 
     * Example:
     *   Query: WHERE content LIKE '%keyword%'
     *   With partitions: Searches ALL 10 partitions (no benefit)
     *   Without partitions: Searches entire table (same performance)
     * 
     * Partitioning ONLY helps when:
     * - You filter by the partition key (model column)
     * - Query: WHERE model = 'Product' AND content LIKE '%keyword%'
     *   → Can use partition pruning on 'model', then search that partition
     * 
     * WARNING: Partitioning is an advanced feature and should only be used if:
     * - You have millions of records per model
     * - You ALWAYS filter by model in your queries
     * - You're using MySQL 5.7+ or PostgreSQL 10+
     * 
     * Partitioning is NOT recommended for most use cases because:
     * - It adds complexity
     * - It doesn't help with LIKE queries on content (unless you filter by model)
     * - It's not supported by SQLite
     * - Maintenance overhead
     * 
     * Only enable this if you have a specific performance need.
     */
    public function up()
    {
        $driver = DB::connection()->getDriverName();
        
        // Only proceed if partitioning is explicitly enabled in config
        if (!config('fast-search.indexing.enable_partitioning', false)) {
            return;
        }
        
        // Check if table exists
        if (!Schema::hasTable('search_index')) {
            Log::warning('search_index table does not exist. Skipping partitioning.');
            return;
        }
        
        // Handle different database drivers
        if (in_array($driver, ['mysql', 'mariadb'])) {
            $this->partitionMySQL();
        } elseif ($driver === 'pgsql') {
            // PostgreSQL partitioning requires manual setup (complex for existing tables)
            Log::info('PostgreSQL partitioning requires manual setup. Skipping automatic partitioning.');
        } elseif ($driver === 'sqlite') {
            // SQLite doesn't support partitioning - this is fine, code works without it
            Log::info('SQLite does not support partitioning. Table will work normally without partitioning.');
        } else {
            // Unknown driver - skip partitioning but don't fail
            Log::info("Partitioning not supported for driver: {$driver}. Table will work normally without partitioning.");
        }
    }
    
    /**
     * Partition MySQL/MariaDB table
     */
    private function partitionMySQL()
    {
        try {
            // Check if table is already partitioned
            $partitionInfo = DB::select("
                SELECT COUNT(*) as partition_count 
                FROM information_schema.PARTITIONS 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'search_index' 
                AND PARTITION_NAME IS NOT NULL
            ");
            
            if (!empty($partitionInfo) && $partitionInfo[0]->partition_count > 0) {
                Log::info('search_index table is already partitioned. Skipping.');
                return;
            }
            
            // Get partition count from config (default: 10)
            $partitionCount = (int) config('fast-search.indexing.partition_count', 10);
            
            // Validate partition count
            if ($partitionCount < 1 || $partitionCount > 1024) {
                Log::warning("Invalid partition count: {$partitionCount}. Using default: 10.");
                $partitionCount = 10;
            }
            
            // Note: MySQL requires the partitioning key to be part of all unique keys
            // Since we have an auto-increment ID, we need to handle this carefully
            // We'll use HASH partitioning on model column
            
            DB::statement("
                ALTER TABLE search_index 
                PARTITION BY KEY(model) 
                PARTITIONS {$partitionCount}
            ");
            
            Log::info("Successfully partitioned search_index table into {$partitionCount} partitions.");
            
        } catch (\Exception $e) {
            // Partitioning might fail for various reasons:
            // - Table structure doesn't support it
            // - Missing permissions
            // - Already partitioned
            // - MySQL version doesn't support it
            
            // Log the error but don't fail the migration
            // The table will work perfectly fine without partitioning
            Log::warning('Failed to partition search_index table: ' . $e->getMessage());
            Log::info('Table will continue to work normally without partitioning. This is not an error.');
        }
    }

    /**
     * Reverse the migrations.
     * Removes partitioning if it exists (converts back to regular table).
     */
    public function down()
    {
        $driver = DB::connection()->getDriverName();
        
        // Check if table exists
        if (!Schema::hasTable('search_index')) {
            return;
        }
        
        if (in_array($driver, ['mysql', 'mariadb'])) {
            try {
                // Check if table is partitioned
                $partitionInfo = DB::select("
                    SELECT COUNT(*) as partition_count 
                    FROM information_schema.PARTITIONS 
                    WHERE TABLE_SCHEMA = DATABASE() 
                    AND TABLE_NAME = 'search_index' 
                    AND PARTITION_NAME IS NOT NULL
                ");
                
                if (!empty($partitionInfo) && $partitionInfo[0]->partition_count > 0) {
                    // Remove partitioning (converts to regular table)
                    DB::statement('ALTER TABLE search_index REMOVE PARTITIONING');
                    Log::info('Successfully removed partitioning from search_index table.');
                }
            } catch (\Exception $e) {
                // Table might not be partitioned, or removal failed
                // This is fine - table will work normally either way
                Log::info('Could not remove partitioning (table may not be partitioned): ' . $e->getMessage());
            }
        }
        // PostgreSQL partitioning removal requires manual intervention
    }
}

