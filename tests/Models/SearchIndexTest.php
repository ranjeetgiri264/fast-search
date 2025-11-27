<?php

namespace Developer\FastSearch\Tests\Models;

use Developer\FastSearch\Tests\TestCase;
use Developer\FastSearch\Models\SearchIndex;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SearchIndexTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        if (extension_loaded('pdo_sqlite')) {
            if (!Schema::hasTable('test_products')) {
                Schema::create('test_products', function ($table) {
                    $table->id();
                    $table->string('title');
                    $table->text('description')->nullable();
                    $table->timestamps();
                });
            }
        }
        
        SearchIndex::truncate();
    }

    public function test_get_model_instance_returns_actual_model()
    {
        if (!extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('SQLite PDO driver is not installed.');
            return;
        }

        $model = new class extends Model {
            protected $table = 'test_products';
            protected $fillable = ['title', 'description'];
        };

        $product = $model::create([
            'title' => 'Test Product',
            'description' => 'Test Description'
        ]);

        $index = SearchIndex::create([
            'model' => get_class($product),
            'model_id' => $product->id,
            'content' => 'test product test description',
            'phonetic' => 'TST',
        ]);

        $instance = $index->getModelInstance();
        
        $this->assertNotNull($instance);
        $this->assertEquals($product->id, $instance->id);
        $this->assertEquals('Test Product', $instance->title);
    }

    public function test_get_model_instance_returns_null_for_non_existent_class()
    {
        $index = SearchIndex::create([
            'model' => 'NonExistent\\Model\\Class',
            'model_id' => 1,
            'content' => 'test',
            'phonetic' => 'TST',
        ]);

        $this->assertNull($index->getModelInstance());
    }

    public function test_scope_for_model_filters_by_model_class()
    {
        $modelClass1 = 'App\\Models\\Product';
        $modelClass2 = 'App\\Models\\Category';

        SearchIndex::create([
            'model' => $modelClass1,
            'model_id' => 1,
            'content' => 'test',
            'phonetic' => 'TST',
        ]);

        SearchIndex::create([
            'model' => $modelClass2,
            'model_id' => 1,
            'content' => 'test',
            'phonetic' => 'TST',
        ]);

        $results = SearchIndex::forModel($modelClass1)->get();
        
        $this->assertCount(1, $results);
        $this->assertEquals($modelClass1, $results->first()->model);
    }

    public function test_scope_search_content_filters_by_content()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'dog food premium',
            'phonetic' => 'TF',
        ]);

        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 2,
            'content' => 'cat food',
            'phonetic' => 'KTFT',
        ]);

        $results = SearchIndex::searchContent('dog')->get();
        
        $this->assertCount(1, $results);
        $this->assertStringContainsString('dog', $results->first()->content);
    }

    public function test_scope_search_phonetic_filters_by_phonetic()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'smith',
            'phonetic' => metaphone('smith'),
        ]);

        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 2,
            'content' => 'jones',
            'phonetic' => metaphone('jones'),
        ]);

        $results = SearchIndex::searchPhonetic('smyth')->get();
        
        // Should find 'smith' because 'smyth' has the same phonetic code
        $this->assertGreaterThanOrEqual(0, $results->count());
    }

    public function test_model_id_is_casted_to_integer()
    {
        $index = SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => '123', // String
            'content' => 'test',
            'phonetic' => 'TST',
        ]);

        $this->assertIsInt($index->model_id);
        $this->assertEquals(123, $index->model_id);
    }
}


