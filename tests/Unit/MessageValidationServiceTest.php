<?php

namespace Tests\Unit;

use App\Services\MessageValidationService;
use Tests\TestCase;

class MessageValidationServiceTest extends TestCase
{
    private MessageValidationService $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new MessageValidationService();
    }

    /** @test */
    public function validates_short_sms_as_single_segment()
    {
        $result = $this->validator->validateMessage("Hello World");

        $this->assertTrue($result['valid']);
        $this->assertEquals('SMS', $result['type']);
        $this->assertEquals(1, $result['segments']);
        $this->assertEquals('GSM-7', $result['encoding']);
    }

    /** @test */
    public function calculates_multipart_sms_correctly()
    {
        $message = str_repeat("Hello ", 50); // ~300 chars
        $result = $this->validator->validateMessage($message);

        $this->assertTrue($result['valid']);
        $this->assertEquals('SMS', $result['type']);
        $this->assertEquals(2, $result['segments']);
    }

    /** @test */
    public function detects_unicode_encoding()
    {
        $result = $this->validator->validateMessage("Hello 😊 emoji test");

        $this->assertEquals('UCS-2', $result['encoding']);
    }

    /** @test */
    public function validates_mms_with_media()
    {
        $message = str_repeat("Test ", 300); // ~1500 chars
        $result = $this->validator->validateMessage($message, true);

        $this->assertTrue($result['valid']);
        $this->assertEquals('MMS', $result['type']);
    }

    /** @test */
    public function rejects_oversized_mms()
    {
        $message = str_repeat("Test ", 500); // ~2500 chars
        $result = $this->validator->validateMessage($message, true);

        $this->assertFalse($result['valid']);
        $this->assertNotNull($result['warning']);
    }

    /** @test */
    public function truncates_message_to_limit()
    {
        $message = str_repeat("Test ", 500);
        $truncated = $this->validator->truncateToLimit($message, true);

        $this->assertLessThanOrEqual(1600, mb_strlen($truncated));
    }

    /** @test */
    public function calculates_sms_segment_costs()
    {
        // 1 segment
        $result1 = $this->validator->validateMessage("Short message");
        $this->assertEquals(1, $result1['segments']);

        // 3 segments
        $longMessage = str_repeat("X", 400);
        $result2 = $this->validator->validateMessage($longMessage);
        $this->assertGreaterThanOrEqual(3, $result2['segments']);
    }
}
