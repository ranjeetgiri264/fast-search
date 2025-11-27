<?php

namespace Developer\FastSearch\Tests\Console;

use Developer\FastSearch\Tests\TestCase;
use Developer\FastSearch\Models\SearchIndex;
use Illuminate\Support\Facades\Artisan;

class StatusCommandTest extends TestCase
{
    public function test_status_command_displays_count()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'test',
            'phonetic' => 'TST',
        ]);

        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 2,
            'content' => 'test2',
            'phonetic' => 'TST',
        ]);

        $this->artisan('search:status')
            ->expectsOutput('Indexed Records: 2')
            ->assertExitCode(0);
    }

    public function test_status_command_shows_zero_when_empty()
    {
        $this->artisan('search:status')
            ->expectsOutput('Indexed Records: 0')
            ->assertExitCode(0);
    }
}


