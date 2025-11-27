<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Models\SearchIndex;

class FlushCommand extends Command
{
    protected $signature = 'search:flush';
    protected $description = 'Clear search index';

    public function handle()
    {
        SearchIndex::truncate();
        $this->info('Search index cleared.');
    }
}
