<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Models\Astrologer;
use App\Models\ChMessage;
use App\Models\Review;
use App\Models\AstrologerGallery;
class Communication extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function user(){
        return $this->hasOne(User::class,'id','astrologer_id');
    }

    public function latestMessage()
    {
        return $this->hasOne(ChMessage::class, 'chat_info_id', 'info_id')->latestOfMany();
    }

    public function users()
{
    return $this->belongsTo(User::class, 'astrologer_id');
}


public function customer()
{
    return $this->belongsTo(User::class, 'user_id');
}
public function astrologer()
{
    return $this->belongsTo(User::class, 'astrologer_id');
}

public function review()
{
    return $this->hasOne(Review::class, 'info_id', 'info_id');
}

public function latestMessages()
{
     return $this->hasOne(ChMessage::class, 'chat_info_id', 'info_id')->latest('created_at');
}


}
