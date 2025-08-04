<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="InvestigationType",
 *     title="Investigation Type",
 *     description="Investigation Type Model",
 *     @OA\Property(property="id", type="integer", description="Unique investigation type ID", example=1),
 *     @OA\Property(property="name", type="string", description="Investigation type name", example="Clinical Trial"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the type", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the type", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp")
 * )
 */
class InvestigationType extends Model implements AuditableContract
{
    use HasFactory, Auditable ;
    
    protected $fillable = [ 
        'name', 'createdby', 'lastupdatedby', 'created_at', 'updated_at' , 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted'
    ];

    public function transformAudit(array $data): array
    {
        $user = auth()->user();
        $data['companyname'] = $user?->Company->companyname ?? 'N/A'; // asegúrate de tener esa relación
        $data['username'] = $user?->username ?? 'N/A';
        $data['company_id'] = $user?->company_id;

        return $data;
    }
}
