<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Link Shortener Service
 *
 * Shortens URLs in SMS messages to save character count
 * and provides click tracking for campaign analytics
 *
 * @version 2.3.0
 * @package App\Services
 */
class LinkShortenerService
{
    /**
     * Base URL for short links
     */
    protected string $baseUrl;

    /**
     * Cache for generated short links
     */
    protected array $linkCache = [];

    public function __construct()
    {
        $this->baseUrl = config('app.url') . '/l/';
    }

    /**
     * Extract all URLs from message
     *
     * @param string $message
     * @return array
     */
    public function extractUrls(string $message): array
    {
        $pattern = '/(https?:\/\/[^\s]+)/i';
        preg_match_all($pattern, $message, $matches);

        return $matches[1] ?? [];
    }

    /**
     * Replace all URLs in message with short links
     *
     * @param string $message
     * @param int|null $campaignId Optional campaign ID for tracking
     * @return string
     */
    public function replaceLinks(string $message, ?int $campaignId = null): string
    {
        $urls = $this->extractUrls($message);

        if (empty($urls)) {
            return $message;
        }

        $replacedMessage = $message;

        foreach ($urls as $url) {
            $shortLink = $this->generateShortLink($url, $campaignId);
            $replacedMessage = str_replace($url, $shortLink, $replacedMessage);
        }

        return $replacedMessage;
    }

    /**
     * Generate short link for URL
     *
     * @param string $url
     * @param int|null $campaignId
     * @return string
     */
    public function generateShortLink(string $url, ?int $campaignId = null): string
    {
        // Check cache first
        $cacheKey = md5($url . ($campaignId ?? ''));
        if (isset($this->linkCache[$cacheKey])) {
            return $this->linkCache[$cacheKey];
        }

        // Check if short link already exists
        $existing = DB::table('short_links')
            ->where('url', $url)
            ->where('campaign_id', $campaignId)
            ->first();

        if ($existing) {
            $shortUrl = $this->baseUrl . $existing->short_code;
            $this->linkCache[$cacheKey] = $shortUrl;
            return $shortUrl;
        }

        // Generate new short code
        $code = $this->generateUniqueCode();

        // Store in database
        DB::table('short_links')->insert([
            'short_code' => $code,
            'url' => $url,
            'campaign_id' => $campaignId,
            'customer_id' => 0, // Default customer (system-generated links)
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $shortUrl = $this->baseUrl . $code;
        $this->linkCache[$cacheKey] = $shortUrl;

        return $shortUrl;
    }

    /**
     * Generate unique short code
     *
     * @return string
     */
    protected function generateUniqueCode(): string
    {
        do {
            // Generate 6-character alphanumeric code
            $code = Str::random(6);
            $exists = DB::table('short_links')->where('short_code', $code)->exists();
        } while ($exists);

        return $code;
    }

    /**
     * Get tracking data for short link
     *
     * @param string $shortUrl
     * @return array|null
     */
    public function getTrackingData(string $shortUrl): ?array
    {
        // Extract code from short URL
        $code = str_replace($this->baseUrl, '', $shortUrl);

        $data = DB::table('short_links')
            ->where('short_code', $code)
            ->first();

        if (!$data) {
            return null;
        }

        return [
            'url' => $data->url,
            'campaign_id' => $data->campaign_id,
            'created_at' => $data->created_at,
        ];
    }

    /**
     * Track click on short link
     *
     * @param string $code
     * @return string|null Original URL if found
     */
    public function trackClick(string $code): ?string
    {
        $link = DB::table('short_links')->where('short_code', $code)->first();

        if (!$link) {
            return null;
        }

        // Log the click for analytics (if short_link_over_views table exists)
        try {
            DB::table('short_link_over_views')->insert([
                'short_link_id' => $link->id ?? null,
                'clicked_at' => now(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Table may not exist, silently continue
        }

        return $link->url;
    }

    /**
     * Calculate character savings from link shortening
     *
     * @param string $original
     * @param string $replaced
     * @return int
     */
    public function calculateSavings(string $original, string $replaced): int
    {
        return strlen($original) - strlen($replaced);
    }
}
