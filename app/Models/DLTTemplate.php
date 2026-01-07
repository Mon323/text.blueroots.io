<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DLTTemplate extends Model
{
    use HasFactory;
    protected $fillable = [
        'name',
        'dlt_template_id',
        'header_id',
        'entity_id',
        'category',
        'message',
        'customer_id',
        'label_id',
    ];
    
    public function customer(){
        return $this->belongsTo(Customer::class, 'customer_id', 'id')->withDefault();
    }
    public function sender(){
        return $this->belongsTo(SenderId::class, 'header_id', 'sender_id')->withDefault();
    }
}
