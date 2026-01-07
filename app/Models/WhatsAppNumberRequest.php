<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppNumberRequest extends Model
{
    use HasFactory;
    public function whatsapp_number(){
        return $this->belongsTo(WhatsAppNumber::class, 'number_id', 'id')->withDefault();
    }
    public function customer(){
        return $this->belongsTo(Customer::class, 'customer_id', 'id')->withDefault();
    }
}
