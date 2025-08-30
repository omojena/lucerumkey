<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use App\Traits\ByUserRoleScope;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Compound extends Model implements AuditableContract
{
    use HasFactory, Auditable;
    use ByUserRoleScope;

    protected $fillable = [
        'uid','effectonsleep_id', 'compoundclass_id', 'compoundsubclass_id', 'target_id','targetselectivity', 'name', 
        'synonyms', 'tradenames', 'chemicalstructure', 'casregistrynumber',  'indication', 'description', 'bioactivity',
        'abusepotential', 'createdby', 'ownerCompany', 'lastUpdatedBy', 'created_at', 'updated_at', 'deleted_at'
    ];
    
    protected $hidden = [
        'is_deleted',
        
    ];

    public function Users(){
        return $this->hasOne(User::class,'id');
    }

    public function CompoundClass(){
        return $this->belongsTo(CompoundClass::class,'compoundclass_id');    
    }

    public function CompoundSubClass(){
        return $this->belongsTo(CompoundSubclass::class,'compoundsubclass_id');    
    }

    public function Target(){
        return $this->belongsTo(Target::class,'target_id');
    }

    public function Company(){
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function EfectonSleep(){
        return $this->belongsTo(EffectonSleep::class,'effectonsleep_id');
    }
     public function Dosage(){
        return $this->hasMany(Dosage::class,'compound_id');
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
