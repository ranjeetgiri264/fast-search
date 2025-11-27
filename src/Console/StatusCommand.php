<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Models\SearchIndex;

class StatusCommand extends Command
{
    protected $signature = 'search:status';
    protected $description = 'Display search index statistics';

    public function handle()
    {
        $count = SearchIndex::count();
        $this->info("Indexed Records: $count");
    }
}
