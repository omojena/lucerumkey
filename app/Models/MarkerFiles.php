<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="MarkerFiles",
 *     title="Marker Files",
 *     description="Marker Files Model",
 *     @OA\Property(property="id", type="integer", description="Unique marker file ID", example=1),
 *     @OA\Property(property="study_id", type="integer", description="ID of the associated study", example=1),
 *     @OA\Property(property="eeg_id", type="integer", description="ID of the associated EEG", example=1),
 *     @OA\Property(property="filepath", type="string", description="File path", example="/uploads/marker-files/"),
 *     @OA\Property(property="file", type="string", description="File name", example="marker_data.csv"),
 *     @OA\Property(property="filetype", type="string", description="File type", example="csv"),
 *     @OA\Property(property="filesize", type="integer", description="File size in bytes", example=1024000),
 *     @OA\Property(property="size", type="integer", description="File size", example=1024000),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the file", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the file", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study"),
 *     @OA\Property(property="EEG", type="object", description="Associated EEG information", ref="#/components/schemas/EEG")
 * )
 */
class MarkerFiles extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'study_id', 'eeg_id', 'filepath','file', 'filetype','filesize', 'createdby', 'ownercompany', 
        'lastupdatedby', 'created_at', 'updated_at','size'
    ];

    protected $hidden = [
        'deleted_at',
        'is_deleted',
    ];

    public function Study() {
        return $this->hasOne(Study::class,'study_id');
    }

    public function EEG(){
        return $this->hasOne(EEG::class,'eeg_id');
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
