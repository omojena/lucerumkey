<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="PetitionFiles",
 *     title="Petition Files",
 *     description="Petition Files Model",
 *     @OA\Property(property="id", type="integer", description="Unique petition file ID", example=1),
 *     @OA\Property(property="study_petition_id", type="integer", description="ID of the study petition", example=1),
 *     @OA\Property(property="filepath", type="string", description="File path", example="/uploads/petition-files/"),
 *     @OA\Property(property="file", type="string", description="File name", example="petition_document.pdf"),
 *     @OA\Property(property="filesize", type="integer", description="File size in bytes", example=1024000),
 *     @OA\Property(property="filetype", type="string", description="File type", example="pdf"),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the file", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the file", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Company", type="object", description="Associated company information", ref="#/components/schemas/Company")
 * )
 */
class PetitionFiles extends Model implements AuditableContract
{
    use HasFactory , Auditable;

    protected $fillable =[
        'study_petition_id', 'filepath', 'file','filesize','filetype', 'createdby', 'ownercompany', 
        'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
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
