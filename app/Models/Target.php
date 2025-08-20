<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Target extends Model implements AuditableContract
{
    use HasFactory, Auditable, ByUserRoleScope;

    protected $fillable =[
        'targetclass_id', 'name', 'accession', 'swissprotid', 'organism', 'gene', 'createdby', 'ownercompany',
        'lastupdatedby', 'created_at', 'updated_at' , 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    /**Relations */

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function TargetClass() {
        return $this->hasOne(TargetClass::class,'targetclass_id');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function Compounds(){
        return $this->hasMany(Compound::class,'target_id');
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
