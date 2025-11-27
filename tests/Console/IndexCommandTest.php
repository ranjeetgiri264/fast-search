<?php

namespace Developer\FastSearch\Tests\Console;

use Developer\FastSearch\Tests\TestCase;
use Developer\FastSearch\Console\IndexCommand;
use Developer\FastSearch\Models\SearchIndex;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;

class IndexCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test table if SQLite is available
        if (extension_loaded('pdo_sqlite')) {
            if (!Schema::hasTable('test_products')) {
                Schema::create('test_products', function ($table) {
                    $table->id();
                    $table->string('name')->nullable();
                    $table->string('title')->nullable();
                    $table->text('description')->nullable();
                    $table->timestamps();
                });
            }
        }
        
        SearchIndex::truncate();
    }

    public function test_index_command_can_be_executed()
    {
        // Ensure config has empty models array
        Config::set('fast-search.models', []);
        
        $this->artisan('search:index')
            ->expectsOutput('Search index rebuilt.')
            ->assertExitCode(0);
    }

    public function test_index_command_indexes_configured_models()
    {
        // Skip if SQLite is not available
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('SQLite PDO driver is not installed.');
            return;
        }

        // Create a test model class with proper setup
        $testModelClass = get_class(new class extends \Illuminate\Database\Eloquent\Model {
            protected $table = 'test_products';
            protected $fillable = ['name', 'title', 'description'];
            public $timestamps = false;
        });

        // Insert test data
        $testModelClass::create([
            'name' => 'Test Product',
            'title' => 'Test Title',
            'description' => 'Test Description'
        ]);

        // Set config to use our test model
        Config::set('fast-search.models', [$testModelClass]);

        $this->artisan('search:index')
            ->expectsOutput('Search index rebuilt.')
            ->assertExitCode(0);

        // Verify indexing worked
        $this->assertGreaterThan(0, SearchIndex::count());
    }
}

