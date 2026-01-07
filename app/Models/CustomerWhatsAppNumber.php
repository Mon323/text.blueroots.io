<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerWhatsAppNumber extends Model
{
    use HasFactory;
    protected $fillable=['number_id','number', 'forward_to_dail_code','forward_to','cost','expire_date'];
    protected $dates=['created_at','updated_at','expire_date'];
}
