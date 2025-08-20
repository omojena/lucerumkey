<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Subject extends Model implements AuditableContract
{
    use HasFactory, Auditable, ByUserRoleScope;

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

    public function transformAudit(array $data): array
    {
        $user = auth()->user();
        $data['companyname'] = $user?->Company->companyname ?? 'N/A'; // asegúrate de tener esa relación
        $data['username'] = $user?->username ?? 'N/A';
        $data['company_id'] = $user?->company_id;

        return $data;
    }
    
}
