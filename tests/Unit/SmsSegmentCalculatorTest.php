<?php

namespace Tests\Unit;

use App\Services\SmsSegmentCalculator;
use Tests\TestCase;

class SmsSegmentCalculatorTest extends TestCase
{
    protected $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new SmsSegmentCalculator();
    }

    /** @test */
    public function test_single_part_gsm7_message_counts_as_one_segment()
    {
        $message = "Hello, this is a test message.";
        $result = $this->calculator->calculate($message);

        $this->assertEquals(1, $result['segments']);
        $this->assertEquals('GSM-7', $result['encoding']);
        $this->assertEquals(160, $result['per_segment']);
        $this->assertEquals(30, $result['length']);
    }

    /** @test */
    public function test_multi_part_gsm7_message_segments_correctly()
    {
        // 161 characters should split into 2 segments (153 chars each for multipart)
        $message = str_repeat('a', 161);
        $result = $this->calculator->calculate($message);

        $this->assertEquals(2, $result['segments']);
        $this->assertEquals('GSM-7', $result['encoding']);
        $this->assertEquals(153, $result['per_segment']);
    }

    /** @test */
    public function test_unicode_message_segment_calculation()
    {
        $message = "Hello 😀 emoji test";
        $result = $this->calculator->calculate($message);

        $this->assertEquals('UCS-2', $result['encoding']);
        $this->assertEquals(70, $result['per_segment']);
        $this->assertEquals(1, $result['segments']);
    }

    /** @test */
    public function test_unicode_multi_part_message()
    {
        // 71 unicode characters should split into 2 segments (67 chars each)
        $message = str_repeat('😀', 71);
        $result = $this->calculator->calculate($message);

        $this->assertEquals('UCS-2', $result['encoding']);
        $this->assertEquals(67, $result['per_segment']);
        $this->assertEquals(2, $result['segments']);
    }

    /** @test */
    public function test_gsm7_extended_characters_count_as_two()
    {
        // Extended characters: | ^ € { } [ ] ~ \
        $message = "Test with euro €";
        $result = $this->calculator->calculate($message);

        $this->assertEquals('GSM-7', $result['encoding']);
        // "Test with euro " = 15 chars, "€" = 2 chars = 17 total
        $this->assertEquals(17, $result['length']);
    }

    /** @test */
    public function test_message_with_special_unicode_characters()
    {
        $message = "Arabic: مرحبا Chinese: 你好";
        $result = $this->calculator->calculate($message);

        $this->assertEquals('UCS-2', $result['encoding']);
        $this->assertEquals(1, $result['segments']);
    }

    /** @test */
    public function test_empty_message_returns_zero()
    {
        $result = $this->calculator->calculate('');

        $this->assertEquals(0, $result['segments']);
        $this->assertEquals(0, $result['length']);
    }

    /** @test */
    public function test_exact_160_character_gsm7_message()
    {
        $message = str_repeat('a', 160);
        $result = $this->calculator->calculate($message);

        $this->assertEquals(1, $result['segments']);
        $this->assertEquals(160, $result['length']);
    }

    /** @test */
    public function test_exact_70_character_unicode_message()
    {
        $message = str_repeat('😀', 70);
        $result = $this->calculator->calculate($message);

        $this->assertEquals(1, $result['segments']);
        $this->assertEquals(70, $result['length']);
    }

    /** @test */
    public function test_get_encoding_detects_gsm7()
    {
        $encoding = $this->calculator->getEncoding("Hello World");
        $this->assertEquals('GSM-7', $encoding);
    }

    /** @test */
    public function test_get_encoding_detects_unicode()
    {
        $encoding = $this->calculator->getEncoding("Hello 你好");
        $this->assertEquals('UCS-2', $encoding);
    }

    /** @test */
    public function test_cost_calculation_based_on_segments()
    {
        $message = str_repeat('a', 161);
        $result = $this->calculator->calculate($message, 0.05); // $0.05 per segment

        $this->assertEquals(2, $result['segments']);
        $this->assertEquals(0.10, $result['cost']);
    }

    /** @test */
    public function test_newlines_and_carriage_returns_counted()
    {
        $message = "Line 1\nLine 2\r\nLine 3";
        $result = $this->calculator->calculate($message);

        // Should count \n and \r\n characters
        $this->assertGreaterThan(0, $result['length']);
        $this->assertEquals('GSM-7', $result['encoding']);
    }

    /** @test */
    public function test_gsm7_basic_character_set()
    {
        $gsm7chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789 @£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./:;<=>?¡ÄÖÑÜ§¿äöñüà";
        $encoding = $this->calculator->getEncoding($gsm7chars);

        $this->assertEquals('GSM-7', $encoding);
    }

    /** @test */
    public function test_result_includes_all_required_fields()
    {
        $result = $this->calculator->calculate("Test message");

        $this->assertArrayHasKey('segments', $result);
        $this->assertArrayHasKey('encoding', $result);
        $this->assertArrayHasKey('length', $result);
        $this->assertArrayHasKey('per_segment', $result);
        $this->assertArrayHasKey('remaining', $result);
    }
}
