<?php

namespace Developer\FastSearch\Console;

use Illuminate\Console\Command;
use Developer\FastSearch\Models\SearchAnalytics;
use Developer\FastSearch\Models\Stopword;
use Developer\FastSearch\Models\Synonym;

class AnalyzeSearchCommand extends Command
{
    protected $signature = 'search:analyze 
                            {action : Action to perform (suggest-stopwords|suggest-synonyms|zero-results|stats)}
                            {--auto-add : Automatically add suggestions}';

    protected $description = 'Analyze search patterns and suggest stopwords/synonyms';

    public function handle()
    {
        $action = $this->argument('action');

        switch ($action) {
            case 'suggest-stopwords':
                $this->suggestStopwords();
                break;
            case 'suggest-synonyms':
                $this->suggestSynonyms();
                break;
            case 'zero-results':
                $this->showZeroResults();
                break;
            case 'stats':
                $this->showStats();
                break;
            default:
                $this->error("Invalid action. Use: suggest-stopwords, suggest-synonyms, zero-results, or stats");
                return 1;
        }

        return 0;
    }

    protected function suggestStopwords()
    {
        $this->info("Analyzing search patterns to suggest stopwords...");
        
        $suggestions = SearchAnalytics::suggestStopwords(5);
        
        if (empty($suggestions)) {
            $this->warn("No stopword suggestions found. Need more search data.");
            return;
        }

        $this->table(
            ['Word', 'Search Count', 'Status'],
            collect($suggestions)->map(function ($count, $word) {
                $exists = Stopword::where('word', $word)->exists();
                return [
                    $word,
                    $count,
                    $exists ? '✓ Already added' : 'New suggestion'
                ];
            })->toArray()
        );

        if ($this->option('auto-add')) {
            $this->info("\nAuto-adding new stopwords...");
            $added = 0;
            foreach ($suggestions as $word => $count) {
                if (!Stopword::where('word', $word)->exists()) {
                    Stopword::add($word);
                    $added++;
                }
            }
            $this->info("Added {$added} new stopwords.");
        } else {
            $this->info("\nUse --auto-add to automatically add new suggestions.");
        }
    }

    protected function suggestSynonyms()
    {
        $this->info("Analyzing search patterns to suggest synonyms...");
        
        // Find queries with similar results
        $queries = SearchAnalytics::orderBy('count', 'desc')
            ->limit(100)
            ->get();
        
        $similarQueries = [];
        
        foreach ($queries as $query1) {
            foreach ($queries as $query2) {
                if ($query1->id >= $query2->id) continue;
                
                // Check if queries are similar (same results count, similar words)
                if (abs($query1->results_count - $query2->results_count) <= 2) {
                    $words1 = explode(' ', $query1->query);
                    $words2 = explode(' ', $query2->query);
                    
                    // If queries differ by one word, they might be synonyms
                    if (count($words1) === count($words2)) {
                        $diff = array_diff($words1, $words2);
                        if (count($diff) === 1) {
                            $word1 = reset($diff);
                            $word2 = reset(array_diff($words2, $words1));
                            
                            if ($word1 && $word2 && strlen($word1) > 2 && strlen($word2) > 2) {
                                $key = min($word1, $word2) . '|' . max($word1, $word2);
                                if (!isset($similarQueries[$key])) {
                                    $similarQueries[$key] = [
                                        'word1' => $word1,
                                        'word2' => $word2,
                                        'count' => $query1->count + $query2->count,
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }
        
        if (empty($similarQueries)) {
            $this->warn("No synonym suggestions found. Need more search data.");
            return;
        }
        
        usort($similarQueries, fn($a, $b) => $b['count'] <=> $a['count']);
        $similarQueries = array_slice($similarQueries, 0, 20);
        
        $this->table(
            ['Word 1', 'Word 2', 'Total Searches', 'Status'],
            collect($similarQueries)->map(function ($item) {
                $exists = Synonym::where('word', $item['word1'])
                    ->where('synonym', $item['word2'])
                    ->exists();
                return [
                    $item['word1'],
                    $item['word2'],
                    $item['count'],
                    $exists ? '✓ Already added' : 'New suggestion'
                ];
            })->toArray()
        );

        if ($this->option('auto-add')) {
            $this->info("\nAuto-adding new synonyms...");
            $added = 0;
            foreach ($similarQueries as $item) {
                if (!Synonym::where('word', $item['word1'])
                    ->where('synonym', $item['word2'])
                    ->exists()) {
                    Synonym::add($item['word1'], $item['word2']);
                    $added++;
                }
            }
            $this->info("Added {$added} new synonym relationships.");
        } else {
            $this->info("\nUse --auto-add to automatically add new suggestions.");
        }
    }

    protected function showZeroResults()
    {
        $this->info("Queries with zero results (might need synonyms or better indexing):");
        
        $queries = SearchAnalytics::getZeroResultQueries(20);
        
        if ($queries->isEmpty()) {
            $this->info("No zero-result queries found. Great!");
            return;
        }
        
        $this->table(
            ['Query', 'Search Count', 'Last Searched'],
            $queries->map(function ($query) {
                return [
                    $query->query,
                    $query->count,
                    $query->last_searched_at ? $query->last_searched_at->diffForHumans() : 'Never',
                ];
            })->toArray()
        );
    }

    protected function showStats()
    {
        $total = SearchAnalytics::count();
        $totalSearches = SearchAnalytics::sum('count');
        $avgResults = SearchAnalytics::avg('results_count');
        $zeroResults = SearchAnalytics::where('results_count', 0)->count();
        
        $this->info("Search Analytics Statistics:");
        $this->line("Total unique queries: {$total}");
        $this->line("Total searches: {$totalSearches}");
        $this->line("Average results per query: " . round($avgResults, 2));
        $this->line("Queries with zero results: {$zeroResults}");
        
        $this->newLine();
        $this->info("Top 10 Searched Queries:");
        $top = SearchAnalytics::getMostSearched(10);
        
        $this->table(
            ['Query', 'Count', 'Avg Results', 'Last Searched'],
            $top->map(function ($query) {
                return [
                    $query->query,
                    $query->count,
                    round($query->results_count / $query->count, 2),
                    $query->last_searched_at ? $query->last_searched_at->diffForHumans() : 'Never',
                ];
            })->toArray()
        );
    }
}


