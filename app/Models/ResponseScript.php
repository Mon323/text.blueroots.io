<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResponseScript extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'response_group_id',
        'title',
        'content',
        'shortcut',
        'variables_support',
        'usage_count',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'variables_support' => 'boolean',
        'usage_count' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Get the customer that owns the response script.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the group this response belongs to.
     */
    public function group()
    {
        return $this->belongsTo(ResponseGroup::class, 'response_group_id');
    }

    /**
     * Increment usage count.
     */
    public function incrementUsage()
    {
        $this->increment('usage_count');
    }

    /**
     * Replace variables in content with actual values.
     *
     * @param array $variables ['first_name' => 'John', 'last_name' => 'Doe']
     * @return string
     */
    public function replaceVariables(array $variables = [])
    {
        $content = $this->content;

        foreach ($variables as $key => $value) {
            $content = str_replace('{{'.$key.'}}', $value, $content);
        }

        return $content;
    }

    /**
     * Get available variables in content.
     *
     * @return array
     */
    public function getVariables()
    {
        preg_match_all('/{{(.*?)}}/', $this->content, $matches);
        return $matches[1] ?? [];
    }

    /**
     * Scope to get only active scripts.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope to order by sort_order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    /**
     * Scope to get popular responses.
     */
    public function scopePopular($query, $limit = 10)
    {
        return $query->orderBy('usage_count', 'desc')->limit($limit);
    }

    /**
     * Scope to search responses.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('content', 'like', "%{$search}%")
              ->orWhere('shortcut', 'like', "%{$search}%");
        });
    }
}
