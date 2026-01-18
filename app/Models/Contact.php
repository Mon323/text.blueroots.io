<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasFactory;
    protected $fillable=['number','unique_id','first_name','customer_id','last_name','email','company','email_notification','address','zip_code','city','state','note','label_id','contact_dial_code','unique_random_number','is_test_data','test_expires_at'];

   public function getFullNameAttribute(){
       $firstName = trim($this->first_name ?? '');
       $lastName = trim($this->last_name ?? '');
       $name = trim($firstName . ' ' . $lastName);

       // If we have actual names (not just whitespace), use them
       if (!empty($name)) {
           return $name;
       }

       // If both first_name and last_name are empty, use the phone number
       return $this->number;
   }
   public function label(){
       return $this->belongsTo(Label::class, 'label_id', 'id')->withDefault();
   }

   public function scopeWhere_number($query,$number){
       return $query->where('number', $number)->orWhere('number', str_replace('+', '', $number))->orWhere('number', "+".str_replace('+', '', $number));
   }

   public function getFullNumberAttribute(){
        // If number already starts with the dial code, don't add it again
        if (substr($this->number, 0, strlen($this->contact_dial_code)) === $this->contact_dial_code) {
            return trim($this->number);
        }
        return trim($this->contact_dial_code.$this->number);
    }
}
