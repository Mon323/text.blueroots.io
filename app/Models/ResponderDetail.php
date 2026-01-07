<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResponderDetail extends Model
{
    use HasFactory;

    public function responders(){
        return $this->hasMany(ResponderDetail::class, 'parent_id', 'id', );
    }

    public function keyword_texts(){
        return $this->hasMany(KeywordText::class, 'responder_detail_id', 'id', );
    }

    public function responder(){
        return $this->belongsTo(ResponderDetail::class,  'parent_id', 'id')->withDefault();
    }

}
