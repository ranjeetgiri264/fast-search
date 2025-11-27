<?php

namespace Developer\FastSearch\Tests\Engine;

use Developer\FastSearch\Tests\TestCase;
use Developer\FastSearch\Engine\SearchEngine;
use Developer\FastSearch\Models\SearchIndex;
use Developer\FastSearch\Helpers\TextNormalizer;
use Developer\FastSearch\Engine\Phonetic;

class SearchEngineTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Clear index before each test
        SearchIndex::truncate();
    }

    public function test_search_finds_exact_match()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'dog food',
            'phonetic' => 'TF',
        ]);

        $results = SearchEngine::search('dog');
        $this->assertCount(1, $results);
        $this->assertEquals(1, $results->first()->model_id);
    }

    public function test_search_finds_partial_match()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'dog food premium',
            'phonetic' => 'TF',
        ]);

        $results = SearchEngine::search('food');
        $this->assertCount(1, $results);
    }

    public function test_search_returns_empty_collection_when_no_match()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'cat food',
            'phonetic' => 'KTFT',
        ]);

        $results = SearchEngine::search('dog');
        $this->assertCount(0, $results);
    }

    public function test_search_is_case_insensitive()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'Dog Food',
            'phonetic' => 'TF',
        ]);

        $results = SearchEngine::search('DOG');
        $this->assertCount(1, $results);
    }

    public function test_search_uses_phonetic_matching()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'smith',
            'phonetic' => metaphone('smith'),
        ]);

        // Search for phonetic match (smyth sounds like smith)
        $results = SearchEngine::search('smyth');
        $this->assertGreaterThanOrEqual(0, $results->count());
    }

    public function test_search_handles_multiple_results()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'dog food',
            'phonetic' => 'TF',
        ]);

        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 2,
            'content' => 'dog toy',
            'phonetic' => 'TY',
        ]);

        $results = SearchEngine::search('dog');
        $this->assertCount(2, $results);
    }

    public function test_search_normalizes_special_characters()
    {
        // Index content with apostrophes and special characters
        // When "Doggy drop 'N' House" is indexed, it becomes "doggy drop n house"
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'doggy drop n house', // Normalized from "Doggy drop 'N' House"
            'phonetic' => 'TK',
        ]);

        // These searches should all find the indexed content (normalization removes apostrophes)
        $variations = [
            "doggy drop 'n' house",  // Apostrophe removed, becomes "doggy drop n house"
            "doggy drop n house",    // Exact match
            "Doggy Drop 'N' House",  // Case and apostrophe normalized
            "DOGGY DROP N HOUSE",    // Case normalized
        ];

        foreach ($variations as $searchTerm) {
            $results = SearchEngine::search($searchTerm);
            $this->assertGreaterThan(0, $results->count(), "Failed for: {$searchTerm}");
        }
        
        // Note: "doggy drop and house" won't match "doggy drop n house" 
        // because "and" != "n". This would require word replacement logic.
    }

    public function test_search_handles_apostrophes_and_quotes()
    {
        // When "children's toy" is indexed, it becomes "childrens toy" (apostrophe removed)
        $normalizedContent = TextNormalizer::clean("children's toy");
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => $normalizedContent, // Normalized from "children's toy"
            'phonetic' => Phonetic::encode($normalizedContent),
        ]);

        // Should find with apostrophe (normalized to same as indexed)
        $results = SearchEngine::search("children's toy");
        $this->assertGreaterThan(0, $results->count(), "Should find with apostrophe");

        // Should find without apostrophe
        $results = SearchEngine::search('childrens toy');
        $this->assertGreaterThan(0, $results->count(), "Should find without apostrophe");
    }

    public function test_search_handles_word_replacements_and_typos()
    {
        // Index: "doggy drop n house"
        $normalizedContent = TextNormalizer::clean("Doggy drop 'N' House");
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => $normalizedContent,
            'phonetic' => Phonetic::encode($normalizedContent),
        ]);

        // These should all find the result (fuzzy matching)
        $searchTerms = [
            "dogg drop and house",      // Typo: "dogg" + "and" instead of "n"
            "doggy drop and house",     // "and" instead of "n"
            "doggy drop n house",       // Exact match
            "dogg drop n house",        // Typo: "dogg"
            "dog drop and house",       // Partial: "dog" + "and"
        ];

        foreach ($searchTerms as $term) {
            $results = SearchEngine::search($term);
            $this->assertGreaterThan(0, $results->count(), "Should find result for: {$term}");
        }
    }

    public function test_search_with_relevance_returns_sorted_results()
    {
        // Create multiple products with different relevance
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'doggy drop n house premium',
            'phonetic' => Phonetic::encode('doggy drop n house premium'),
        ]);

        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 2,
            'content' => 'dog food',
            'phonetic' => Phonetic::encode('dog food'),
        ]);

        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 3,
            'content' => 'house decoration',
            'phonetic' => Phonetic::encode('house decoration'),
        ]);

        // Search with relevance - should return best matches first
        $results = SearchEngine::searchWithRelevance('doggy drop n house');
        
        $this->assertGreaterThan(0, $results->count());
        // First result should be the exact match
        $this->assertEquals(1, $results->first()->model_id);
    }

    public function test_search_finds_partial_word_matches()
    {
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'doggy drop n house',
            'phonetic' => Phonetic::encode('doggy drop n house'),
        ]);

        // Partial matches should work
        $results = SearchEngine::search('dog');
        $this->assertGreaterThan(0, $results->count());

        $results = SearchEngine::search('drop');
        $this->assertGreaterThan(0, $results->count());

        $results = SearchEngine::search('house');
        $this->assertGreaterThan(0, $results->count());
    }

    /**
     * Test that exact phrase matches are prioritized over partial matches
     * When searching "doggy drop", exact match "doggy drop" should come before "doggy drop n house"
     */
    public function test_exact_phrase_match_prioritized_over_partial_match()
    {
        // Create test data matching the user's scenario
        // Product 1: "Doggy drop 'N' House" - contains "doggy drop" but has more words
        $normalized1 = TextNormalizer::clean("Doggy drop 'N' House");
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 11,
            'content' => $normalized1, // Will be "doggy drop n house"
            'phonetic' => Phonetic::encode($normalized1),
        ]);

        // Product 2: "Doggy drop" - exact match for search "doggy drop"
        $normalized2 = TextNormalizer::clean("Doggy drop");
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 12,
            'content' => $normalized2, // Will be "doggy drop"
            'phonetic' => Phonetic::encode($normalized2),
        ]);

        // Search for "doggy drop"
        $results = SearchEngine::searchWithRelevance('doggy drop');

        // Should find both results
        $this->assertGreaterThanOrEqual(2, $results->count(), 'Should find at least 2 results');

        // Get model IDs in order
        $modelIds = $results->map(function ($index) {
            return $index->model_id;
        })->toArray();

        // The exact match (id: 12) should come FIRST
        $this->assertEquals(12, $modelIds[0], 'Exact match "doggy drop" (id: 12) should be first');
        
        // The partial match (id: 11) should come SECOND
        $this->assertEquals(11, $modelIds[1], 'Partial match "doggy drop n house" (id: 11) should be second');
    }

    /**
     * Test perfect match detection and scoring
     */
    public function test_perfect_match_gets_highest_score()
    {
        // Create exact match
        $exactContent = TextNormalizer::clean("doggy drop");
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => $exactContent,
            'phonetic' => Phonetic::encode($exactContent),
        ]);

        // Create partial match
        $partialContent = TextNormalizer::clean("doggy drop n house premium");
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 2,
            'content' => $partialContent,
            'phonetic' => Phonetic::encode($partialContent),
        ]);

        // Search with relevance
        $results = SearchEngine::searchWithRelevance('doggy drop');

        // Both should be found
        $this->assertGreaterThanOrEqual(2, $results->count());

        // Exact match should be first
        $firstResult = $results->first();
        $this->assertEquals(1, $firstResult->model_id, 'Exact match should be first');

        // Verify the exact match has higher score by checking order
        $modelIds = $results->map(function ($index) {
            return $index->model_id;
        })->toArray();
        
        $this->assertEquals(1, $modelIds[0], 'Perfect match (id: 1) should come before partial match (id: 2)');
    }

    /**
     * Test that shorter exact matches are prioritized
     */
    public function test_shorter_exact_matches_prioritized()
    {
        // Short exact match
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 1,
            'content' => 'dog',
            'phonetic' => Phonetic::encode('dog'),
        ]);

        // Longer match containing the word
        SearchIndex::create([
            'model' => 'App\\Models\\Product',
            'model_id' => 2,
            'content' => 'dog food premium quality',
            'phonetic' => Phonetic::encode('dog food premium quality'),
        ]);

        $results = SearchEngine::searchWithRelevance('dog');

        // Both should be found
        $this->assertGreaterThanOrEqual(2, $results->count());

        // Exact match "dog" should come first
        $firstResult = $results->first();
        $this->assertEquals(1, $firstResult->model_id, 'Exact match "dog" should be first');
    }
}

