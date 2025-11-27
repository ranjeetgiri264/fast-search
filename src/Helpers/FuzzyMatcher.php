<?php

namespace Developer\FastSearch\Helpers;

class FuzzyMatcher
{
    /**
     * Maximum Levenshtein distance for fuzzy matching
     * Lower = stricter matching, Higher = more lenient
     */
    protected static $maxDistance = null;

    /**
     * Minimum word length to apply fuzzy matching
     * Prevents matching very short words
     */
    protected static $minWordLength = 3;

    /**
     * Get max distance from config or default
     */
    protected static function getMaxDistance()
    {
        if (self::$maxDistance !== null) {
            return self::$maxDistance;
        }
        
        // Get from config if available
        if (function_exists('config')) {
            return config('fast-search.typo_tolerance.max_distance', 2);
        }
        
        return 2; // Default
    }

    /**
     * Calculate Levenshtein distance between two strings
     * Returns the minimum number of single-character edits needed
     */
    public static function levenshteinDistance($str1, $str2)
    {
        return levenshtein($str1, $str2);
    }

    /**
     * Check if two strings are similar using Levenshtein distance
     */
    public static function isSimilar($str1, $str2, $maxDistance = null)
    {
        $maxDistance = $maxDistance ?? self::getMaxDistance();
        
        // If strings are too short, use exact match
        if (strlen($str1) < self::$minWordLength || strlen($str2) < self::$minWordLength) {
            return $str1 === $str2;
        }
        
        $distance = self::levenshteinDistance($str1, $str2);
        $maxLen = max(strlen($str1), strlen($str2));
        
        // Calculate similarity percentage
        $similarity = $maxLen > 0 ? (1 - ($distance / $maxLen)) * 100 : 0;
        
        // Consider similar if distance is within threshold
        return $distance <= $maxDistance;
    }

    /**
     * Calculate similarity score (0-100) between two strings
     */
    public static function similarityScore($str1, $str2)
    {
        if ($str1 === $str2) {
            return 100;
        }
        
        $distance = self::levenshteinDistance($str1, $str2);
        $maxLen = max(strlen($str1), strlen($str2));
        
        if ($maxLen === 0) {
            return 0;
        }
        
        return (1 - ($distance / $maxLen)) * 100;
    }

    /**
     * Find similar words in a text using Levenshtein distance
     * Returns array of words that are similar to the search term
     */
    public static function findSimilarWords($searchWord, $text, $maxDistance = null)
    {
        $maxDistance = $maxDistance ?? self::getMaxDistance();
        $words = explode(' ', $text);
        $similarWords = [];
        
        foreach ($words as $word) {
            if (self::isSimilar($searchWord, $word, $maxDistance)) {
                $similarWords[] = $word;
            }
        }
        
        return $similarWords;
    }

    /**
     * Check if search term matches any word in text using fuzzy matching
     */
    public static function fuzzyMatch($searchTerm, $text, $maxDistance = null)
    {
        $maxDistance = $maxDistance ?? self::getMaxDistance();
        $searchWords = explode(' ', $searchTerm);
        $textWords = explode(' ', $text);
        
        foreach ($searchWords as $searchWord) {
            foreach ($textWords as $textWord) {
                if (self::isSimilar($searchWord, $textWord, $maxDistance)) {
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Get fuzzy match score for a search term against text
     * Returns score from 0-100
     */
    public static function fuzzyMatchScore($searchTerm, $text, $maxDistance = null)
    {
        $maxDistance = $maxDistance ?? self::getMaxDistance();
        $searchWords = explode(' ', $searchTerm);
        $textWords = explode(' ', $text);
        $totalScore = 0;
        $matchedWords = 0;
        
        foreach ($searchWords as $searchWord) {
            $bestScore = 0;
            foreach ($textWords as $textWord) {
                $score = self::similarityScore($searchWord, $textWord);
                if ($score > $bestScore) {
                    $bestScore = $score;
                }
            }
            
            if ($bestScore > 50) { // Only count if similarity > 50%
                $totalScore += $bestScore;
                $matchedWords++;
            }
        }
        
        if (count($searchWords) === 0) {
            return 0;
        }
        
        // Average score weighted by number of matched words
        return ($totalScore / count($searchWords)) * ($matchedWords / count($searchWords));
    }

    /**
     * Set maximum Levenshtein distance for fuzzy matching
     */
    public static function setMaxDistance($distance)
    {
        self::$maxDistance = $distance;
    }

    /**
     * Get current maximum Levenshtein distance setting
     */
    public static function getCurrentMaxDistance()
    {
        return self::getMaxDistance();
    }
}

