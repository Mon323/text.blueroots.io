<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id', 'customer_phone', 'word', 'confirm_message','customer_number_id','type','group_id'
    ];

    public function customers(){
        return $this->belongsTo(Customer::class);
    }
    public function contacts(){
        return $this->hasMany(KeywordContact::class);
    }

    public function group(){
        return $this->belongsTo(Group::class, 'group_id', 'id')->withDefault();
    }
}
