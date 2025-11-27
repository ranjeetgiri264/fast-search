<?php

namespace Developer\FastSearch\Tests\Traits;

use Developer\FastSearch\Tests\TestCase;
use Developer\FastSearch\Traits\Searchable;
use Developer\FastSearch\Models\SearchIndex;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Config;

class SearchableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test table
        Schema::create('test_products', function ($table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        SearchIndex::truncate();
    }

    public function test_searchable_fields_returns_model_searchable_property()
    {
        $model = new class extends Model {
            use Searchable;
            protected $searchable = ['title', 'description'];
        };
        $model->setTable('test_products');

        $fields = $model->searchableFields();
        $this->assertEquals(['title', 'description'], $fields);
    }

    public function test_searchable_fields_returns_default_when_not_set()
    {
        $model = new class extends Model {
            use Searchable;
        };
        $model->setTable('test_products');

        $fields = $model->searchableFields();
        $this->assertEquals(['name', 'title', 'description'], $fields);
    }

    public function test_automatically_indexes_on_create()
    {
        $model = new class extends Model {
            use Searchable;
            protected $table = 'test_products';
            protected $fillable = ['title', 'description'];
            protected $searchable = ['title'];
            public $timestamps = false;
        };

        $product = $model::create([
            'title' => 'New Product',
            'description' => 'Description'
        ]);

        $index = SearchIndex::where('model', get_class($product))
            ->where('model_id', $product->id)
            ->first();

        $this->assertNotNull($index);
        $this->assertStringContainsString('new product', $index->content);
    }

    public function test_automatically_indexes_on_update()
    {
        $model = new class extends Model {
            use Searchable;
            protected $table = 'test_products';
            protected $fillable = ['title', 'description'];
            protected $searchable = ['title'];
            public $timestamps = false;
        };

        $product = $model::create([
            'title' => 'Original Title',
        ]);

        $product->title = 'Updated Title';
        $product->save();

        $index = SearchIndex::where('model', get_class($product))
            ->where('model_id', $product->id)
            ->first();

        $this->assertStringContainsString('updated title', $index->content);
        $this->assertStringNotContainsString('original title', $index->content);
    }

    public function test_automatically_deletes_on_model_delete()
    {
        $model = new class extends Model {
            use Searchable;
            protected $table = 'test_products';
            protected $fillable = ['title', 'description'];
            protected $searchable = ['title'];
            public $timestamps = false;
        };

        $product = $model::create([
            'title' => 'Product to Delete',
        ]);

        $this->assertEquals(1, SearchIndex::count());

        $product->delete();

        $this->assertEquals(0, SearchIndex::count());
    }

    public function test_does_not_index_when_auto_index_disabled()
    {
        // Disable auto indexing
        Config::set('fast-search.indexing.auto_index', false);

        $model = new class extends Model {
            use Searchable;
            protected $table = 'test_products';
            protected $fillable = ['title', 'description'];
            protected $searchable = ['title'];
            public $timestamps = false;
        };

        // Clear any existing indexes
        SearchIndex::truncate();

        $product = $model::create([
            'title' => 'Product Without Auto Index',
        ]);

        // Should not be indexed when auto_index is disabled
        $index = SearchIndex::where('model', get_class($product))
            ->where('model_id', $product->id)
            ->first();

        $this->assertNull($index);
        $this->assertEquals(0, SearchIndex::count());

        // Re-enable for other tests
        Config::set('fast-search.indexing.auto_index', true);
    }
}

