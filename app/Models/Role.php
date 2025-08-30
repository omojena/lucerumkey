<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

     protected $fillable =[
            'name','created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted','guard_name',
    ]; 

    /**Relations */ 
    public function Subject() {
        return $this->hasMany(Subject::class,'species_id');
    }
}
