<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="BrainSignalsDataType",
 *     title="Brain Signals Data Type",
 *     description="Brain Signals Data Type Model",
 *     @OA\Property(property="id", type="integer", description="Unique brain signals data type ID", example=1),
 *     @OA\Property(property="name", type="string", description="Brain signals data type name", example="Alpha Waves"),
 *     @OA\Property(property="study_type_id", type="array", description="Array of study type IDs", @OA\Items(type="integer")),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the type", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the type", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study"),
 *     @OA\Property(property="StudyType", type="object", description="Associated study type information", ref="#/components/schemas/StudyType")
 * )
 */
class BrainSignalsDataType extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable =[
        'name',
        'study_type_id',
        'createdby',
        'lastupdatedby',
        'created_at',
        'updated_at',        
    ];

    protected $hidden = [
        'deleted_at',
        'is_deleted',
    ];
    protected $casts = [
        'study_type_id' => 'array',
    ];

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }
    public function Study() {
        return $this->hasOne(Study::class,'study_id'); 
    }
    public function StudyType(){
        return $this->belongsTo(StudyType::class,'id');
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
