<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="DataType",
 *     title="Data Type",
 *     description="Data Type Model",
 *     @OA\Property(property="id", type="integer", description="Unique data type ID", example=1),
 *     @OA\Property(property="name", type="string", description="Data type name", example="Clinical Data"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the type", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the type", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Study", type="object", description="Associated studies", ref="#/components/schemas/Study")
 * )
 */
class DataType extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'name', 'createdby', 'ownercompany', 'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
    ];

    public function Study(){
        return $this->hasMany(Study::class,'datatype_id');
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