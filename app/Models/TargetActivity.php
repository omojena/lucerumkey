<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class TargetActivity extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable = [
        'target_activity', 'deleted_at'
    ];
    protected $hidden = [
        'is_deleted',
    ]; 

    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function StudyType(){
        return $this->hasMany(StudyType::class,'target_activity');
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
