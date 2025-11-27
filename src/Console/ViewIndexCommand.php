<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Models\SearchIndex;

class ViewIndexCommand extends Command
{
    protected $signature = 'search:view 
                            {--limit=10 : Number of records to display}
                            {--model= : Filter by model class}
                            {--search= : Search in content}';

    protected $description = 'View search index data';

    public function handle()
    {
        $query = SearchIndex::query();
        
        // Apply filters
        if ($model = $this->option('model')) {
            $query->forModel($model);
        }
        
        if ($search = $this->option('search')) {
            $query->searchContent($search);
        }
        
        $limit = (int) $this->option('limit');
        $records = $query->limit($limit)->get();
        
        if ($records->isEmpty()) {
            $this->info('No records found.');
            return 0;
        }
        
        $this->info("Found {$records->count()} record(s):\n");
        
        $tableData = $records->map(function ($record) {
            return [
                'id' => $record->id,
                'model' => class_basename($record->model),
                'model_id' => $record->model_id,
                'content' => substr($record->content, 0, 50) . (strlen($record->content) > 50 ? '...' : ''),
                'phonetic' => substr($record->phonetic, 0, 20),
                'created' => $record->created_at->format('Y-m-d H:i'),
            ];
        })->toArray();
        
        $this->table(
            ['ID', 'Model', 'Model ID', 'Content', 'Phonetic', 'Created'],
            $tableData
        );
        
        $this->info("\nTotal indexed records: " . SearchIndex::count());
        
        // Show model breakdown
        $modelBreakdown = SearchIndex::selectRaw('model, COUNT(*) as count')
            ->groupBy('model')
            ->get()
            ->mapWithKeys(function ($item) {
                return [class_basename($item->model) => $item->count];
            });
        
        if ($modelBreakdown->isNotEmpty()) {
            $this->info("\nRecords by model:");
            foreach ($modelBreakdown as $model => $count) {
                $this->line("  - {$model}: {$count}");
            }
        }
        
        return 0;
    }
}


