<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class AnalysisRequest extends Model
{
    use HasFactory, Notifiable;

    protected $fillable =[
        'study_id',
        'studyversion', 
        'configuration',
        'invalid',
        'notes',
        'createdby',
        'ownercompany',
        'lastupdatedby',
        'created_at',
        'updated_at',
        'deleted_at'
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

    public function Analysis() {
        return $this->belongsTo(Analysis::class,'request_id');
    }

}
