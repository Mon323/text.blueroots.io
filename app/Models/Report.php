<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    function customer(){
        return $this->belongsTo(Customer::class, 'customer_id','id')->withDefault();
    }
}
