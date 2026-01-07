<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Contact;

class ShortLinkOverView extends Model
{
    use HasFactory;

    public function contact()
    {
        return $this->belongsTo(Contact::class, 'contact_id', 'id')->withDefault();
    }
    public function short_link()
    {
        return $this->belongsTo(ShortLink::class, 'short_link_id', 'id')->withDefault();
    }
}
