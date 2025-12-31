<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Astrologer;
class AstrologerGallery extends Model
{
    use HasFactory;

    protected $table = 'astrologer_gallery';

    public function getImageAttribute($value)
    {
        if ($this->attributes['image'] != null && file_exists(public_path('/uploads/astrologer_gallery/' . $this->attributes['image']))) {
            return url('uploads/astrologer_gallery/' . $this->attributes['image']);
        }
        else{
            return $this->attributes['image'];
        }
    }
    public function astrologer()
    {
        return $this->belongsTo(Astrologer::class);
    }
}
