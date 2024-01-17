<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EEG extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'subject_id',
        'study_id',
        'experimentalconditionid',
        'filepath','analysisstate','lastanalysiserror',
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

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }
    
    public function TargetClass() {
        return $this->hasOne(TargetClass::class,'targetclass_id');
    }

    

    public function Subject() {
        return $this->hasOne(Subject::class,'subject_id');
    }

    public function Study() {
        return $this->hasOne(Study::class,'study_id');
    }
}
