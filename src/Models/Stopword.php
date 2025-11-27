<?php

namespace Developer\FastSearch\Models;

use Illuminate\Database\Eloquent\Model;

class Stopword extends Model
{
    protected $table = 'search_stopwords';
    
    protected $fillable = [
        'word',
        'language',
    ];

    /**
     * Get all stopwords for a language
     */
    public static function getWords($language = 'en')
    {
        return static::where('language', $language)
            ->pluck('word')
            ->map(fn($word) => strtolower($word))
            ->toArray();
    }

    /**
     * Check if a word is a stopword
     */
    public static function isStopword($word, $language = 'en')
    {
        return static::where('language', $language)
            ->where('word', strtolower($word))
            ->exists();
    }

    /**
     * Add a stopword
     */
    public static function add($word, $language = 'en')
    {
        return static::firstOrCreate([
            'word' => strtolower($word),
            'language' => $language,
        ]);
    }

    /**
     * Remove a stopword
     */
    public static function remove($word, $language = 'en')
    {
        return static::where('word', strtolower($word))
            ->where('language', $language)
            ->delete();
    }
}


