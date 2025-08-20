<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class ECGFilesSubject extends Model implements AuditableContract
{
    use HasFactory, Auditable, ByUserRoleScope;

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
