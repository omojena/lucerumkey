<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="TimeofDosageFile",
 *     title="Time of Dosage File",
 *     description="Time of Dosage File Model",
 *     @OA\Property(property="id", type="integer", description="Unique time of dosage file ID", example=1),
 *     @OA\Property(property="study_id", type="integer", description="ID of the associated study", example=1),
 *     @OA\Property(property="file", type="string", description="File name", example="dosage_schedule.csv"),
 *     @OA\Property(property="path", type="string", description="File path", example="/uploads/dosage-files/"),
 *     @OA\Property(property="filesize", type="integer", description="File size in bytes", example=1024000),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the file", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the file", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study"),
 *     @OA\Property(property="Company", type="object", description="Associated company information", ref="#/components/schemas/Company")
 * )
 */
class TimeofDosageFile extends Model implements AuditableContract
{
    use HasFactory, Auditable; 

    protected $fillable =[
        'study_id', 'file', 'path', 'createdby', 'ownercompany', 'lastupdatedby','filesize',
        'created_at', 'updated_at', 'deleted_at'
    ];

    protected $hidden = [
        'is_deleted',
        
    ];

    /**Relations */
    public function Study() {
        return $this->belongsTo(Study::class,'study_id');
    }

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
