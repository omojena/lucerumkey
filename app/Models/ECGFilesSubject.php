<?php

namespace App\Models;

use App\Traits\AuditTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

/**
 * @OA\Schema(
 *     schema="ECGFilesSubject",
 *     title="ECG Files Subject",
 *     description="ECG Files Subject Model",
 *     @OA\Property(property="id", type="integer", description="Unique ECG files subject ID", example=1),
 *     @OA\Property(property="name", type="string", description="Subject name", example="Subject_001"),
 *     @OA\Property(property="subject_id", type="integer", description="ID of the associated subject", example=1),
 *     @OA\Property(property="study_id", type="integer", description="ID of the associated study", example=1),
 *     @OA\Property(property="experimentalconditionid", type="integer", description="ID of the experimental condition", example=1),
 *     @OA\Property(property="filepath", type="string", description="File path", example="/uploads/ecg-subject-files/"),
 *     @OA\Property(property="filesize", type="integer", description="File size in bytes", example=1024000),
 *     @OA\Property(property="createdby", type="integer", description="ID of user who created the record", example=1),
 *     @OA\Property(property="ownercompany", type="integer", description="ID of the owning company", example=1),
 *     @OA\Property(property="lastupdatedby", type="integer", description="ID of user who last updated the record", example=1),
 *     @OA\Property(property="created_at", type="string", format="date-time", description="Creation timestamp"),
 *     @OA\Property(property="updated_at", type="string", format="date-time", description="Last update timestamp"),
 *     @OA\Property(property="deleted_at", type="string", format="date-time", nullable=true, description="Deletion timestamp"),
 *     @OA\Property(property="Subject", type="object", description="Associated subject information", ref="#/components/schemas/Subject"),
 *     @OA\Property(property="Study", type="object", description="Associated study information", ref="#/components/schemas/Study"),
 *     @OA\Property(property="Company", type="object", description="Associated company information", ref="#/components/schemas/Company"),
 *     @OA\Property(property="MarkerFiles", type="object", description="Associated marker files", ref="#/components/schemas/MarkerFiles")
 * )
 */
class ECGFilesSubject extends Model implements AuditableContract
{
    use HasFactory, Auditable;

    protected $fillable = [
        'name', 'subject_id', 'study_id', 'experimentalconditionid', 'filepath','filesize',
        'createdby',  'ownercompany', 'lastupdatedby', 'created_at', 'updated_at', 'deleted_at'
    ];
    protected $hidden = [
        'is_deleted',
        'file'
    ]; 

    public static function generateUID($subjectid, $experimentalconditionid)
    {
        // Combina los IDs y genera un hash
        $stringToHash = $subjectid . '-' . $experimentalconditionid;
        return Hash::make($stringToHash);
    }

    public static function createRecord($subjectid, $experimentalconditionid)
    {
        $uid = self::generateUID($subjectid, $experimentalconditionid);

        return self::create([
            'subject_id' => $subjectid,
            'experimental_condition_id' => $experimentalconditionid,
            'name' => $uid,
        ]);
    }

    /**Relations */
    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }
    
    public function Subject() {
        return $this->belongsTo(Subject::class,'subject_id');
    }

    public function Study() {
        return $this->belongsTo(Study::class,'study_id');
    }

    public function MarkerFiles(){
        return $this->hasOne(MarkerFiles::class,'eeg_id');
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
