<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="AnalysisRequest",
 *     title="Analysis Request",
 *     description="Analysis Request Model",
 *     @OA\Property(property="id", type="integer", description="Unique analysis request ID", example=1),
 *     @OA\Property(property="study_id", type="integer", description="ID of the associated study", example=1),
 *     @OA\Property(property="studyversion", type="integer", description="Study version", example=1),
 *     @OA\Property(property="configuration", type="string", description="Analysis configuration", example="Standard configuration"),
 *     @OA\Property(property="invalid", type="boolean", description="Whether the request is invalid", example=false),
 *     @OA\Property(property="notes", type="string", description="Additional notes", example="Important notes about this analysis"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the request", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the request", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study")
 * )
 */
class AnalysisRequest extends Model implements AuditableContract
{
    use HasFactory, Notifiable, Auditable;

    protected $fillable =[
        'study_id',
        'studyversion', 
        'configuration',
        'invalid',
        'notes',
        'createdby',
        'ownercompany',
        'lastupdatedby',
        'is_deleted',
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
