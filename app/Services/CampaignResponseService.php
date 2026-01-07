<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\ConversationThread;
use App\Models\InboundMessage;
use App\Models\SmsQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class CampaignResponseService
{
    /**
     * Calculate response rate for a campaign
     */
    public function getResponseRate(int $campaignId): array
    {
        try {
            $campaign = Campaign::findOrFail($campaignId);
            
            // Get total messages sent for this campaign
            $totalSent = SmsQueue::where('campaign_id', $campaignId)
                ->whereIn('status', ['delivered', 'sent'])
                ->count();
            
            // Get unique responses (by phone number to avoid duplicate responses)
            $uniqueResponses = ConversationThread::where('campaign_id', $campaignId)
                ->where('direction', 'inbound')
                ->distinct('phone_number')
                ->count('phone_number');
            
            // Calculate response rate
            $responseRate = $totalSent > 0 ? ($uniqueResponses / $totalSent) * 100 : 0;
            
            // Update campaign statistics
            $campaign->update([
                'response_count' => $uniqueResponses,
                'response_rate' => round($responseRate, 2),
                'last_response_at' => ConversationThread::where('campaign_id', $campaignId)
                    ->where('direction', 'inbound')
                    ->latest('created_at')
                    ->value('created_at')
            ]);
            
            return [
                'campaign_id' => $campaignId,
                'campaign_title' => $campaign->title,
                'total_sent' => $totalSent,
                'unique_responses' => $uniqueResponses,
                'response_rate' => round($responseRate, 2),
                'last_response_at' => $campaign->last_response_at,
                'total_responses' => ConversationThread::where('campaign_id', $campaignId)
                    ->where('direction', 'inbound')
                    ->count(),
            ];
            
        } catch (Exception $e) {
            Log::error('CampaignResponseService::getResponseRate failed', [
                'error' => $e->getMessage(),
                'campaign_id' => $campaignId,
            ]);
            throw $e;
        }
    }

    /**
     * Get response timeline for a campaign
     */
    public function getResponseTimeline(int $campaignId, int $days = 30): array
    {
        try {
            $startDate = now()->subDays($days);
            $endDate = now();
            
            $responses = ConversationThread::where('campaign_id', $campaignId)
                ->where('direction', 'inbound')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->groupBy('date')
                ->orderBy('date')
                ->get();
            
            // Fill in missing dates with zero counts
            $timeline = [];
            $current = clone $startDate;
            
            while ($current <= $endDate) {
                $dateStr = $current->toDateString();
                $response = $responses->where('date', $dateStr)->first();
                
                $timeline[] = [
                    'date' => $dateStr,
                    'count' => $response ? $response->count : 0,
                    'formatted_date' => $current->format('M d')
                ];
                
                $current->addDay();
            }
            
            return [
                'campaign_id' => $campaignId,
                'period' => [
                    'start' => $startDate->toDateString(),
                    'end' => $endDate->toDateString(),
                    'days' => $days
                ],
                'timeline' => $timeline,
                'total_responses' => array_sum(array_column($timeline, 'count')),
                'peak_day' => collect($timeline)->sortByDesc('count')->first(),
            ];
            
        } catch (Exception $e) {
            Log::error('CampaignResponseService::getResponseTimeline failed', [
                'error' => $e->getMessage(),
                'campaign_id' => $campaignId,
            ]);
            throw $e;
        }
    }

    /**
     * Extract and analyze keywords from campaign responses
     */
    public function getKeywordAnalysis(int $campaignId, int $limit = 20): array
    {
        try {
            $responses = ConversationThread::where('campaign_id', $campaignId)
                ->where('direction', 'inbound')
                ->whereNotNull('message_text')
                ->pluck('message_text');
            
            if ($responses->isEmpty()) {
                return [
                    'campaign_id' => $campaignId,
                    'total_responses' => 0,
                    'keywords' => [],
                    'sentiment' => 'neutral',
                    'common_phrases' => [],
                ];
            }
            
            // Combine all response texts
            $allText = $responses->implode(' ');
            
            // Extract keywords (simple word frequency analysis)
            $words = str_word_count(strtolower($allText), 1);
            
            // Filter out common stop words
            $stopWords = ['the', 'a', 'an', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by', 'is', 'are', 'was', 'were', 'been', 'be', 'have', 'has', 'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should', 'may', 'might', 'must', 'can', 'i', 'you', 'he', 'she', 'it', 'we', 'they', 'me', 'him', 'her', 'us', 'them', 'my', 'your', 'his', 'her', 'its', 'our', 'their'];
            
            $filteredWords = array_filter($words, function($word) use ($stopWords) {
                return strlen($word) > 2 && !in_array($word, $stopWords) && !is_numeric($word);
            });
            
            $wordFrequency = array_count_values($filteredWords);
            arsort($wordFrequency);
            
            $topKeywords = array_slice($wordFrequency, 0, $limit, true);
            
            // Simple sentiment analysis based on positive/negative keywords
            $positiveWords = ['yes', 'good', 'great', 'excellent', 'awesome', 'love', 'like', 'thanks', 'thank', 'interested', 'perfect', 'amazing'];
            $negativeWords = ['no', 'bad', 'terrible', 'hate', 'dislike', 'stop', 'unsubscribe', 'remove', 'spam', 'annoying', 'not interested'];
            
            $positiveCount = 0;
            $negativeCount = 0;
            
            foreach ($words as $word) {
                if (in_array($word, $positiveWords)) $positiveCount++;
                if (in_array($word, $negativeWords)) $negativeCount++;
            }
            
            $sentiment = 'neutral';
            if ($positiveCount > $negativeCount) {
                $sentiment = 'positive';
            } elseif ($negativeCount > $positiveCount) {
                $sentiment = 'negative';
            }
            
            // Find common phrases (2-word combinations)
            $phrases = [];
            for ($i = 0; $i < count($words) - 1; $i++) {
                $phrase = $words[$i] . ' ' . $words[$i + 1];
                if (!in_array($words[$i], $stopWords) && !in_array($words[$i + 1], $stopWords)) {
                    $phrases[] = $phrase;
                }
            }
            
            $phraseFrequency = array_count_values($phrases);
            arsort($phraseFrequency);
            $topPhrases = array_slice($phraseFrequency, 0, 10, true);
            
            return [
                'campaign_id' => $campaignId,
                'total_responses' => $responses->count(),
                'keywords' => array_map(function($word, $count) {
                    return ['word' => $word, 'count' => $count];
                }, array_keys($topKeywords), $topKeywords),
                'sentiment' => $sentiment,
                'sentiment_breakdown' => [
                    'positive' => $positiveCount,
                    'negative' => $negativeCount,
                    'neutral' => $responses->count() - $positiveCount - $negativeCount
                ],
                'common_phrases' => array_map(function($phrase, $count) {
                    return ['phrase' => $phrase, 'count' => $count];
                }, array_keys($topPhrases), $topPhrases),
            ];
            
        } catch (Exception $e) {
            Log::error('CampaignResponseService::getKeywordAnalysis failed', [
                'error' => $e->getMessage(),
                'campaign_id' => $campaignId,
            ]);
            throw $e;
        }
    }

    /**
     * Generate comprehensive response report for a campaign
     */
    public function generateResponseReport(int $campaignId): array
    {
        try {
            $campaign = Campaign::findOrFail($campaignId);
            
            // Get basic response metrics
            $responseRate = $this->getResponseRate($campaignId);
            
            // Get response timeline (last 30 days)
            $timeline = $this->getResponseTimeline($campaignId, 30);
            
            // Get keyword analysis
            $keywords = $this->getKeywordAnalysis($campaignId);
            
            // Get top responding numbers
            $topResponders = ConversationThread::where('campaign_id', $campaignId)
                ->where('direction', 'inbound')
                ->select('phone_number', DB::raw('COUNT(*) as response_count'))
                ->groupBy('phone_number')
                ->orderByDesc('response_count')
                ->limit(10)
                ->get();
            
            // Get response distribution by hour
            $hourlyDistribution = ConversationThread::where('campaign_id', $campaignId)
                ->where('direction', 'inbound')
                ->selectRaw('HOUR(created_at) as hour, COUNT(*) as count')
                ->groupBy('hour')
                ->orderBy('hour')
                ->get()
                ->mapWithKeys(function($item) {
                    return [$item->hour => $item->count];
                });
            
            // Fill in missing hours
            $hours = [];
            for ($i = 0; $i < 24; $i++) {
                $hours[$i] = $hourlyDistribution->get($i, 0);
            }
            
            // Get recent responses
            $recentResponses = ConversationThread::where('campaign_id', $campaignId)
                ->where('direction', 'inbound')
                ->with(['customer'])
                ->orderByDesc('created_at')
                ->limit(10)
                ->get()
                ->map(function($response) {
                    return [
                        'id' => $response->id,
                        'phone_number' => $response->phone_number,
                        'message' => substr($response->message_text, 0, 100) . (strlen($response->message_text) > 100 ? '...' : ''),
                        'received_at' => $response->created_at->diffForHumans(),
                        'is_read' => $response->is_read,
                    ];
                });
            
            return [
                'campaign' => [
                    'id' => $campaign->id,
                    'title' => $campaign->title,
                    'status' => $campaign->status,
                    'created_at' => $campaign->created_at,
                ],
                'metrics' => $responseRate,
                'timeline' => $timeline,
                'keywords' => $keywords,
                'top_responders' => $topResponders,
                'hourly_distribution' => $hours,
                'recent_responses' => $recentResponses,
                'generated_at' => now(),
            ];
            
        } catch (Exception $e) {
            Log::error('CampaignResponseService::generateResponseReport failed', [
                'error' => $e->getMessage(),
                'campaign_id' => $campaignId,
            ]);
            throw $e;
        }
    }

    /**
     * Link an inbound message to its original campaign
     */
    public function linkResponseToCampaign(int $inboundMessageId, ?string $originalMessageId = null): bool
    {
        try {
            $inboundMessage = InboundMessage::findOrFail($inboundMessageId);
            
            // Try to find the original outbound message
            $campaignId = null;
            
            if ($originalMessageId) {
                // Direct message ID link
                $originalMessage = SmsQueue::where('message_id', $originalMessageId)
                    ->whereNotNull('campaign_id')
                    ->first();
                
                if ($originalMessage) {
                    $campaignId = $originalMessage->campaign_id;
                }
            } else {
                // Fallback: Find most recent campaign message to this number
                $recentCampaignMessage = SmsQueue::where('to', $inboundMessage->from_number)
                    ->whereNotNull('campaign_id')
                    ->where('created_at', '>=', now()->subDays(7)) // Within last 7 days
                    ->orderByDesc('created_at')
                    ->first();
                
                if ($recentCampaignMessage) {
                    $campaignId = $recentCampaignMessage->campaign_id;
                }
            }
            
            if ($campaignId) {
                // Update inbound message with campaign link
                $inboundMessage->update([
                    'campaign_id' => $campaignId,
                    'original_message_id' => $originalMessageId,
                ]);
                
                // Create conversation thread entry
                ConversationThread::create([
                    'customer_id' => $inboundMessage->customer_id,
                    'campaign_id' => $campaignId,
                    'phone_number' => $inboundMessage->from_number,
                    'direction' => 'inbound',
                    'message_text' => $inboundMessage->message_text,
                    'media_files' => $inboundMessage->media_files,
                    'message_id' => $inboundMessage->id,
                    'message_type' => 'inbound',
                    'message_reference' => $originalMessageId,
                    'is_read' => false,
                    'thread_timestamp' => $inboundMessage->received_at,
                ]);
                
                // Update campaign response statistics
                $this->getResponseRate($campaignId);
                
                Log::info('Response linked to campaign successfully', [
                    'inbound_message_id' => $inboundMessageId,
                    'campaign_id' => $campaignId,
                    'phone_number' => $inboundMessage->from_number,
                ]);
                
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            Log::error('CampaignResponseService::linkResponseToCampaign failed', [
                'error' => $e->getMessage(),
                'inbound_message_id' => $inboundMessageId,
                'original_message_id' => $originalMessageId,
            ]);
            return false;
        }
    }

    /**
     * Get campaigns with highest response rates
     */
    public function getTopPerformingCampaigns(int $customerId, int $limit = 10): array
    {
        try {
            $campaigns = Campaign::where('customer_id', $customerId)
                ->where('response_rate', '>', 0)
                ->orderByDesc('response_rate')
                ->limit($limit)
                ->get()
                ->map(function($campaign) {
                    return [
                        'id' => $campaign->id,
                        'title' => $campaign->title,
                        'response_rate' => $campaign->response_rate,
                        'response_count' => $campaign->response_count,
                        'status' => $campaign->status,
                        'last_response_at' => $campaign->last_response_at,
                        'created_at' => $campaign->created_at,
                    ];
                });
            
            return [
                'campaigns' => $campaigns,
                'total_campaigns' => Campaign::where('customer_id', $customerId)->count(),
                'avg_response_rate' => Campaign::where('customer_id', $customerId)
                    ->where('response_rate', '>', 0)
                    ->avg('response_rate'),
            ];
            
        } catch (Exception $e) {
            Log::error('CampaignResponseService::getTopPerformingCampaigns failed', [
                'error' => $e->getMessage(),
                'customer_id' => $customerId,
            ]);
            throw $e;
        }
    }
}