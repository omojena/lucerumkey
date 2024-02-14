<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Analysis extends Model
{
    use HasFactory;

    protected $fillable =[
        'request_id',
        'state', 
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

    public function AnalysisRequest() {
        return $this->hasOne(AnalysisRequest::class,'request_id'); 
    }

    public function ResultFiles() {
        return $this->belongsTo(ResultFiles::class,'analysis_id');
    }
}
