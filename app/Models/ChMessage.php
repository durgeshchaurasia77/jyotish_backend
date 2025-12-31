<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Chatify\Traits\UUID;

class ChMessage extends Model
{
    use UUID;
    // protected $guarded = [];
    // public function refMsg(){
    //     return $this->hasOne(Ref::class,'id','reference_id');
        
    // }
   
    public function refMsg()
    {
        return $this->hasOne(self::class, 'id', 'reference_id');
    }

    public function getAttachmentUrlAttribute()
    {
        if ($this->attachment) {
            $data = json_decode($this->attachment, true);
            $attachment = $data['new_name'] ?? '';

            if ($attachment && file_exists(public_path('storage/attachments/' . $attachment))) {
                return url('storage/attachments/' . $attachment);
            }
        }

        return null;
    }

    public function getRefMsgAttachmentUrlAttribute()
    {
        if ($this->refMsg && $this->refMsg->attachment) {
            $data = json_decode($this->refMsg->attachment, true);
            $attachment = $data['new_name'] ?? '';

            if ($attachment && file_exists(public_path('storage/attachments/' . $attachment))) {
                return url('storage/attachments/' . $attachment);
            }
        }

        return null;
    }
}