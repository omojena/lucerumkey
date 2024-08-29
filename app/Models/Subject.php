<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable =[
        'uid', 'study_id', 'species_id', 'strain_id', 'geneticmodtype', 'group_id', 'sex', 'age', 'ageunit',
        'dob', 'acclimationlength', 'acclimationlengthUnit', 'clinicalstatus', 'active', 'createdby', 'ownercompany',
        'lastupdatedby', 'created_at', 'updated_at' , 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ]; 

    /**Relations */
    public function Study() {
        return $this->belongsTo(Study::class,'study_id');
    }

    public function Specie() { 
        return $this->belongsTo(Specie::class,'species_id');
    }

    public function Strain() { 
        return $this->belongsTo(Strain::class,'strain_id');
    }

    public function Group() {
        return $this->belongsTo(Group::class,'group_id');
    }

    public function GeneticType() {
        return $this->hasOne(GeneticallyModifiedType::class,'geneticmodtype');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function EEG() {
        return $this->hasMany(EEG::class,'subject_id');
    }
    public function SubjectAnalysis() {
        return $this->hasMany(SubjectAnalysis::class,'subject_id');
    }
    
}
