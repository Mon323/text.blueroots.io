<?php

namespace Tests\Unit;

use App\Services\LinkShortenerService;
use Tests\TestCase;

/**
 * Test Link Shortener Service
 *
 * Tests for Phase 3: Campaign Management Features
 * TDD Red Phase - Tests written first
 *
 * @package Tests\Unit
 */
class LinkShortenerServiceTest extends TestCase
{
    protected LinkShortenerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LinkShortenerService();
    }

    /**
     * Test URL detection in messages
     *
     * @test
     */
    public function it_detects_urls_in_message()
    {
        $message = "Check out https://example.com for more info!";

        $urls = $this->service->extractUrls($message);

        $this->assertCount(1, $urls);
        $this->assertEquals('https://example.com', $urls[0]);
    }

    /**
     * Test multiple URL detection
     *
     * @test
     */
    public function it_detects_multiple_urls()
    {
        $message = "Visit https://example.com and http://test.com for details";

        $urls = $this->service->extractUrls($message);

        $this->assertCount(2, $urls);
        $this->assertContains('https://example.com', $urls);
        $this->assertContains('http://test.com', $urls);
    }

    /**
     * Test URL replacement with short links
     *
     * @test
     */
    public function it_replaces_urls_with_short_links()
    {
        $message = "Check https://example.com/very/long/path for info";

        $result = $this->service->replaceLinks($message);

        $this->assertNotEquals($message, $result);
        $this->assertStringNotContainsString('https://example.com/very/long/path', $result);
        $this->assertStringContainsString('http', $result);
    }

    /**
     * Test short link generation
     *
     * @test
     */
    public function it_generates_short_links()
    {
        $longUrl = 'https://example.com/very/long/path/to/page';

        $shortUrl = $this->service->generateShortLink($longUrl);

        $this->assertNotNull($shortUrl);
        $this->assertLessThan(strlen($longUrl), strlen($shortUrl));
        $this->assertStringStartsWith('http', $shortUrl);
    }

    /**
     * Test short link uniqueness
     *
     * @test
     */
    public function short_links_are_unique()
    {
        $url1 = 'https://example.com/page1';
        $url2 = 'https://example.com/page2';

        $short1 = $this->service->generateShortLink($url1);
        $short2 = $this->service->generateShortLink($url2);

        $this->assertNotEquals($short1, $short2);
    }

    /**
     * Test same URL returns same short link
     *
     * @test
     */
    public function same_url_returns_same_short_link()
    {
        $url = 'https://example.com/page';

        $short1 = $this->service->generateShortLink($url);
        $short2 = $this->service->generateShortLink($url);

        $this->assertEquals($short1, $short2);
    }

    /**
     * Test message without URLs remains unchanged
     *
     * @test
     */
    public function message_without_urls_remains_unchanged()
    {
        $message = "This is a simple message without any links";

        $result = $this->service->replaceLinks($message);

        $this->assertEquals($message, $result);
    }

    /**
     * Test URL extraction handles various formats
     *
     * @test
     */
    public function it_handles_various_url_formats()
    {
        $message = "Visit http://example.com, https://test.org, and www.site.net today!";

        $urls = $this->service->extractUrls($message);

        $this->assertGreaterThanOrEqual(2, count($urls));
    }

    /**
     * Test link replacement preserves message structure
     *
     * @test
     */
    public function link_replacement_preserves_message_structure()
    {
        $message = "Start text https://example.com middle text http://test.com end text";

        $result = $this->service->replaceLinks($message);

        $this->assertStringContainsString('Start text', $result);
        $this->assertStringContainsString('middle text', $result);
        $this->assertStringContainsString('end text', $result);
    }

    /**
     * Test short link tracking
     *
     * @test
     */
    public function it_stores_link_tracking_information()
    {
        $url = 'https://example.com/campaign';
        $campaignId = 123;

        $shortUrl = $this->service->generateShortLink($url, $campaignId);

        $this->assertNotNull($shortUrl);
        // Verify tracking data is stored
        $tracking = $this->service->getTrackingData($shortUrl);
        $this->assertNotNull($tracking);
        $this->assertEquals($url, $tracking['url']);
        $this->assertEquals($campaignId, $tracking['campaign_id']);
    }
}
