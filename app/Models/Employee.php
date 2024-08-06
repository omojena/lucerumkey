<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable=[
        'user_id',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    public function Users(){
        return $this->belongsTo(User::class,'user_id');
    }
}
