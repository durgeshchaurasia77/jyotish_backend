<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
 
class Log extends Model
{
    use HasFactory;
 
    protected $fillable = [
        'request_url' ,
        'user_ip_address' ,
        'auth_id',
        'user_agent',
        'controller_name',
        'method_name',
        'request_method',
        'payload',
    ];
}
 
 