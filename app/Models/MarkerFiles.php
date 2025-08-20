<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class MarkerFiles extends Model implements AuditableContract
{
    use HasFactory, Auditable, ByUserRoleScope;

    protected $fillable =[
        'study_id', 'eeg_id', 'filepath','file', 'filetype','filesize', 'createdby', 'ownercompany', 
        'lastupdatedby', 'created_at', 'updated_at','size'
    ];

    protected $hidden = [
        'deleted_at',
        'is_deleted',
    ];

    public function Study() {
        return $this->hasOne(Study::class,'study_id');
    }

    public function EEG(){
        return $this->hasOne(EEG::class,'eeg_id');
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
