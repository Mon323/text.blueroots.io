<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FromGroup extends Model
{
    use HasFactory;
    protected $fillable=['name','status','type'];

    public function from_group_numbers(){
        return $this->hasMany(FromGroupNumber::class, 'group_id', 'id');
    }

    public function customer(){
        return $this->belongsTo(Customer::class, 'customer_id', 'id')->withDefault();
    }
}
