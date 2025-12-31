<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\AstrologerGallery;
use App\Models\Customer;
use App\Models\Skill;
use App\Models\Interaction;
class Astrologer extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function gallery()
    {
        return $this->hasMany(AstrologerGallery::class,'astrologer_id','id') ;
    }
    public function skill(){
        return $this->hasMany(Skill::class,'primary_skill_id','id');
    }

   
}
