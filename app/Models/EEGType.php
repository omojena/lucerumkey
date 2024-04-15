<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EEGType extends Model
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

    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

}
