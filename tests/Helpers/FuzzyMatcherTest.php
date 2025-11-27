<?php

namespace Developer\FastSearch\Tests\Helpers;

use Developer\FastSearch\Tests\UnitTestCase;
use Developer\FastSearch\Helpers\FuzzyMatcher;

class FuzzyMatcherTest extends UnitTestCase
{
    public function test_levenshtein_distance_calculates_correctly()
    {
        // "dogg" to "doggy" = 2 edits (add 'g' and 'y')
        // Actually, it's 1 edit: replace 'g' with 'gy' or add 'y' after 'g'
        // Levenshtein counts: insert 'y' = 1 edit
        $distance = FuzzyMatcher::levenshteinDistance('dogg', 'doggy');
        $this->assertGreaterThanOrEqual(1, $distance);
        $this->assertLessThanOrEqual(2, $distance);
        
        // "cat" to "dog" = 3 edits (all different)
        $distance = FuzzyMatcher::levenshteinDistance('cat', 'dog');
        $this->assertEquals(3, $distance);
        
        // Same word = 0 distance
        $distance = FuzzyMatcher::levenshteinDistance('test', 'test');
        $this->assertEquals(0, $distance);
    }

    public function test_is_similar_returns_true_for_similar_words()
    {
        // "dogg" is similar to "doggy" (distance 1 - just add 'y')
        $this->assertTrue(FuzzyMatcher::isSimilar('dogg', 'doggy', 1));
        $this->assertTrue(FuzzyMatcher::isSimilar('dogg', 'doggy', 2));
        $this->assertTrue(FuzzyMatcher::isSimilar('dogg', 'doggy', 3));
        
        // But not with distance 0 (exact match only)
        $this->assertFalse(FuzzyMatcher::isSimilar('dogg', 'doggy', 0));
    }

    public function test_similarity_score_returns_percentage()
    {
        // Same word = 100%
        $score = FuzzyMatcher::similarityScore('test', 'test');
        $this->assertEquals(100, $score);
        
        // "dogg" to "doggy" should have high similarity
        $score = FuzzyMatcher::similarityScore('dogg', 'doggy');
        $this->assertGreaterThan(60, $score);
        $this->assertLessThanOrEqual(100, $score);
    }

    public function test_fuzzy_match_finds_similar_words()
    {
        $text = 'doggy drop n house premium';
        
        // Should find "doggy" when searching for "dogg"
        $this->assertTrue(FuzzyMatcher::fuzzyMatch('dogg', $text, 2));
        
        // Should find "drop" when searching for "dropp" (typo)
        $this->assertTrue(FuzzyMatcher::fuzzyMatch('dropp', $text, 2));
        
        // Should not find completely different words
        $this->assertFalse(FuzzyMatcher::fuzzyMatch('cat', $text, 2));
    }

    public function test_fuzzy_match_score_returns_reasonable_scores()
    {
        $text = 'doggy drop n house';
        
        // Exact match should score high
        $score = FuzzyMatcher::fuzzyMatchScore('doggy drop n house', $text);
        $this->assertGreaterThan(90, $score);
        
        // Similar match should score medium
        $score = FuzzyMatcher::fuzzyMatchScore('dogg drop n house', $text);
        $this->assertGreaterThan(50, $score);
        
        // Different text should score low
        $score = FuzzyMatcher::fuzzyMatchScore('cat food', $text);
        $this->assertLessThan(50, $score);
    }

    public function test_find_similar_words_returns_matching_words()
    {
        $text = 'doggy drop n house premium';
        
        // Find words similar to "dogg"
        $similar = FuzzyMatcher::findSimilarWords('dogg', $text, 2);
        $this->assertContains('doggy', $similar);
        
        // Find words similar to "dropp"
        $similar = FuzzyMatcher::findSimilarWords('dropp', $text, 2);
        $this->assertContains('drop', $similar);
    }

    public function test_respects_min_word_length()
    {
        // Very short words should not match
        $this->assertFalse(FuzzyMatcher::isSimilar('a', 'b', 2));
        $this->assertFalse(FuzzyMatcher::isSimilar('n', 'm', 2));
        
        // But longer words should
        $this->assertTrue(FuzzyMatcher::isSimilar('dog', 'doggy', 2));
    }
}

