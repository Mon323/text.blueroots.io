<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppNumber extends Model
{
    use HasFactory;
    protected $fillable = [
        'number', 'purchase_price', 'sell_price', 'dynamic_gateway_id','status',
    ];
    public function admin(){
        return $this->belongsTo(User::class,'admin_id')->withDefault();
    }

    public function customer_whats_app_numbers(){
        return $this->hasMany(CustomerWhatsAppNumber::class, 'number_id', 'id');
    }
    public function requests(){
        return $this->hasOne(WhatsAppNumberRequest::class,'number_id','id');
    }

    public function gateway(){
        return $this->belongsTo(DynamicGateway::class,'dynamic_gateway_id','id')->withDefault();
    }
}
