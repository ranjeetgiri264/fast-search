<?php

namespace Developer\FastSearch\Models;

use Illuminate\Database\Eloquent\Model;

class Synonym extends Model
{
    protected $table = 'search_synonyms';
    
    protected $fillable = [
        'word',
        'synonym',
        'language',
    ];

    /**
     * Get all synonyms for a word
     */
    public static function getSynonyms($word, $language = 'en')
    {
        $word = strtolower($word);
        
        // Get direct synonyms (word -> synonym)
        $direct = static::where('word', $word)
            ->where('language', $language)
            ->pluck('synonym')
            ->toArray();
        
        // Get reverse synonyms (synonym -> word)
        $reverse = static::where('synonym', $word)
            ->where('language', $language)
            ->pluck('word')
            ->toArray();
        
        return array_unique(array_merge($direct, $reverse));
    }

    /**
     * Get replacement word (first synonym or original)
     */
    public static function getReplacement($word, $language = 'en')
    {
        $synonyms = static::getSynonyms($word, $language);
        return !empty($synonyms) ? $synonyms[0] : $word;
    }

    /**
     * Add a synonym relationship
     */
    public static function add($word, $synonym, $language = 'en')
    {
        $word = strtolower($word);
        $synonym = strtolower($synonym);
        
        // Add both directions for easier lookup
        static::firstOrCreate([
            'word' => $word,
            'synonym' => $synonym,
            'language' => $language,
        ]);
        
        // Also add reverse if not exists
        if ($word !== $synonym) {
            static::firstOrCreate([
                'word' => $synonym,
                'synonym' => $word,
                'language' => $language,
            ]);
        }
    }

    /**
     * Remove a synonym relationship
     */
    public static function remove($word, $synonym = null, $language = 'en')
    {
        $word = strtolower($word);
        
        if ($synonym) {
            $synonym = strtolower($synonym);
            static::where('word', $word)
                ->where('synonym', $synonym)
                ->where('language', $language)
                ->delete();
            
            // Also remove reverse
            static::where('word', $synonym)
                ->where('synonym', $word)
                ->where('language', $language)
                ->delete();
        } else {
            // Remove all synonyms for this word
            static::where(function($query) use ($word, $language) {
                $query->where('word', $word)
                      ->orWhere('synonym', $word);
            })->where('language', $language)
              ->delete();
        }
    }

    /**
     * Get all synonyms as array format (for backward compatibility)
     */
    public static function getAllAsArray($language = 'en')
    {
        $synonyms = static::where('language', $language)->get();
        $result = [];
        
        foreach ($synonyms as $synonym) {
            if (!isset($result[$synonym->word])) {
                $result[$synonym->word] = [];
            }
            $result[$synonym->word][] = $synonym->synonym;
        }
        
        return $result;
    }
}


