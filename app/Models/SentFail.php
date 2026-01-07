<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SentFail extends Model
{
    use HasFactory;
    protected $fillable=['from_number','to_number','reason','created_at','updated_at','message_id'];
}
