<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;
    protected $fillable =[
        'name',
        'study_id',
        'index',
        'createdby',
        'ownercompany',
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

    public function Company(){
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function Experimental(){
        return $this->belongsTo(ExperimentalCondition::class,'group_id');
    }
    
    public function Subject() {
        return $this->hasMany(Subject::class,'id');
    }

}
