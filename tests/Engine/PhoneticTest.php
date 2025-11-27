<?php

namespace Developer\FastSearch\Tests\Engine;

use Developer\FastSearch\Tests\UnitTestCase;
use Developer\FastSearch\Engine\Phonetic;

class PhoneticTest extends UnitTestCase
{
    public function test_encodes_text_using_metaphone()
    {
        $result = Phonetic::encode('hello');
        $this->assertIsString($result);
        $this->assertEquals(metaphone('hello'), $result);
    }

    public function test_encodes_empty_string()
    {
        $result = Phonetic::encode('');
        $this->assertEquals('', $result);
    }

    public function test_similar_words_have_same_phonetic_code()
    {
        $code1 = Phonetic::encode('smith');
        $code2 = Phonetic::encode('smyth');
        $this->assertEquals($code1, $code2);
    }

    public function test_score_returns_similarity()
    {
        $score = Phonetic::score('hello', 'hello');
        $this->assertIsInt($score);
        $this->assertGreaterThan(0, $score);
    }

    public function test_score_for_identical_words()
    {
        $score = Phonetic::score('test', 'test');
        $this->assertGreaterThan(0, $score);
    }

    public function test_score_for_similar_words()
    {
        $score = Phonetic::score('smith', 'smyth');
        $this->assertGreaterThan(0, $score);
    }
}

