<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Astrologer;
use App\Models\Customer;
use App\Models\Communication;
use \App\Models\AstrologerOnlineTime;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable ,SoftDeletes, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = [
    //     'name',
    //     'email',
    //     'password',
    // ];
    protected $guarded = [];
    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    
    public function astrologer(){
        return $this->hasOne(Astrologer::class,'user_id','id');
    }

    public function customer(){
        return $this->hasOne(Customer::class,'user_id','id');
    }
    public function getAvatarAttribute($value)
{
    if ($this->attributes['avatar'] != null && file_exists(public_path('/uploads/astrologer/' . $this->attributes['avatar']))) {
        return url('uploads/astrologer/' . $this->attributes['avatar']);
    }

    if (isset($this->attributes['user_type']) && $this->attributes['user_type'] == 1) {
        if ($this->attributes['avatar'] != null && file_exists(public_path('/uploads/astrologer/' . $this->attributes['avatar']))) {
            return url('uploads/astrologer/' . $this->attributes['avatar']);
        } else {
            return url('uploads/astrologer/avatar.png');
        }
    } else {
        if ($this->attributes['avatar'] != null && file_exists(public_path('/uploads/customer/' . $this->attributes['avatar']))) {
            return url('uploads/customer/' . $this->attributes['avatar']);
        } else {
            return url('uploads/customer/avatar.png');
        }
    }
}


    // public function getAvatarAttribute($value)
    // {
    //     if ($this->attributes['avatar'] != null && file_exists(public_path('/uploads/astrologer/' . $this->attributes['avatar']))) {
    //         return url('uploads/astrologer/' . $this->attributes['avatar']);
    //     }
    //     if($this->attributes['user_type'] == 1){

    //         if ($this->attributes['avatar'] != null && file_exists(public_path('/uploads/astrologer/' . $this->attributes['avatar']))) {
    //             return url('uploads/astrologer/' . $this->attributes['avatar']);
    //         }else {
    //             return url('uploads/astrologer/avatar.png');
    //         }
    //     }else{
    //         if ($this->attributes['avatar'] != null && file_exists(public_path('/uploads/customer/' . $this->attributes['avatar']))) {
    //             return url('uploads/customer/' . $this->attributes['avatar']);
    //         } else {
    //             return  url('uploads/astrologer/avatar.png');
    //                 }
    //     }
        // return $this->attributes['user_type'];

    // }


    public function communications()
{
    return $this->hasMany(Communication::class, 'astrologer_id');
}

public function latestCommunication()
{
    return $this->hasOne(Communication::class, 'astrologer_id')->latestOfMany();
}

public function onlineTimes()
{
    return $this->hasMany(AstrologerOnlineTime::class,'astrologer_id','id')->orderBy('started_at', 'desc');  ;
}

}
