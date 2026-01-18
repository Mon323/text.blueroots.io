<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    use HasFactory;
    protected $casts = [
        'start_date' => 'datetime:Y-m-d',
        'end_date' => 'datetime:Y-m-d',
        'test_expires_at' => 'datetime',
        'is_test_data' => 'boolean',
    ];
    protected $fillable=['title', 'start_date', 'end_date', 'start_time','is_dynamic','is_dlt', 'end_time', 'status', 'import_fail_message', 'response_count', 'response_rate', 'last_response_at', 'is_test_data', 'test_expires_at', 'customer_id', 'message_body', 'from_number', 'to_number', 'message_send_rate'];

    public function sms_queue(){
        return $this->hasMany(SmsQueue::class);
    }
    public function messages(){
        return $this->hasMany(Message::class);
    }
    public function total_processed(){
        return $this->sms_queue()->where('schedule_completed','yes');
    }

    public function campaign_staffs(){

        return $this->hasMany(CampaignStaff::class, 'campaign_id', 'id');
    }
    public function template()
    {
        return $this->belongsTo(DLTTemplate::class, 'template_id', 'id')->withDefault();
    }

    /**
     * Get conversation threads (responses) for this campaign
     */
    public function conversationThreads()
    {
        return $this->hasMany(ConversationThread::class);
    }

    /**
     * Get only inbound responses for this campaign
     */
    public function responses()
    {
        return $this->hasMany(ConversationThread::class)->where('direction', 'inbound');
    }

    /**
     * Get inbound messages linked to this campaign
     */
    public function inboundMessages()
    {
        return $this->hasMany(InboundMessage::class);
    }

    /**
     * Scope campaigns with responses
     */
    public function scopeWithResponses($query)
    {
        return $query->where('response_count', '>', 0);
    }

    /**
     * Scope campaigns by customer
     */
    public function scopeByCampaign($query, $campaignId)
    {
        return $query->where('id', $campaignId);
    }

    /**
     * Get campaign context for responses
     */
    public function getCampaignContext()
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status,
            'response_count' => $this->response_count ?? 0,
            'response_rate' => $this->response_rate ?? 0,
            'last_response_at' => $this->last_response_at,
        ];
    }

    /**
     * Get response statistics for this campaign
     */
    public function getResponseStats()
    {
        return [
            'total_sent' => $this->sms_queue()->whereIn('status', ['delivered', 'sent'])->count(),
            'unique_responses' => $this->conversationThreads()
                ->where('direction', 'inbound')
                ->distinct('phone_number')
                ->count('phone_number'),
            'total_responses' => $this->conversationThreads()
                ->where('direction', 'inbound')
                ->count(),
            'response_rate' => $this->response_rate ?? 0,
            'last_response_at' => $this->last_response_at,
        ];
    }
}
