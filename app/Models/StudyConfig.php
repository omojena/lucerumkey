<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudyConfig extends Model
{
    use HasFactory;

    protected $fillable =[
        'createdby', 'ownercompany', 'lastupdatedby','created_at', 'updated_at' , 
        'deleted_at','study_id','investigationtype_id','extraconfig'

    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    /**Relations */
    public function Study()
    {
        return $this->hasMany(Study::class, 'config_id');
    }   

    public function ApplicationDoseConfig(){
        return $this->hasOne(DoseConfig::class,'study_config_id');
    }

    public function InvestigationType(){
        return $this->belongsTo(DoseConfig::class,'investigationtype_id');
    }

}
