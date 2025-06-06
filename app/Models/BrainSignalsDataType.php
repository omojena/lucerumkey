<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class BrainSignalsDataType extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'name',
        'study_type_id',
        'createdby',
        'lastupdatedby',
        'created_at',
        'updated_at',        
    ];

    protected $hidden = [
        'deleted_at',
        'is_deleted',
    ];
    protected $casts = [
        'study_type_id' => 'array',
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }
    public function Study() {
        return $this->hasOne(Study::class,'study_id'); 
    }
    public function StudyType(){
        return $this->belongsTo(StudyType::class,'id');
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
