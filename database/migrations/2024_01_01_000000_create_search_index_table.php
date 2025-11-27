<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateSearchIndexTable extends Migration
{
    /**
     * Run the migrations.
     * Compatible with MySQL, PostgreSQL, SQLite, and SQL Server
     */
    public function up()
    {
        Schema::create('search_index', function (Blueprint $table) {
            $table->id();
            $table->string('model', 255);
            $table->unsignedBigInteger('model_id');
            $table->text('content');
            $table->string('phonetic', 255)->index();
            $table->timestamps();
            
            // UNIQUE constraint on model + model_id to prevent duplicates
            // Required for upsert() to work correctly - detects conflicts based on this
            // This also acts as an index for WHERE model = ? AND model_id = ? queries
            $table->unique(['model', 'model_id'], 'unique_model_model_id');
            
            // Index on model alone for filtering by model type
            // This index is optimal for: WHERE model = ?
            $table->index('model', 'idx_model');
            
            // Index on model_id for reverse lookups (less common but useful)
            $table->index('model_id', 'idx_model_id');
        });
        
        // Add fulltext index for MySQL/MariaDB if supported
        $driver = DB::connection()->getDriverName();
        if (in_array($driver, ['mysql', 'mariadb'])) {
            try {
                // Fulltext index for content search (best for LIKE queries)
                DB::statement('ALTER TABLE search_index ADD FULLTEXT INDEX fulltext_content (content)');
            } catch (\Exception $e) {
                // Fulltext index might not be supported, continue without it
            }
        } elseif ($driver === 'pgsql') {
            try {
                // PostgreSQL GIN index for fulltext search
                DB::statement('CREATE INDEX idx_content_gin ON search_index USING gin(to_tsvector(\'english\', content))');
            } catch (\Exception $e) {
                // GIN index might not be supported, continue without it
            }
        }
        
        // Optional: Add partitioning by model (MySQL/PostgreSQL only)
        // Uncomment if you have many models with large datasets (millions of records per model)
        // Note: Partitioning is NOT recommended for most use cases
        /*
        if (in_array($driver, ['mysql', 'mariadb'])) {
            try {
                // This requires manual partitioning setup based on your models
                // Example for MySQL:
                // DB::statement('ALTER TABLE search_index PARTITION BY KEY(model) PARTITIONS 10');
            } catch (\Exception $e) {
                // Partitioning might not be supported
            }
        }
        */
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::dropIfExists('search_index');
    }
}
