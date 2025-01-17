<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Study extends Model
{
    use HasFactory;

    protected $fillable =[
        'type_id', 'design_id', 'name', 'uid', 'version', 'state', 'datacollectionf', 'locked',
        'lockedby', 'lockedmoment','valid', 'createdby', 'ownercompany', 'lastupdatedby', 
        'datatype_id','created_at', 'updated_at' , 'deleted_at' , 'analysis_type_id','config_id'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

     /**Relations */
    public function Subject() {
        return $this->hasMany(Subject::class,'study_id');
    }

    public function StudyType() {
        return $this->belongsTo(StudyType::class,'type_id');
    }

    public function UsersLocked(){
        return $this->belongsTo(User::class,'lockedby');
    }

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function FileTest(){
        return $this->hasMany(FileTest::class);
    }

    public function StudySubjectFile() {
        return $this->belongsTo(StudySubjectFile::class,'study_id');
    }

    public function StudyDesign() {
        $this->belongsTo(StudyDesign::class,'design_id');
    }

    public function Dosage(){
        return $this->hasMany(Dosage::class,'study_id');
    }

    public function AnalysisType() {
        return $this->belongsTo(AnalysisType::class,'analysis_type_id'); 
    }

    public function StudyConfig()
    {
        return $this->belongsTo(StudyConfig::class, 'config_id');
    }

    
}
