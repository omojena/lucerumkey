<?php

namespace App\Models;

use App\Traits\AuditTrait;
use App\Traits\ByUserRoleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Study extends Model implements AuditableContract
{
    use HasFactory, Auditable, ByUserRoleScope ;

    protected $fillable =[
        'type_id', 'design_id', 'name', 'uid', 'version', 'state', 'datacollectionf', 'locked',
        'lockedby', 'lockedmoment','valid', 'createdby', 'ownercompany', 'lastupdatedby', 
        'datatype_id','created_at', 'updated_at' , 'deleted_at' , 'analysis_type_id','config_id',
        'brian_sig_data_type_id','bio_signal_id','batchfileaddress','study_ecg_file'
    ];

    protected $casts = [
        'analysis_type_id' => 'array', 
        'brian_sig_data_type_id' => 'array',
        'bio_signal_id' => 'array',
    ];

    protected $hidden = [
        'is_deleted',
        
    ];


     /**Relations */
    public function Subject() {
        return $this->hasMany(Subject::class,'study_id');
    }

    public function StudyType() {
        return $this->belongsTo(StudyType::class,'type_id');
    }

    public function UsersLocked(){
        return $this->belongsTo(User::class,'lockedby');
    }

    public function Users(){
        return $this->belongsTo(User::class,'createdby');
    }

    public function Company() {
        return $this->hasOne(Company::class,'ownercompany');
    }

    public function FileTest(){
        return $this->hasMany(FileTest::class);
    }

    public function StudySubjectFile() {
        return $this->belongsTo(StudySubjectFile::class,'batchfileaddress');
    }

    public function StudyDesign() {
        $this->belongsTo(StudyDesign::class,'design_id');
    }

    public function Dosage(){
        return $this->hasMany(Dosage::class,'study_id');
    }

    public function AnalysisType() {
        return $this->belongsTo(AnalysisType::class,'analysis_type_id'); 
    }

    public function StudyConfig()
    {
        return $this->belongsTo(StudyConfig::class, 'config_id');
    }

    public function BrainSigDataType(){
        return $this->belongsTo(BrainSignalsDataType::class,'brian_sig_data_type_id');
    }

    public function BioSignals(){
        return $this->belongsTo(Biosignal::class,'bio_signal_id');
    }

    public function ECGFiles(){        
            return $this->hasMany(ECGFiles::class, 'study_id');        
    }

    public function TimeofDosage(){
        return $this->hasMany(TimeofDosageFile::class, 'study_id'); 
    }

    public function SubjectAnalisis(){
        return $this->hasMany(SubjectAnalysis::class, 'study_id'); 
    }

    public function ResultFiles(){
        return $this->hasMany(ResultFiles::class, 'study_id'); 
    }

    public function Reports() {
        return $this->hasMany(Reports::class,'study_id');
    }

    public function MarkertFiles() {
        return $this->hasMany(MarkerFiles::class,'study_id');
    }

    public function Group() {
        return $this->hasMany(Group::class,'study_id');
    }

    public function ExperimentalCondition() {
        return $this->hasMany(ExperimentalCondition::class,'study_id');
    }
    public function EEG() {
        return $this->hasMany(EEG::class,'study_id');
    }
    public function EEGFilesSubject() {
        return $this->hasMany(ECGFilesSubject::class,'study_id');
    }

    public function DoseConfig() {
        return $this->hasMany(DoseConfig::class,'study_id');
    }

    public function AnalysisRequest(){
        return $this->hasMany(AnalysisRequest::class,'study_id');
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
