<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Group extends Model implements AuditableContract
{
    use HasFactory, Auditable, ByUserRoleScope ;

    protected $fillable =[
        'name', 'study_id', 'index', 'createdby', 'ownercompany', 'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
    ];

    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }
    public function Study(){
        return $this->belongsTo(Study::class,'study_id');
    }

    public function Company(){
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function Experimental(){
        return $this->hasMany(ExperimentalCondition::class,'group_id');
    }
    
    public function Subject() {
        return $this->hasMany(Subject::class,'group_id');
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
