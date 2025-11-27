<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Models to Index
    |--------------------------------------------------------------------------
    |
    | List of Eloquent models that should be automatically indexed.
    | Models must use the Searchable trait.
    |
    */
    'models' => [
        // Example:
        // \App\Models\Product::class,
        // \App\Models\Article::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Searchable Fields
    |--------------------------------------------------------------------------
    |
    | Default fields to index if not specified in the model.
    | Override in model using $searchable property or searchableFields() method.
    |
    */
    'default_fields' => ['name', 'title', 'description'],

    /*
    |--------------------------------------------------------------------------
    | Search Settings
    |--------------------------------------------------------------------------
    |
    | Meilisearch-like search configuration options.
    |
    */
    'search' => [
        // Maximum number of results to return (0 = unlimited)
        'max_results' => 1000,
        
        // Default number of results per page
        'per_page' => 20,
        
        // Enable prefix search (finds results that start with query)
        'prefix_search' => true,
        
        // Enable typo tolerance
        'typo_tolerance' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Typo Tolerance / Fuzzy Matching
    |--------------------------------------------------------------------------
    |
    | Configure fuzzy matching behavior (similar to Meilisearch typo tolerance).
    |
    */
    'typo_tolerance' => [
        // Enable/disable typo tolerance
        'enabled' => true,
        
        // Maximum Levenshtein distance for fuzzy matching
        // Lower = stricter (fewer matches), Higher = more lenient (more matches)
        // Recommended: 1-3 (2 is default, similar to Meilisearch)
        'max_distance' => 2,
        
        // Minimum word length to apply fuzzy matching
        // Prevents matching very short words (like "a", "i", "n")
        'min_word_length' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Ranking Rules
    |--------------------------------------------------------------------------
    |
    | Similar to Meilisearch ranking rules - determines result order.
    | Options: exact, typo, words, proximity, attribute, sort, wordsPosition
    |
    */
    'ranking' => [
        // Enable relevance scoring
        'enabled' => true,
        
        // Scoring weights (higher = more important)
        'weights' => [
            'exact_match' => 100,      // Exact phrase match
            'variation_match' => 80,   // Word variation match (e.g., "and" <-> "n")
            'word_match' => 30,        // Individual word match
            'fuzzy_match' => 25,       // Levenshtein distance match
            'phonetic_match' => 20,    // Phonetic (sound-alike) match
            'prefix_match' => 15,      // Prefix match bonus
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Stopwords
    |--------------------------------------------------------------------------
    |
    | Stopwords are managed in the database (search_stopwords table).
    | Use: php artisan search:stopwords seed (to seed from default list)
    | Use: php artisan search:stopwords add/remove/list (to manage)
    |
    | Stopwords are automatically filtered during search.
    |
    */
    'stopwords' => [
        // Enable stopword filtering
        'enabled' => true,
        
        // Default language for stopwords
        'default_language' => 'en',
    ],

    /*
    |--------------------------------------------------------------------------
    | Synonyms
    |--------------------------------------------------------------------------
    |
    | Synonyms are managed in the database (search_synonyms table).
    | Use: php artisan search:synonyms seed (to seed from default list)
    | Use: php artisan search:synonyms add/remove/list (to manage)
    |
    | Synonyms are automatically applied during indexing and searching.
    |
    */
    'synonyms' => [
        // Enable synonym expansion
        'enabled' => true,
        
        // Default language for synonyms
        'default_language' => 'en',
    ],

    /*
    |--------------------------------------------------------------------------
    | Phonetic Matching
    |--------------------------------------------------------------------------
    |
    | Configure phonetic algorithms for typo tolerance.
    |
    */
    'phonetic' => [
        // Enable phonetic matching
        'enabled' => true,
        
        // Algorithm to use: 'metaphone', 'soundex', or 'dual' (both)
        'algorithm' => 'metaphone',
    ],

    /*
    |--------------------------------------------------------------------------
    | Indexing Settings
    |--------------------------------------------------------------------------
    |
    | Configure how documents are indexed.
    |
    */
    'indexing' => [
        // Enable automatic indexing on model events (created/updated/deleted)
        'auto_index' => true,
        
        // Chunk size for bulk indexing
        'chunk_size' => 100,
        
        // Enable table partitioning by model (advanced feature)
        // WARNING: Only enable if you have millions of records per model
        // Not recommended for most use cases - adds complexity without much benefit
        'enable_partitioning' => false,
        
        // Number of partitions (only used if enable_partitioning is true)
        // Recommended: 10-20 partitions for most cases
        'partition_count' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue Configuration
    |--------------------------------------------------------------------------
    |
    | Configure queueable indexing for large datasets.
    |
    */
    'queue' => [
        // Enable queueable indexing
        'enabled' => false,
        
        // Queue connection to use (null = default)
        'connection' => null,
        
        // Queue name
        'queue' => 'default',
    ],

    /*
    |--------------------------------------------------------------------------
    | Highlighting
    |--------------------------------------------------------------------------
    |
    | Configure search result highlighting.
    |
    */
    'highlight' => [
        // Enable highlighting in search results
        'enabled' => false,
        
        // HTML tag to wrap highlighted matches
        'tag' => 'mark',
        
        // CSS class for highlighted matches
        'class' => 'highlight',
    ],

    /*
    |--------------------------------------------------------------------------
    | Suggestions / Autocomplete
    |--------------------------------------------------------------------------
    |
    | Configure search suggestions for autocomplete.
    |
    */
    'suggestions' => [
        // Enable suggestions
        'enabled' => true,
        
        // Minimum prefix length to generate suggestions
        'min_prefix_length' => 2,
        
        // Maximum number of suggestions
        'max_suggestions' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Search Analytics
    |--------------------------------------------------------------------------
    |
    | Track search queries to learn patterns and suggest stopwords/synonyms.
    |
    */
    'analytics' => [
        // Enable search analytics tracking
        'enabled' => true,
        
        // Auto-learn stopwords from frequent searches
        'auto_learn_stopwords' => false,
        
        // Auto-learn synonyms from similar search patterns
        'auto_learn_synonyms' => false,
        
        // Minimum search count to consider for suggestions
        'min_search_count' => 5,
    ],

];
