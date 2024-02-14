<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubjectAnalysis extends Model
{
    use HasFactory;

    protected $fillable =[
        'study_id',
        'analysis_id',
        'eeg_id',
        'studyversion',
        'subject_id',
        'invalid',
        'filepath',
        'createdby',
        'ownercompany',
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

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function Study() {
        return $this->hasOne(Study::class,'study_id');
    }

    public function Subject() {
        return $this->hasOne(Subject::class,'subject_id');
    }

}
