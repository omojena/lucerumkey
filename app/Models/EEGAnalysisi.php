<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="EEGAnalysisi",
 *     title="EEG Analysis",
 *     description="EEG Analysis Model",
 *     @OA\Property(property="id", type="integer", description="Unique EEG analysis ID", example=1),
 *     @OA\Property(property="analysis_id", type="integer", description="ID of the analysis", example=1),
 *     @OA\Property(property="eeg_id", type="integer", description="ID of the EEG", example=1),
 *     @OA\Property(property="analysisstate", type="string", description="Analysis state", example="completed"),
 *     @OA\Property(property="lastanalysiserror", type="string", description="Last analysis error", example="No errors"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the analysis", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the analysis", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study"),
 *     @OA\Property(property="Analysis", type="object", description="Associated analysis information", ref="#/components/schemas/Analysis"),
 *     @OA\Property(property="EEG", type="object", description="Associated EEG information", ref="#/components/schemas/EEG"),
 *     @OA\Property(property="Company", type="object", description="Associated company information", ref="#/components/schemas/Company")
 * )
 */
class EEGAnalysisi extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'analysis_id', 'eeg_id',  'analysisstate', 'lastanalysiserror', 'createdby', 'ownercompany',
        'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
    ];
    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }
    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }
    public function Study() {
        return $this->hasOne(Study::class,'study_id');
    }
    public function Analysis() {
        return $this->hasMany(Analysis::class,'analysis_id');
    }
    public function EEG(){
        return $this->hasMany(EEG::class,'eeg_id');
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
