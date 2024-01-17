<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EffectonSleep extends Model
{
    use HasFactory;

    protected $fillable = [ 
        'name',
        'createdby',
        'lastupdatedby',
        'created_at',
        'updated_at'

    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }
    public function Compounds(){
        return $this->hasMany(Compound::class,'effectonsleep_id');
    }

    
}
