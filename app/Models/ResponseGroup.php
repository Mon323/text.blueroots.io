<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResponseGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'name',
        'description',
        'color',
        'icon',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    /**
     * Get the customer that owns the response group.
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the responses for this group.
     */
    public function responses()
    {
        return $this->hasMany(ResponseScript::class, 'response_group_id')
                    ->orderBy('sort_order');
    }

    /**
     * Get active responses for this group.
     */
    public function activeResponses()
    {
        return $this->hasMany(ResponseScript::class, 'response_group_id')
                    ->where('status', 'active')
                    ->orderBy('sort_order');
    }

    /**
     * Scope to get only active groups.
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
}
