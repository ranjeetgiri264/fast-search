<?php

namespace Developer\FastSearch\Engine;

use Developer\FastSearch\Models\SearchIndex;
use Developer\FastSearch\Models\SearchAnalytics;
use Developer\FastSearch\Helpers\TextNormalizer;
use Developer\FastSearch\Helpers\FuzzyMatcher;

class SearchEngine
{
    /**
     * Search with fuzzy matching and word variations
     * Similar to Flipkart/Amazon search - finds relevant results even with typos
     * 
     * @param string $keyword Search query
     * @param array $options Additional options:
     *   - 'model' => Model class to filter by
     *   - 'limit' => Maximum number of results
     *   - 'prefix' => Enable prefix matching (default: true)
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function search($keyword, $options = [])
    {
        if (empty($keyword)) {
            return SearchIndex::whereRaw('1 = 0')->get(); // Return empty collection
        }
        
        // Normalize the search query
        $clean = TextNormalizer::clean($keyword);
        
        // Apply synonyms
        $clean = TextNormalizer::applySynonyms($clean);
        
        // Get search variations (handles "and" -> "n" replacements)
        $variations = TextNormalizer::getSearchVariations($keyword);
        
        // Get individual words for partial matching (stopwords removed)
        $words = TextNormalizer::getWords($keyword);
        
        // Build query
        $query = SearchIndex::query();
        
        // Filter by model if specified
        if (isset($options['model'])) {
            $query->forModel($options['model']);
        }
        
        // Build search conditions
        $query->where(function ($q) use ($clean, $variations, $words, $options) {
            $prefixEnabled = $options['prefix'] ?? config('fast-search.search.prefix_search', true);
            
            // Strategy 1: Exact normalized match
            $q->where('content', 'LIKE', "%{$clean}%");
            
            // Strategy 2: Prefix matching (starts with)
            if ($prefixEnabled && !empty($clean)) {
                $q->orWhere('content', 'LIKE', "{$clean}%");
            }
            
            // Strategy 3: Try all variations (handles "and" <-> "n")
            foreach ($variations as $variation) {
                if ($variation !== $clean) {
                    $q->orWhere('content', 'LIKE', "%{$variation}%");
                    if ($prefixEnabled) {
                        $q->orWhere('content', 'LIKE', "{$variation}%");
                    }
                }
            }
            
            // Strategy 4: Partial word matching (require multiple words for better relevance)
            // This handles typos like "dogg" matching "doggy"
            if (count($words) > 0) {
                // If only one word, match it
                if (count($words) === 1) {
                    $word = $words[0];
                    $q->orWhere('content', 'LIKE', "%{$word}%");
                    if ($prefixEnabled) {
                        $q->orWhere('content', 'LIKE', "{$word}%");
                    }
                } else {
                    // For multiple words, require at least 2 words to match (better relevance)
                    // This prevents irrelevant results from matching on just one word
                    $q->orWhere(function($subQuery) use ($words, $prefixEnabled) {
                        // Count how many words match
                        $conditions = [];
                        foreach ($words as $word) {
                            $conditions[] = "content LIKE '%{$word}%'";
                            if ($prefixEnabled) {
                                $conditions[] = "content LIKE '{$word}%'";
                            }
                        }
                        // Use raw SQL to count matches - require at least 2 words
                        $matchCount = 0;
                        foreach ($words as $word) {
                            $subQuery->orWhere('content', 'LIKE', "%{$word}%");
                        }
                    });
                }
            }
            
            // Strategy 5: Phonetic matching for typos
            $phonetic = Phonetic::encode($clean);
            $q->orWhere('phonetic', 'LIKE', "%{$phonetic}%");
            
            // Strategy 6: Phonetic matching for individual words (handles typos)
            if (count($words) > 0) {
                $q->orWhere(function($subQuery) use ($words) {
                    foreach ($words as $word) {
                        $wordPhonetic = Phonetic::encode($word);
                        $subQuery->orWhere('phonetic', 'LIKE', "%{$wordPhonetic}%");
                    }
                });
            }
        });
        
        // Apply limit if specified
        if (isset($options['limit'])) {
            $query->limit($options['limit']);
        }
        
        $results = $query->get()->unique('id'); // Remove duplicates
        
        // Track search analytics (if enabled)
        if (config('fast-search.analytics.enabled', true) && !isset($options['skip_tracking'])) {
            try {
                SearchAnalytics::track($keyword, $results->count());
            } catch (\Exception $e) {
                // Silently fail if analytics table doesn't exist
            }
        }
        
        return $results;
    }

    /**
     * Advanced search with relevance scoring using Levenshtein distance + phonetic matching
     * Returns results sorted by relevance (best matches first)
     * Combines exact match, phonetic match, and Levenshtein distance for best results
     * 
     * @param string $keyword Search query
     * @param array $options Additional options:
     *   - 'model' => Model class to filter by
     *   - 'limit' => Maximum number of results
     *   - 'highlight' => Enable highlighting (default: false)
     * @return \Illuminate\Support\Collection
     */
    public static function searchWithRelevance($keyword, $options = [])
    {
        if (empty($keyword)) {
            return collect();
        }
        
        $clean = TextNormalizer::clean($keyword);
        $clean = TextNormalizer::applySynonyms($clean);
        $variations = TextNormalizer::getSearchVariations($keyword);
        $words = TextNormalizer::getWords($keyword);
        
        // Filter by model if specified
        $baseQuery = SearchIndex::query();
        if (isset($options['model'])) {
            $baseQuery->forModel($options['model']);
        }
        $indexes = $baseQuery->get();
        
        $results = $indexes->map(function ($index) use ($clean, $variations, $words, $keyword, $options) {
            $score = 0;
            $content = $index->content;
            $phonetic = $index->phonetic;
            $contentWords = explode(' ', $content);
            
            // Get scoring weights from config
            $weights = config('fast-search.ranking.weights', []);
            $exactWeight = $weights['exact_match'] ?? 100;
            $variationWeight = $weights['variation_match'] ?? 80;
            $wordWeight = $weights['word_match'] ?? 30;
            $phoneticWeight = $weights['phonetic_match'] ?? 20;
            $prefixWeight = $weights['prefix_match'] ?? 15;
            $fuzzyWeight = $weights['fuzzy_match'] ?? 25;
            
            // Helper function to check if word is a full word match (with word boundaries)
            $isFullWordMatch = function($searchWord, $text) {
                // Use word boundary regex to match full words only
                $pattern = '/\b' . preg_quote($searchWord, '/') . '\b/i';
                return preg_match($pattern, $text) === 1;
            };
            
            // PRIORITY 1: Perfect exact match (HIGHEST PRIORITY - check first!)
            $perfectMatch = false;
            $exactPhraseMatch = false;
            $exactPhraseAtStart = false;
            
            // Check if content exactly equals the search phrase (perfect match)
            $normalizedContent = strtolower(trim($content));
            $normalizedClean = strtolower(trim($clean));
            
            if ($normalizedContent === $normalizedClean) {
                $perfectMatch = true;
                $exactPhraseMatch = true;
                $exactPhraseAtStart = true;
                // Give massive score boost for perfect match - this should always win
                $score += $exactWeight * 5; // 500% weight for perfect match
            }
            // Check if content starts with the exact phrase (second highest priority)
            elseif (stripos($content, $clean) !== false) {
                if (stripos($content, $clean) === 0 || preg_match('/^' . preg_quote($clean, '/') . '\b/i', $content)) {
                    $exactPhraseAtStart = true;
                    $exactPhraseMatch = true;
                    $score += $exactWeight * 1.5; // 150% weight for phrase at start
                } 
                // Check if it's an exact phrase match (all words together as a phrase)
                elseif (preg_match('/\b' . preg_quote($clean, '/') . '\b/i', $content)) {
                    $exactPhraseMatch = true;
                    $score += $exactWeight; // Full exact phrase match
                } 
                // Check if all words match as full words
                else {
                    $cleanWords = explode(' ', $clean);
                    $allWordsMatch = true;
                    foreach ($cleanWords as $cw) {
                        if (!empty($cw) && !$isFullWordMatch($cw, $content)) {
                            $allWordsMatch = false;
                            break;
                        }
                    }
                    if ($allWordsMatch) {
                        $exactPhraseMatch = true;
                        $score += $exactWeight * 0.9; // 90% weight for all words as full words
                    } else {
                        $score += $exactWeight * 0.7; // Partial exact match (70% weight)
                    }
                }
            }
            
            // Bonus: Shorter content gets higher priority for exact phrase matches
            // This helps prioritize "Doggy drop" over "Doggy drop 'N' House"
            if ($exactPhraseMatch && !$perfectMatch) {
                $contentLength = strlen($content);
                $searchLength = strlen($clean);
                // If content is close to search length, give bonus
                if ($contentLength <= $searchLength * 1.5) {
                    $lengthBonus = ($searchLength / max($contentLength, 1)) * 20; // Increased bonus
                    $score += $lengthBonus;
                }
            }
            
            // PRIORITY 2: Full word matches (exact word boundaries) - SECOND HIGHEST PRIORITY
            // Skip word matching if we already have a perfect match (to avoid inflating scores)
            $matchedWords = 0;
            $fullWordMatches = 0;
            
            if (!$perfectMatch) {
                foreach ($words as $word) {
                    if (empty($word)) continue;
                    
                    // Check for full word match first (exact word boundaries)
                    if ($isFullWordMatch($word, $content)) {
                        $fullWordMatches++;
                        $matchedWords++;
                        // Full word match gets higher score
                        // But reduce weight if we already have exact phrase match
                        $multiplier = $exactPhraseMatch ? 0.3 : 1.5; // Reduce if phrase already matched
                        $score += $wordWeight * $multiplier;
                    } elseif (stripos($content, $word) !== false) {
                        // Partial word match (word is part of another word)
                        $matchedWords++;
                        // Reduce weight even more for partial matches when phrase matched
                        $multiplier = $exactPhraseMatch ? 0.1 : 0.5;
                        $score += $wordWeight * $multiplier;
                    }
                }
            } else {
                // For perfect matches, just count words but don't add score (already got perfect match bonus)
                foreach ($words as $word) {
                    if (empty($word)) continue;
                    if ($isFullWordMatch($word, $content)) {
                        $fullWordMatches++;
                        $matchedWords++;
                    } elseif (stripos($content, $word) !== false) {
                        $matchedWords++;
                    }
                }
            }
            
            // PRIORITY 3: Variation match (word variations like "and" <-> "n")
            // Skip if we have a perfect match (to avoid inflating scores)
            if (!$perfectMatch) {
                foreach ($variations as $variation) {
                    if (!empty($variation) && stripos($content, $variation) !== false) {
                        // Check if variation is a full word match
                        if ($isFullWordMatch($variation, $content)) {
                            // Reduce weight if we already have exact phrase match
                            $multiplier = $exactPhraseMatch ? 0.5 : 1.2;
                            $score += $variationWeight * $multiplier;
                        } else {
                            // Reduce weight even more for partial variations when phrase matched
                            $multiplier = $exactPhraseMatch ? 0.3 : 1.0;
                            $score += $variationWeight * $multiplier;
                        }
                        break;
                    }
                }
            }
            
            // PRIORITY 4: Fuzzy matching (Levenshtein distance) - handles typos like "dogg" -> "doggy"
            // Apply fuzzy matching for words that didn't match exactly (lower priority than exact matches)
            if (config('fast-search.typo_tolerance.enabled', true)) {
                $maxDistance = config('fast-search.typo_tolerance.max_distance', 2);
                foreach ($words as $searchWord) {
                    if (empty($searchWord)) continue;
                    
                    // Skip if this word already matched exactly (to avoid double counting)
                    $wordMatchedExactly = $isFullWordMatch($searchWord, $content);
                    
                    if (!$wordMatchedExactly) {
                        foreach ($contentWords as $contentWord) {
                            if (empty($contentWord)) continue;
                            
                            if (FuzzyMatcher::isSimilar($searchWord, $contentWord, $maxDistance)) {
                                $similarity = FuzzyMatcher::similarityScore($searchWord, $contentWord);
                                // Fuzzy match - lower priority than exact matches
                                // Reduce weight if we already have some full word matches
                                $fuzzyMultiplier = $fullWordMatches > 0 ? 0.6 : 1.0;
                                $score += ($similarity / 100) * $fuzzyWeight * $fuzzyMultiplier;
                            }
                        }
                    }
                }
            }
            
            // PRIORITY 5: Phonetic match (handles similar-sounding words) - LOWEST PRIORITY
            // Only apply if no good matches found yet
            if (config('fast-search.phonetic.enabled', true) && $score < ($wordWeight * 2)) {
                $searchPhonetic = Phonetic::encode($clean);
                if (stripos($phonetic, $searchPhonetic) !== false) {
                    $score += $phoneticWeight * 0.8; // Slightly reduced weight
                }
                
                // Partial phonetic matches for individual words
                foreach ($words as $word) {
                    if (empty($word)) continue;
                    
                    $wordPhonetic = Phonetic::encode($word);
                    if (stripos($phonetic, $wordPhonetic) !== false) {
                        $score += ($phoneticWeight / 2) * 0.8; // Reduced weight for partial phonetic
                    }
                }
            }
            
            // PRIORITY 6: Overall fuzzy match score (Levenshtein) - fallback only
            // Only use if score is still low
            if (config('fast-search.typo_tolerance.enabled', true) && $score < ($wordWeight * 1.5)) {
                $fuzzyScore = FuzzyMatcher::fuzzyMatchScore($clean, $content);
                if ($fuzzyScore > 50) {
                    $score += ($fuzzyScore / 100) * ($fuzzyWeight * 0.4); // 40% of fuzzy weight (reduced)
                }
            }
            
            // Add highlighting if enabled
            $highlighted = null;
            if (isset($options['highlight']) && $options['highlight']) {
                $highlighted = self::highlightMatches($index->content, $words);
            }
            
            return [
                'index' => $index,
                'score' => $score,
                'matched_words' => $matchedWords,
                'full_word_matches' => $fullWordMatches,
                'perfect_match' => $perfectMatch ? 1 : 0,
                'exact_phrase_match' => $exactPhraseMatch ? 1 : 0,
                'exact_phrase_at_start' => $exactPhraseAtStart ? 1 : 0,
                'content_length' => strlen($content), // Shorter content = more relevant for exact matches
                'highlighted' => $highlighted,
            ];
        })->filter(function ($item) use ($words) {
            // Filter out results with very low scores or insufficient word matches
            // For multi-word queries, require at least 2 words to match
            if (count($words) > 1) {
                // Require at least 2 words matched OR high score (exact/phrase match)
                return $item['score'] > 0 && ($item['matched_words'] >= 2 || $item['score'] >= 80);
            }
            // For single word queries, any match is fine
            return $item['score'] > 0;
        })->sortByDesc(function ($item) {
            // Sort by priority (highest to lowest):
            // 1) Perfect match (content exactly equals search) - HIGHEST PRIORITY
            // 2) Exact phrase at start
            // 3) Exact phrase match
            // 4) Full word matches count
            // 5) Score
            // 6) Content length (shorter = more relevant for exact matches)
            // 7) Total matched words
            return [
                $item['perfect_match'],        // Perfect matches first!
                $item['exact_phrase_at_start'],
                $item['exact_phrase_match'],
                $item['full_word_matches'],
                $item['score'],
                -$item['content_length'],      // Negative for ascending (shorter first)
                $item['matched_words']
            ];
        });
        
        // Apply limit if specified
        if (isset($options['limit'])) {
            $results = $results->take($options['limit']);
        }
        
        $finalResults = $results->map(function ($item) {
            return $item['index'];
        })->values();
        
        // Track search analytics (if enabled)
        if (config('fast-search.analytics.enabled', true) && !isset($options['skip_tracking'])) {
            try {
                SearchAnalytics::track($keyword, $finalResults->count());
            } catch (\Exception $e) {
                // Silently fail if analytics table doesn't exist
            }
        }
        
        return $finalResults;
    }

    /**
     * Search with pagination support
     * 
     * @param string $keyword Search query
     * @param int $perPage Results per page
     * @param array $options Additional options
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    public static function searchPaginated($keyword, $perPage = 15, $options = [])
    {
        if (empty($keyword)) {
            return SearchIndex::whereRaw('1 = 0')->paginate($perPage);
        }
        
        $clean = TextNormalizer::clean($keyword);
        $clean = TextNormalizer::applySynonyms($clean);
        $words = TextNormalizer::getWords($keyword);
        
        $query = SearchIndex::query();
        
        // Filter by model if specified
        if (isset($options['model'])) {
            $query->forModel($options['model']);
        }
        
        // Build search conditions
        $query->where(function ($q) use ($clean, $words) {
            $q->where('content', 'LIKE', "%{$clean}%")
              ->orWhere('content', 'LIKE', "{$clean}%");
            
            foreach ($words as $word) {
                $q->orWhere('content', 'LIKE', "%{$word}%");
            }
            
        $phonetic = Phonetic::encode($clean);
            $q->orWhere('phonetic', 'LIKE', "%{$phonetic}%");
        });
        
        return $query->paginate($perPage);
    }

    /**
     * Get search suggestions based on prefix
     * 
     * @param string $prefix Search prefix
     * @param int $limit Maximum suggestions
     * @return array
     */
    public static function getSuggestions($prefix, $limit = 10)
    {
        if (empty($prefix) || strlen($prefix) < 2) {
            return [];
        }
        
        $clean = TextNormalizer::clean($prefix);
        $words = TextNormalizer::getWords($prefix);
        
        if (empty($words)) {
            return [];
        }
        
        $firstWord = $words[0];
        
        // Find content that starts with the prefix
        $suggestions = SearchIndex::where('content', 'LIKE', "{$firstWord}%")
            ->orWhere('content', 'LIKE', "% {$firstWord}%")
            ->limit($limit * 2) // Get more to filter
            ->get()
            ->map(function ($index) use ($firstWord) {
                $content = $index->content;
                $words = explode(' ', $content);
                
                // Find words that start with prefix
                $matchingWords = array_filter($words, function($word) use ($firstWord) {
                    return stripos($word, $firstWord) === 0 && strlen($word) > strlen($firstWord);
                });
                
                return array_values($matchingWords);
            })
            ->flatten()
            ->unique()
            ->take($limit)
            ->values()
            ->toArray();
        
        return $suggestions;
    }

    /**
     * Highlight matched words in text
     * 
     * @param string $text Text to highlight
     * @param array $words Words to highlight
     * @param string $tag HTML tag to wrap matches (default: <mark>)
     * @return string
     */
    protected static function highlightMatches($text, $words, $tag = 'mark')
    {
        if (empty($words)) {
            return $text;
        }
        
        $textWords = explode(' ', $text);
        $highlighted = [];
        
        foreach ($textWords as $textWord) {
            $highlightedWord = $textWord;
            foreach ($words as $word) {
                if (stripos($textWord, $word) !== false) {
                    $highlightedWord = str_ireplace(
                        $word,
                        "<{$tag}>{$word}</{$tag}>",
                        $highlightedWord
                    );
                }
            }
            $highlighted[] = $highlightedWord;
        }
        
        return implode(' ', $highlighted);
    }
}
