<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SenderIdDetail extends Model
{
    use HasFactory;
    protected $fillable=['sender_id', 'name', 'designation', 'company_name', 'email', 'phone', 'aggregator', 'picture','company_description','company_address'];

    public function senderId(){
        return $this->belongsTo(SenderId::class, 'sender_id', 'id')->withDefault();
    }
}
