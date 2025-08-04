<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="StudyConfig",
 *     title="Study Config",
 *     description="Study Config Model",
 *     @OA\Property(property="id", type="integer", description="Unique study config ID", example=1),
 *     @OA\Property(property="study_id", type="integer", description="ID of the associated study", example=1),
 *     @OA\Property(property="investigationtype_id", type="integer", description="ID of the investigation type", example=1),
 *     @OA\Property(property="extraconfig", type="object", description="Additional configuration", example={"key": "value"}),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the config", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the config", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="ApplicationDoseConfig", type="object", description="Associated application dose config", ref="#/components/schemas/DoseConfig")
 * )
 */
class StudyConfig extends Model implements AuditableContract
{
    use HasFactory, Auditable ;

    protected $fillable =[
        'createdby', 'ownercompany', 'lastupdatedby','created_at', 'updated_at' , 
        'deleted_at','study_id','investigationtype_id','extraconfig'

    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    /**Relations */
    public function Study()
    {
        return $this->hasMany(Study::class, 'config_id');
    }   

    public function ApplicationDoseConfig(){
        return $this->hasOne(DoseConfig::class,'study_config_id');
    }

    public function InvestigationType(){
        return $this->belongsTo(DoseConfig::class,'investigationtype_id');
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
