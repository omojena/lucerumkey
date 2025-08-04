<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="StudyPetition",
 *     title="Study Petition",
 *     description="Study Petition Model",
 *     @OA\Property(property="id", type="integer", description="Unique study petition ID", example=1),
 *     @OA\Property(property="name", type="string", description="Petition name", example="Study Petition 2024"),
 *     @OA\Property(property="status", type="string", description="Petition status", enum={"Pendant", "Processing", "Completed", "Rejected", "Draft"}, example="Pendant"),
 *     @OA\Property(property="valid", type="boolean", description="Whether the petition is valid", example=true),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the petition", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the petition", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Company", type="object", description="Associated company information", ref="#/components/schemas/Company")
 * )
 */
class StudyPetition extends Model implements AuditableContract
{
    use HasFactory , Auditable;

    protected $fillable =[
        'name', 'status', 'createdby', 'ownercompany', 'lastupdatedby', 'valid',
        'created_at', 'updated_at', 'deleted_at',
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


    public function transformAudit(array $data): array
    {
        $user = auth()->user();
        $data['companyname'] = $user?->Company->companyname ?? 'N/A'; // asegúrate de tener esa relación
        $data['username'] = $user?->username ?? 'N/A';
        $data['company_id'] = $user?->company_id;

        return $data;
    }
}
