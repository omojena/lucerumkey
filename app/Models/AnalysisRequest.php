<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class AnalysisRequest extends Model implements AuditableContract
{
    use HasFactory, Notifiable, Auditable, ByUserRoleScope;

    protected $fillable =[
        'study_id',
        'studyversion', 
        'configuration',
        'invalid',
        'notes',
        'createdby',
        'ownercompany',
        'lastupdatedby',
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function Study() {
        return $this->belongsTo(Study::class,'study_id'); 
    }

    public function Analysis() {
        return $this->belongsTo(Analysis::class,'request_id');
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
