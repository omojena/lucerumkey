<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="DataCollectionFacility",
 *     title="Data Collection Facility",
 *     description="Data Collection Facility Model",
 *     @OA\Property(property="id", type="integer", description="Unique data collection facility ID", example=1),
 *     @OA\Property(property="name", type="string", description="Facility name", example="Research Lab A"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the facility", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the facility", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study")
 * )
 */
class DataCollectionFacility extends Model implements AuditableContract
{
    use HasFactory , Auditable;
    protected $fillable =[
        'name',
        'createdby',
        'lastupdatedby',
        'created_at',
        'updated_at',        
    ];

    protected $hidden = [
        'deleted_at',
        'is_deleted',
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Study() {
        return $this->hasOne(Study::class,'study_id'); 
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
