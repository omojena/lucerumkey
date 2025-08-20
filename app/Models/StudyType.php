<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class StudyType extends Model implements AuditableContract
{
    use HasFactory, Auditable , ByUserRoleScope;

    protected $fillable =[
        'name', 'target_activity','typeid', 'createdby', 'ownercompany', 'lastupdatedby',
        'created_at', 'updated_at' , 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    /**Relations */
    public function Study() {
        return $this->hasMany(Study::class,'id');
    }

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function TargetActivity() {
        return $this->hasMany(TargetActivity::class,'target_activity');
    }

    public function BrainSignalsDataType(){
        return $this->hasMany(StudyType::class,'study_type_id');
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
