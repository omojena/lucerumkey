<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="FileStudy",
 *     title="File Study",
 *     description="File Study Model",
 *     @OA\Property(property="id", type="integer", description="Unique file study ID", example=1),
 *     @OA\Property(property="study_id", type="integer", description="ID of the associated study", example=1),
 *     @OA\Property(property="file", type="string", description="File name", example="study_data.csv"),
 *     @OA\Property(property="path", type="string", description="File path", example="/uploads/study-files/"),
 *     @OA\Property(property="filesize", type="integer", description="File size in bytes", example=1024000),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Users", type="object", description="Associated study information", ref="#/components/schemas/Study")
 * )
 */
class FileStudy extends Model implements AuditableContract
{
    use HasFactory, Auditable ;

    use HasFactory;

    protected $fillable =[
        'study_id',
        'file','path','deleted_at','filesize'
        
    ];

    protected $hidden = [
        'is_deleted',
        'created_at',
        'updated_at'
    ];

    /**Relations */
    public function Users(){
        return $this->belongsTo(Study::class,'study_id');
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
