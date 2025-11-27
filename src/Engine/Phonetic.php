<?php

namespace Developer\FastSearch\Engine;

class Phonetic
{
    /**
     * Encode text using metaphone algorithm
     * Handles typos and similar-sounding words
     */
    public static function encode($text)
    {
        // For phrases, encode each word and combine
        $words = explode(' ', $text);
        $encoded = array_map(function($word) {
            return metaphone($word);
        }, $words);
        
        return implode(' ', $encoded);
    }

    /**
     * Encode text using Soundex algorithm
     * Alternative phonetic algorithm
     */
    public static function encodeSoundex($text)
    {
        $words = explode(' ', $text);
        $encoded = array_map(function($word) {
            return soundex($word);
        }, $words);
        
        return implode(' ', $encoded);
    }

    /**
     * Encode using both Metaphone and Soundex for better matching
     */
    public static function encodeDual($text)
    {
        return self::encode($text) . ' ' . self::encodeSoundex($text);
    }

    /**
     * Calculate similarity score between two strings
     */
    public static function score($keyword, $value)
    {
        return similar_text(
            metaphone($keyword),
            metaphone($value)
        );
    }

    /**
     * Check if two strings sound similar (for fuzzy matching)
     */
    public static function soundsLike($text1, $text2)
    {
        return metaphone($text1) === metaphone($text2);
    }
}
