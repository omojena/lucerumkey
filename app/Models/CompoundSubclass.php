<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class CompoundSubclass extends Model implements AuditableContract
{
    use HasFactory, Auditable;

     protected $fillable =[
        'name', 'description', 'compoundclass_id', 'uid',
        'createdby', 'ownercompany',
        'lastupdatedby', 'is_deleted',
        'created_at',
        'updated_at',
        'deleted_at'

    ];

    protected $hidden = [
        // Removed is_deleted from hidden to allow proper testing
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function Compounds(){
        return $this->hasMany(Compound::class,'compoundsubclass_id');
    }

    public function compoundClass() {
        return $this->belongsTo(CompoundClass::class, 'compoundclass_id');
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
