<?php

namespace Developer\FastSearch\Models;

use Illuminate\Database\Eloquent\Model;

class SearchAnalytics extends Model
{
    protected $table = 'search_analytics';
    
    protected $fillable = [
        'query',
        'count',
        'results_count',
        'last_searched_at',
    ];

    protected $casts = [
        'last_searched_at' => 'datetime',
    ];

    /**
     * Track a search query
     */
    public static function track($query, $resultsCount = 0)
    {
        $normalized = strtolower(trim($query));
        
        if (empty($normalized)) {
            return;
        }
        
        $existing = static::where('query', $normalized)->first();
        
        if ($existing) {
            $existing->increment('count');
            $existing->update([
                'results_count' => $resultsCount,
                'last_searched_at' => now(),
            ]);
            return $existing;
        }
        
        return static::create([
            'query' => $normalized,
            'count' => 1,
            'results_count' => $resultsCount,
            'last_searched_at' => now(),
        ]);
    }

    /**
     * Get most searched queries
     */
    public static function getMostSearched($limit = 10)
    {
        return static::orderBy('count', 'desc')
            ->orderBy('last_searched_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get queries with zero results (potential stopwords or synonyms needed)
     */
    public static function getZeroResultQueries($limit = 20)
    {
        return static::where('results_count', 0)
            ->where('count', '>=', 3) // Searched at least 3 times
            ->orderBy('count', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Analyze and suggest stopwords
     */
    public static function suggestStopwords($minCount = 5)
    {
        $queries = static::where('count', '>=', $minCount)
            ->orderBy('count', 'desc')
            ->get();
        
        $suggestions = [];
        
        foreach ($queries as $query) {
            $words = explode(' ', $query->query);
            
            foreach ($words as $word) {
                if (strlen($word) <= 3) { // Short words are often stopwords
                    if (!isset($suggestions[$word])) {
                        $suggestions[$word] = 0;
                    }
                    $suggestions[$word] += $query->count;
                }
            }
        }
        
        arsort($suggestions);
        
        return array_slice($suggestions, 0, 20, true);
    }
}

