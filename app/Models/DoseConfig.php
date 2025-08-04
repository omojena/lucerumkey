<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="DoseConfig",
 *     title="Dose Config",
 *     description="Dose Config Model",
 *     @OA\Property(property="id", type="integer", description="Unique dose config ID", example=1),
 *     @OA\Property(property="study_id", type="integer", description="ID of the associated study", example=1),
 *     @OA\Property(property="study_config_id", type="integer", description="ID of the study config", example=1),
 *     @OA\Property(property="general_species_id", type="integer", description="ID of the general species", example=1),
 *     @OA\Property(property="general_strain_id", type="integer", description="ID of the general strain", example=1),
 *     @OA\Property(property="eeg_upload_type", type="string", description="EEG upload type", example="standard"),
 *     @OA\Property(property="agedeterminationdate", type="string", format="date", description="Age determination date", example="2024-01-15"),
 *     @OA\Property(property="isagedateactive", type="boolean", description="Whether age date is active", example=true),
 *     @OA\Property(property="studyinitiationdate", type="string", format="date", description="Study initiation date", example="2024-01-15"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the config", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the config", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="StudyConfig", type="object", description="Associated study config", ref="#/components/schemas/StudyConfig"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study")
 * )
 */
/**Aplication dose config */

class DoseConfig extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    
    protected $fillable =[
        'study_id', 'study_config_id', 'general_species_id', 'general_strain_id','eeg_upload_type', 'createdby',
        'ownercompany', 'lastupdatedby', 'created_at', 'updated_at', 'deleted_at','agedeterminationdate','isagedateactive','studyinitiationdate'
    ];

    protected $hidden = [
        'is_deleted',
    ];

    public function StudyConfig(){
        return $this->belongsTo(StudyConfig::class,'study_config_id');
    }
    public function Study(){
        return $this->belongsTo(Study::class,'study_id');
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
