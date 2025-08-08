<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="Analysis",
 *     title="Analysis",
 *     description="Analysis Model",
 *     @OA\Property(property="id", type="integer", description="Unique analysis ID", example=1),
 *     @OA\Property(property="request_id", type="integer", description="ID of the analysis request", example=1),
 *     @OA\Property(property="state", type="string", description="Analysis state", example="completed"),
 *     @OA\Property(property="notes", type="string", description="Analysis notes", example="Analysis completed successfully"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the analysis", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the analysis", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Company", type="object", description="Associated company information", ref="#/components/schemas/Company"),
 *     @OA\Property(property="AnalysisRequest", type="object", description="Associated analysis request information", ref="#/components/schemas/AnalysisRequest")
 * )
 */
class Analysis extends Model implements AuditableContract
{
    use HasFactory , Auditable;

    protected $fillable =[
        'request_id',
        'state', 
        'notes',
        'createdby',
        'ownercompany',
        'lastupdatedby',
        'created_at',
        'updated_at',
        'deleted_at',
        'is_deleted',
    ];

    protected $hidden = [
        // keep empty to allow testing visibility of is_deleted if needed
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function AnalysisRequest() {
        return $this->hasOne(AnalysisRequest::class,'request_id'); 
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
