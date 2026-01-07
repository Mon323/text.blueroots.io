<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Responder extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id', 'name', 'status', 'keywords', 'auto_reply', 'contact_list_id', 'mms_files', 'message_type'
    ];

    protected $casts = [
        'mms_files' => 'array'
    ];

    public function details()
    {
        return $this->hasMany(ResponderDetail::class, 'responder_id', 'id');
    }
    
    public function parent_details()
    {
        return $this->details()->whereNull('parent_id');
    }

    public function contactList()
    {
        return $this->belongsTo(Group::class, 'contact_list_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
