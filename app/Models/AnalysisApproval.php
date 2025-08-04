<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="AnalysisApproval",
 *     title="Analysis Approval",
 *     description="Analysis Approval Model",
 *     @OA\Property(property="id", type="integer", description="Unique analysis approval ID", example=1),
 *     @OA\Property(property="analysisid", type="integer", description="ID of the analysis", example=1),
 *     @OA\Property(property="approvalstep", type="string", description="Approval step type", enum={"Internal", "Final"}, example="Internal"),
 *     @OA\Property(property="status", type="string", description="Approval status", enum={"Pending", "Approved", "Rejected"}, example="Pending"),
 *     @OA\Property(property="approvedby", type="integer", description="ID of user who approved", example=1),
 *     @OA\Property(property="approvaldate", type="string", format="date-time", description="Approval date", example="2024-01-15T10:30:00Z"),
 *     @OA\Property(property="notes", type="string", description="Additional notes", example="Approval notes"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the approval", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the approval", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Company", type="object", description="Associated company information", ref="#/components/schemas/Company"),
 *     @OA\Property(property="AnalysisRequest", type="object", description="Associated analysis request information", ref="#/components/schemas/AnalysisRequest")
 * )
 */
class AnalysisApproval extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'analysisid',
        'approvalstep', 
        'status',
        'approvedby',
        'approvaldate',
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
