<?php

namespace Developer\FastSearch\Tests\Console;

use Developer\FastSearch\Tests\TestCase;
use Developer\FastSearch\Models\SearchIndex;
use Illuminate\Support\Facades\Artisan;

class FlushCommandTest extends TestCase
{
    public function test_flush_command_clears_index()
    {
        // Create some test data
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'test content',
            'phonetic' => 'TST',
        ]);

        $this->assertEquals(1, SearchIndex::count());

        $this->artisan('search:flush')
            ->expectsOutput('Search index cleared.')
            ->assertExitCode(0);

        $this->assertEquals(0, SearchIndex::count());
    }
}


