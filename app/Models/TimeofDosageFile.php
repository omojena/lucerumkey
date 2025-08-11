<?php

namespace App\Models;

use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class TimeofDosageFile extends Model implements AuditableContract
{
    use HasFactory, Auditable;
    use ByUserRoleScope; 

    protected $fillable =[
        'study_id', 'file', 'path', 'createdby', 'ownercompany', 'lastupdatedby','filesize',
        'created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    

    /**Relations */
    public function Study() {
        return $this->belongsTo(Study::class,'study_id');
    }

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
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
