<?php

namespace Developer\FastSearch\Helpers;

class TextNormalizer
{
    /**
     * Common word replacements for better search matching
     */
    protected static $wordReplacements = [
        'and' => 'n',
        '&' => 'n',
        'amp' => 'n',
    ];

    /**
     * Clean and normalize text for indexing/searching
     */
    public static function clean($text)
    {
        $text = strtolower($text ?? '');
        $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
        $text = preg_replace('/\s+/', ' ', trim($text));
        
        // Apply word replacements
        $text = self::applyWordReplacements($text);
        
        return $text;
    }

    /**
     * Apply word replacements (e.g., "and" -> "n")
     */
    protected static function applyWordReplacements($text)
    {
        $words = explode(' ', $text);
        $replaced = array_map(function($word) {
            return self::$wordReplacements[$word] ?? $word;
        }, $words);
        
        return implode(' ', $replaced);
    }

    /**
     * Get search variations for fuzzy matching
     * Returns array of possible search terms
     */
    public static function getSearchVariations($text)
    {
        $clean = self::clean($text);
        $variations = [$clean];
        
        // Add original with word replacements
        $words = explode(' ', $clean);
        
        // Try variations with "and" -> "n" and vice versa
        foreach ($words as $index => $word) {
            if ($word === 'n') {
                $variation = $words;
                $variation[$index] = 'and';
                $variations[] = implode(' ', $variation);
            } elseif ($word === 'and') {
                $variation = $words;
                $variation[$index] = 'n';
                $variations[] = implode(' ', $variation);
            }
        }
        
        return array_unique($variations);
    }

    /**
     * Split text into individual words for partial matching
     */
    public static function getWords($text, $language = 'en')
    {
        $clean = self::clean($text);
        $words = array_filter(explode(' ', $clean), function($word) {
            return strlen($word) > 1; // Ignore single characters
        });
        
        // Remove stopwords from database
        if (class_exists('\Developer\FastSearch\Models\Stopword')) {
            // Check if stopwords are enabled
            if (function_exists('config') && config('fast-search.stopwords.enabled', true)) {
                $stopwords = \Developer\FastSearch\Models\Stopword::getWords($language);
                $words = array_filter($words, function($word) use ($stopwords) {
                    return !in_array(strtolower($word), $stopwords);
                });
            }
        }
        
        return array_values($words);
    }

    /**
     * Apply synonyms to text
     */
    public static function applySynonyms($text, $language = 'en')
    {
        if (class_exists('\Developer\FastSearch\Models\Synonym')) {
            // Check if synonyms are enabled
            if (function_exists('config') && config('fast-search.synonyms.enabled', true)) {
                $words = explode(' ', $text);
                
                foreach ($words as $index => $word) {
                    $replacement = \Developer\FastSearch\Models\Synonym::getReplacement($word, $language);
                    if ($replacement !== $word) {
                        $words[$index] = $replacement;
                    }
                }
                
                return implode(' ', $words);
            }
        }
        
        return $text;
    }
}
