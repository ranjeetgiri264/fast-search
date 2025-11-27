<?php

namespace Developer\FastSearch\Tests\Helpers;

use Developer\FastSearch\Tests\UnitTestCase;
use Developer\FastSearch\Helpers\TextNormalizer;

class TextNormalizerTest extends UnitTestCase
{
    public function test_cleans_text_to_lowercase()
    {
        $result = TextNormalizer::clean('Hello World');
        $this->assertEquals('hello world', $result);
    }

    public function test_removes_special_characters()
    {
        $result = TextNormalizer::clean('Hello! World@ #123');
        $this->assertEquals('hello world 123', $result);
    }

    public function test_normalizes_whitespace()
    {
        $result = TextNormalizer::clean('Hello    World   Test');
        $this->assertEquals('hello world test', $result);
    }

    public function test_handles_null_values()
    {
        $result = TextNormalizer::clean(null);
        $this->assertEquals('', $result);
    }

    public function test_handles_empty_strings()
    {
        $result = TextNormalizer::clean('');
        $this->assertEquals('', $result);
    }

    public function test_removes_leading_and_trailing_spaces()
    {
        $result = TextNormalizer::clean('  Hello World  ');
        $this->assertEquals('hello world', $result);
    }

    public function test_preserves_numbers()
    {
        $result = TextNormalizer::clean('Product 123');
        $this->assertEquals('product 123', $result);
    }
}

