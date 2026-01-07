<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssignStaffContact extends Model
{
    use HasFactory;

    public function staff(){
        return $this->belongsTo(Customer::class, 'staff_id', 'id')->withDefault();
    }
    public function contact(){
        return $this->belongsTo(Contact::class, 'contact_id', 'id')->withDefault();
    }
}
