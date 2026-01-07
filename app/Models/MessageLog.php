<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MessageLog extends Model
{
    use HasFactory;
    use SoftDeletes;
    protected $fillable=['body','is_read','message_id','queue_id','customer_id','from','type','message_obj','to','schedule_completed','campaign_id','message_files','status','response_code','response_id','from_type','staff_id','contact_id'];

    protected $dates=['updated_at', 'created_at','deleted_at'];
    public function user(){
        return $this->belongsTo(Customer::class,'customer_id')->withDefault();
    }

    public function assigned_contacts(){
        return $this->belongsTo(AssignStaffContact::class, 'contact_id', 'contact_id')->withDefault();
    }
}
