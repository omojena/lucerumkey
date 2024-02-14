<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EEGAnalysisi extends Model
{
    use HasFactory;

    protected $fillable =[
        'analysis_id',
        'eeg_id',
        'analysisstate',
        'lastanalysiserror',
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

    public function Study() {
        return $this->hasOne(Study::class,'study_id');
    }

    public function Analysis() {
        return $this->hasMany(Analysis::class,'analysis_id');
    }

    public function EEG(){
        return $this->hasMany(EEG::class,'eeg_id');
    }
}
