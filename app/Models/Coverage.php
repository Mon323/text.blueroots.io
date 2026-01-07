<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coverage extends Model
{
    use HasFactory;

    protected $fillable=['country','plain_sms','receive_sms','send_mms','receive_mms','send_voice_sms','receive_voice_sms',
        'send_whatsapp_sms','receive_whatsapp_sms','added_by','admin_id','country_code'];
}
