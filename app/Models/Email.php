<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class Email extends Model
{
    use HasFactory, Notifiable; 

    protected $fillable = [ 
        'user_id',
        'email',
        'verificationcode',
        'verified',
        'codecreationdate',
        'expirydate',
        'creationdate',
        'created_at',
        'updated_at'
    ];

    protected $hidden = [
        'is_deleted',        
    ];
    
    public function getHashedVerificationcodeAttribute()
    {
        return hash('sha256', $this->attributes['verificationcode']);
    }
    /*Relations */
    public function User(){
        return $this->belongsTo(User::class,'user_id');
    }
}
