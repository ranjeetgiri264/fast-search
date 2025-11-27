<?php

namespace Developer\FastSearch\Tests\Engine;

use Developer\FastSearch\Tests\TestCase;
use Developer\FastSearch\Engine\Indexer;
use Developer\FastSearch\Models\SearchIndex;
use Illuminate\Database\Eloquent\Model;

class IndexerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SearchIndex::truncate();
    }

    public function test_indexes_model_with_searchable_fields()
    {
        $model = new class extends Model {
            public $id = 1;
            public $title = 'Test Product';
            public $description = 'Test Description';
        };
        $model->setTable('products');

        Indexer::indexModel($model);

        $index = SearchIndex::where('model', get_class($model))
            ->where('model_id', 1)
            ->first();

        $this->assertNotNull($index);
        $this->assertStringContainsString('test product', $index->content);
        $this->assertStringContainsString('test description', $index->content);
    }

    public function test_updates_existing_index()
    {
        $model = new class extends Model {
            public $id = 1;
            public $title = 'Original Title';
            public $description = 'Original Description';
        };
        $model->setTable('products');

        Indexer::indexModel($model);

        $model->title = 'Updated Title';
        Indexer::indexModel($model);

        $index = SearchIndex::where('model', get_class($model))
            ->where('model_id', 1)
            ->first();

        $this->assertStringContainsString('updated title', $index->content);
        $this->assertStringNotContainsString('original title', $index->content);
    }

    public function test_deletes_model_from_index()
    {
        $model = new class extends Model {
            public $id = 1;
            public $title = 'Test Product';
        };
        $model->setTable('products');

        Indexer::indexModel($model);
        $this->assertEquals(1, SearchIndex::count());

        Indexer::deleteModel($model);
        $this->assertEquals(0, SearchIndex::count());
    }

    public function test_indexes_model_with_custom_searchable_fields()
    {
        $model = new class extends Model {
            public $id = 1;
            public $name = 'Product Name';
            public $title = 'Title';
            public $description = 'Description';
            
            public function searchableFields() {
                return ['name'];
            }
        };
        $model->setTable('products');

        Indexer::indexModel($model);

        $index = SearchIndex::where('model', get_class($model))
            ->where('model_id', 1)
            ->first();

        $this->assertStringContainsString('product name', $index->content);
        $this->assertStringNotContainsString('title', $index->content);
        $this->assertStringNotContainsString('description', $index->content);
    }

    public function test_handles_missing_fields_gracefully()
    {
        $model = new class extends Model {
            public $id = 1;
            public $title = 'Test';
        };
        $model->setTable('products');

        Indexer::indexModel($model);

        $index = SearchIndex::where('model', get_class($model))
            ->where('model_id', 1)
            ->first();

        $this->assertNotNull($index);
    }

    public function test_bulk_indexes_multiple_models()
    {
        $modelClass = get_class(new class extends Model {
            public $id;
            public $title;
            public $description;
        });

        $models = [];
        for ($i = 1; $i <= 5; $i++) {
            $model = new $modelClass();
            $model->id = $i;
            $model->title = "Product {$i}";
            $model->description = "Description {$i}";
            $model->setTable('products');
            $models[] = $model;
        }

        $count = Indexer::bulkIndexModels($models, $modelClass);

        $this->assertEquals(5, $count);
        $this->assertEquals(5, SearchIndex::where('model', $modelClass)->count());

        // Verify all models are indexed
        foreach ($models as $model) {
            $index = SearchIndex::where('model', $modelClass)
                ->where('model_id', $model->id)
                ->first();
            $this->assertNotNull($index);
            $this->assertStringContainsString(strtolower($model->title), $index->content);
        }
    }

    public function test_bulk_index_updates_existing_records()
    {
        $modelClass = get_class(new class extends Model {
            public $id;
            public $title;
        });

        // Create initial model
        $model1 = new $modelClass();
        $model1->id = 1;
        $model1->title = 'Original Title';
        $model1->setTable('products');

        Indexer::indexModel($model1);

        // Update with bulk
        $model1->title = 'Updated Title';
        $count = Indexer::bulkIndexModels([$model1], $modelClass);

        $this->assertEquals(1, $count);
        $index = SearchIndex::where('model', $modelClass)
            ->where('model_id', 1)
            ->first();

        $this->assertStringContainsString('updated title', $index->content);
        $this->assertStringNotContainsString('original title', $index->content);
    }

    public function test_bulk_index_handles_empty_array()
    {
        $count = Indexer::bulkIndexModels([]);
        $this->assertEquals(0, $count);
    }
}


