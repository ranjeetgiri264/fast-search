<?php

namespace Developer\FastSearch\Http\Controllers;

use Illuminate\Http\Request;
use Developer\FastSearch\Models\Stopword;
use Developer\FastSearch\Models\Synonym;
use Developer\FastSearch\Models\SearchAnalytics;

class SearchManagementController
{
    /**
     * Get stopwords
     */
    public function getStopwords(Request $request)
    {
        $language = $request->get('language', 'en');
        $stopwords = Stopword::where('language', $language)
            ->orderBy('word')
            ->pluck('word')
            ->toArray();
        
        return response()->json([
            'stopwords' => $stopwords,
            'count' => count($stopwords),
        ]);
    }

    /**
     * Add stopword
     */
    public function addStopword(Request $request)
    {
        $request->validate([
            'word' => 'required|string|max:255',
            'language' => 'string|max:10',
        ]);
        
        $word = strtolower(trim($request->word));
        $language = $request->get('language', 'en');
        
        Stopword::add($word, $language);
        
        return response()->json([
            'success' => true,
            'message' => "Stopword '{$word}' added successfully",
        ]);
    }

    /**
     * Remove stopword
     */
    public function removeStopword(Request $request, $word)
    {
        $language = $request->get('language', 'en');
        
        $removed = Stopword::remove($word, $language);
        
        if ($removed) {
            return response()->json([
                'success' => true,
                'message' => "Stopword '{$word}' removed successfully",
            ]);
        }
        
        return response()->json([
            'success' => false,
            'message' => "Stopword '{$word}' not found",
        ], 404);
    }

    /**
     * Get synonyms
     */
    public function getSynonyms(Request $request)
    {
        $language = $request->get('language', 'en');
        $word = $request->get('word');
        
        if ($word) {
            $synonyms = Synonym::getSynonyms($word, $language);
            return response()->json([
                'word' => $word,
                'synonyms' => $synonyms,
            ]);
        }
        
        $allSynonyms = Synonym::where('language', $language)
            ->orderBy('word')
            ->get()
            ->groupBy('word')
            ->map(function ($items) {
                return $items->pluck('synonym')->toArray();
            });
        
        return response()->json([
            'synonyms' => $allSynonyms,
            'count' => $allSynonyms->count(),
        ]);
    }

    /**
     * Add synonym
     */
    public function addSynonym(Request $request)
    {
        $request->validate([
            'word' => 'required|string|max:255',
            'synonym' => 'required|string|max:255',
            'language' => 'string|max:10',
        ]);
        
        $word = strtolower(trim($request->word));
        $synonym = strtolower(trim($request->synonym));
        $language = $request->get('language', 'en');
        
        Synonym::add($word, $synonym, $language);
        
        return response()->json([
            'success' => true,
            'message' => "Synonym '{$word}' <-> '{$synonym}' added successfully",
        ]);
    }

    /**
     * Remove synonym
     */
    public function removeSynonym(Request $request)
    {
        $request->validate([
            'word' => 'required|string|max:255',
            'synonym' => 'string|max:255',
            'language' => 'string|max:10',
        ]);
        
        $word = strtolower(trim($request->word));
        $synonym = $request->synonym ? strtolower(trim($request->synonym)) : null;
        $language = $request->get('language', 'en');
        
        Synonym::remove($word, $synonym, $language);
        
        return response()->json([
            'success' => true,
            'message' => $synonym 
                ? "Synonym relationship '{$word}' <-> '{$synonym}' removed successfully"
                : "All synonyms for '{$word}' removed successfully",
        ]);
    }

    /**
     * Get search analytics
     */
    public function getAnalytics(Request $request)
    {
        $limit = $request->get('limit', 20);
        
        $stats = [
            'total_queries' => SearchAnalytics::count(),
            'total_searches' => SearchAnalytics::sum('count'),
            'avg_results' => round(SearchAnalytics::avg('results_count'), 2),
            'zero_result_queries' => SearchAnalytics::where('results_count', 0)->count(),
        ];
        
        $topQueries = SearchAnalytics::getMostSearched($limit)
            ->map(function ($query) {
                return [
                    'query' => $query->query,
                    'count' => $query->count,
                    'results_count' => $query->results_count,
                    'last_searched_at' => $query->last_searched_at,
                ];
            });
        
        return response()->json([
            'stats' => $stats,
            'top_queries' => $topQueries,
        ]);
    }

    /**
     * Get suggestions for stopwords and synonyms
     */
    public function getSuggestions(Request $request)
    {
        $stopwordSuggestions = SearchAnalytics::suggestStopwords(5);
        $stopwords = collect($stopwordSuggestions)->map(function ($count, $word) {
            return [
                'word' => $word,
                'count' => $count,
                'exists' => Stopword::where('word', $word)->exists(),
            ];
        })->values();
        
        return response()->json([
            'stopwords' => $stopwords,
        ]);
    }
}


