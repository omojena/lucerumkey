<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimePoint extends Model
{
    use HasFactory;
    protected $fillable =[
        'name', 'study_id', 'index', 'createdby', 'ownercompany', 'lastupdatedby', 'created_at', 'updated_at' , 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->belongsTo(Company::class,'ownercompany'); 
    }

    public function Experimental(){
        return $this->hasMany(ExperimentalCondition::class,'timepoint_id');
    }
}
