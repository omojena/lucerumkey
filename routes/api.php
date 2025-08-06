<?php

use App\Events\HolaMundoEvent;
use App\Http\Controllers\AnalysisApprovalController;
use App\Http\Controllers\AnalysisTypeController;
use App\Http\Controllers\API\AnalysisController;
use App\Http\Controllers\API\AnalysisRequestController;
use App\Http\Controllers\API\CompanyController;
use App\Http\Controllers\API\CompoundClassController;
use App\Http\Controllers\API\CompoundController;
use App\Http\Controllers\API\CompoundSubclassController;
use App\Http\Controllers\API\DosageController;
use App\Http\Controllers\API\DoseRouteController;
use App\Http\Controllers\API\EEGController;
use App\Http\Controllers\API\EffectonSleepController;
use App\Http\Controllers\API\EmailController;
use App\Http\Controllers\API\EmployeeController;
use App\Http\Controllers\API\ExperimentalConditionController;
use App\Http\Controllers\API\GeneticallyModifiedTypeController;
use App\Http\Controllers\API\GroupController;
use App\Http\Controllers\API\ResultFilesController;
use App\Http\Controllers\API\SpecieController;
use App\Http\Controllers\API\StrainController;
use App\Http\Controllers\API\StudyController;
use App\Http\Controllers\API\StudyDesignController;
use App\Http\Controllers\API\StudyTypeController;
use App\Http\Controllers\API\SubjectAnalysisController;
use App\Http\Controllers\API\SubjectController;
use App\Http\Controllers\API\TargetClassController;
use App\Http\Controllers\API\TimePointController;
use App\Http\Controllers\API\TargetController;
use App\Http\Controllers\API\TwoFactorController;
use App\Http\Controllers\AutenticateController;
use App\Http\Controllers\BiosignalController;
use App\Http\Controllers\BrainSignalsDataTypeController;
use App\Http\Controllers\DataCollectionFacilityController;
use App\Http\Controllers\DoseConfigController;
use App\Http\Controllers\EEGTypeController;
use App\Http\Controllers\FileStudyController;
use App\Http\Controllers\FileTestController;
use App\Http\Controllers\InvestigationTypeController;
use App\Http\Controllers\LevelUnitController;
use App\Http\Controllers\LockedConstroller;
use App\Http\Controllers\OtherFunctionController;
use App\Http\Controllers\StudyConfigController;
use App\Http\Controllers\StudySubjectFileController;
use App\Http\Controllers\TargetActivityController;
use App\Http\Controllers\DataTypeController;
use App\Http\Controllers\ECGFilesController;
use App\Http\Controllers\ECGFilesSubjectController;
use App\Http\Controllers\EEGAnalysisiController;
use App\Http\Controllers\ExportLogController;
use App\Http\Controllers\MarkerFilesController;
use App\Http\Controllers\PetitionFilesController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\StudyPetitionController;
use App\Http\Controllers\TimeofDosageFileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Models\Subject;
use App\Models\TimePoint;
use App\Http\Middleware\JwtMiddleware;
use App\Models\AnalysisApproval;
use App\Models\DataCollectionFacility;
use App\Models\ECGFilesSubject;
use App\Models\EEGAnalysisi;
use App\Models\StudyPetition;
use App\Models\StudySubjectFile;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/ 

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

//'jwt.verify',
Route::group(['middleware' => ['jwt.verify','cache.headers:public,max-age=60,s-maxage=60','throttle:api'], 'prefix' => 'v1'], function() {
    /**
     * Endpoints de registration
     */
    Route::post('register', [AutenticateController::class,'register'])->middleware('user');
    // Route::get('v1/user',[UserController::class,'getAuthenticatedUser'])->middleware('role:admin');
    Route::post('logout',[AutenticateController::class,'Logout']);
    
    /**Two Factor Authentication */
    Route::prefix('2fa')->group(function () {
        Route::get('methods', [TwoFactorController::class, 'getMethods']);
        Route::get('status', [TwoFactorController::class, 'status']);
        Route::post('enable', [TwoFactorController::class, 'enable']);
        Route::post('verify', [TwoFactorController::class, 'verify']);
        Route::post('resend-code', [TwoFactorController::class, 'resendCode']);
        Route::get('totp-setup', [TwoFactorController::class, 'getTOTPSetup']);
        Route::post('generate-recovery-codes', [TwoFactorController::class, 'generateRecoveryCodes']);
        Route::get('recovery-codes', [TwoFactorController::class, 'getRecoveryCodes']);
        Route::post('disable', [TwoFactorController::class, 'disable']);
    });
    
    
    /**User */
    Route::get('users',[UserController::class,'filterUser']);
    Route::post('password_reset',[UserController::class,'changePassword']);
    Route::get('user',[UserController::class,'index'])->middleware(['quality']);
    Route::post('user',[UserController::class,'store'])->middleware(['user','internaluser','quality']);
    Route::get('user/{user}',[UserController::class,'show'])->middleware(['quality']);
    Route::put('user/{user}',[UserController::class,'update'])->middleware(['quality']);
    Route::put('user_soft_delete/{user}',[UserController::class,'destroysof']);
    Route::put('user_delete/{user}',[UserController::class,'destroy'])->middleware(['quality','user','companyadmin','internaluser']);

    /** Email */
    Route::resource('email', EmailController::class);
    Route::put('email_delete/{email}',[EmailController::class,'destroy']);
    
    /**Company */
    Route::get('company', [CompanyController::class,'index'])->middleware(['quality']);
    Route::get('companies',[CompanyController::class,'filterCompany']);
    Route::post('company', [CompanyController::class,'store'])->middleware(['user','companyadmin','internaluser','quality']);
    Route::get('company/{company}', [CompanyController::class,'show'])->middleware(['quality']);
    Route::put('company/{company}', [CompanyController::class,'update'])->middleware(['user','internaluser','quality']);
    Route::put('company_delete/{company}',[CompanyController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**Subject */
    Route::resource('subject',SubjectController::class)->middleware(['quality']);
    Route::put('subject_delete/{subject}',[SubjectController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**TimePoint */
    Route::resource('timepoint',TimePointController::class)->middleware(['quality','checkStudyLock']);
    Route::put('timepoint_delete/{timepoint}',[TimePointController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**Employee */
    Route::resource('employee',EmployeeController::class)->middleware(['quality']);
    Route::put('employee_delete/{employee}',[EmployeeController::class,'destroy'])->middleware(['quality']);

    /**Study */
    Route::resource('study',StudyController::class)->middleware(['quality']);
    Route::put('study_delete/{study}',[StudyController::class,'destroy'])->middleware(['internaluser','quality']);
    Route::get('unlocked_study',[StudyController::class,'unlockedStudy']);
    Route::get('prueba',[LockedConstroller::class,'unlockedStudy']);
    
    Route::get('unlocked_study_id/{study}',[StudyController::class,'unlockedStudyById']);
    
    Route::get('status_study/{study}',[LockedConstroller::class,'Status_locked_study_by_id']);
    Route::post('locked_study',[StudyController::class,'lockedStudy'])->middleware(['quality']);
    Route::get('all_locked_studies',[StudyController::class,'AllStudies']);
    Route::get('study_by_company/{company}',[StudyController::class,'StudyByOwnercompany'])->middleware(['user','companyadmin']);
    //Route::post('studytypemultiple',[StudyController::class,'studyTypemultiple']);
    
    /**Study Type */
    Route::resource('studytype',StudyTypeController::class)->middleware(['quality']);
    Route::put('studytype_delete/{studytype}',[StudyTypeController::class,'destroy'])->middleware(['quality']);
    

    /**Compound Class */
    Route::resource('compoundclass',CompoundClassController::class)->middleware(['quality']);
    Route::put('compoundclass_delete/{compoundclass}',[CompoundClassController::class,'destroy'])->middleware(['quality']);

    /**Compound */
    Route::resource('compound',CompoundController::class)->middleware(['quality']);
    Route::delete('hard-delete-compund/{compound}',[CompoundController::class,'HardDeleteCompound'])->middleware(['user','companyadmin','internaluser','quality']);
    Route::put('compound_delete/{compound}',[CompoundController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**Compound SubClass */
    Route::resource('compoundsubclass',CompoundSubclassController::class)->middleware(['quality']);
    Route::put('compoundsubclass_delete/{compoundsubclass}',[CompoundSubclassController::class,'destroy'])->middleware(['quality']);

    /**Dosage */
    Route::resource('dosage',DosageController::class)->middleware(['quality']);
    Route::put('dosage_delete/{dosage}',[DosageController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);
    Route::post('dosages_delete',[DosageController::class,'DeleteDosagebynd'])->middleware(['quality']);

    /**Dosage Route */
    Route::resource('dosageroute',DoseRouteController::class)->middleware(['quality']);
    Route::put('dosageroute_delete/{dosageroute}',[DoseRouteController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);
    Route::delete('hard-delete-dosageroute/{dosageroute}',[DoseRouteController::class,'HardDeleteDosageRoute'])->middleware(['user','companyadmin','internaluser','quality']);

    /**EEG */
    Route::resource('eeg',EEGController::class)->middleware(['quality']);
    Route::put('eeg_delete/{eeg}',[EEGController::class,'destroy'])->middleware(['quality']);
    //Route::post('uploadfileegg',[EEGController::class,'destroy']);

    /**EEG Analysis */
    Route::resource('eeg_analysis',EEGAnalysisiController::class)->middleware(['quality']);
    Route::put('eeg_analysis_delete/{eeg_analysi}',[EEGAnalysisiController::class,'destroy'])->middleware(['quality']);

    /**EEG TYPE */
    Route::resource('eegtype',EEGTypeController::class)->middleware(['quality']);
    Route::put('eegtype_delete/{eegtype}',[EEGTypeController::class,'destroy'])->middleware(['quality']);

    /**Effecton Sleep */
    Route::resource('effectionsleep',EffectonSleepController::class)->middleware(['quality']);
    Route::put('effectionsleep_delete/{effectionsleep}',[EffectonSleepController::class,'destroy'])->middleware(['quality']);

    /**Experimental Condition */
    Route::resource('experimental',ExperimentalConditionController::class)->middleware(['quality']);
    Route::put('experimental_delete/{experimental}',[ExperimentalConditionController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**genetically */
    Route::resource('genetically',GeneticallyModifiedTypeController::class)->middleware(['quality']);
    Route::put('genetically_delete/{genetically}',[GeneticallyModifiedTypeController::class,'destroy'])->middleware(['quality']);

    /**Group */
    Route::resource('group',GroupController::class)->middleware(['quality']);
    Route::get('group_not_deleted',[GroupController::class,'index_is_deleted']);
    Route::put('group_delete/{group}',[GroupController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);
    Route::get('is_deleted',[GroupController::class,'index_is_deleted']); 

    /**Result files */
    Route::resource('resultfiles',ResultFilesController::class)->middleware(['quality']);
    Route::put('resultfiles_delete/{resultfile}',[ResultFilesController::class,'destroy'])->middleware(['quality']);

    /**Specie  */
    Route::resource('specie',SpecieController::class)->middleware(['quality']);
    Route::put('specie_delete/{specie}',[SpecieController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**Strain  */
    Route::resource('strain',StrainController::class)->middleware(['quality']);
    Route::put('strain_delete/{strain}',[StrainController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**Target Class  */
    Route::resource('targetclass',TargetClassController::class)->middleware(['quality']);
    Route::put('targetclass_delete/{targetclass}',[TargetClassController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);

    /**Target */
    Route::resource('target',TargetController::class)->middleware(['quality']);
    Route::put('target_delete/{target}',[TargetController::class,'destroy'])->middleware(['quality']);

    /**Subject Analysis */
    Route::resource('subjectanalysis',SubjectAnalysisController::class)->middleware(['quality']);
    Route::put('subjectanalysis_delete/{subjectanalysi}',[SubjectAnalysisController::class,'destroy'])->middleware(['quality']);

    /**Analysis Request */
    Route::resource('analysisrequest',AnalysisRequestController::class)->middleware(['quality']);
    Route::put('analysisrequest_delete/{analysisrequest}',[AnalysisRequestController::class,'destroy'])->middleware(['quality']);


    /**Study Design */
    Route::resource('studydesign',StudyDesignController::class)->middleware(['quality']);
    Route::put('studydesign_delete/{studydesign}',[StudyDesignController::class,'destroy'])->middleware(['quality']);

    /** Analysis */
    Route::resource('analysis',AnalysisController::class)->middleware(['quality']);
    Route::put('analysis_delete/{analysi}',[AnalysisController::class,'destroy'])->middleware(['quality']);

    /** Level Unit */
    Route::resource('levelunit',LevelUnitController::class)->middleware(['quality']);
    Route::put('levelunit_delete/{levelunit}',[LevelUnitController::class,'destroy'])->middleware(['user','companyadmin','internaluser','quality']);	
    Route::get('levelunit_by_dosage/{dosage}',[DosageController::class,'LevelUnitByDosage']);
    Route::get('levelunit_by_dosage_all',[DosageController::class,'LevelUnitByDosage_all']);
    Route::delete('hard-delete-levelunit/{levelunit}',[LevelUnitController::class,'HardDeleteLevelUnit'])->middleware(['user','companyadmin','internaluser','quality'])->middleware(['user','companyadmin','internaluser','quality']);

    /** Target Activity */
    Route::resource('target_activity',TargetActivityController::class)->middleware(['quality']);

    /** Analysis Type */
    Route::resource('analysis-types', AnalysisTypeController::class)->middleware(['quality']);
    Route::put('analysis-types_delete/{analysis_type}',[AnalysisTypeController::class,'destroy'])->middleware(['quality']);

    /**Data Type */
    Route::resource('datatype', DataTypeController::class)->middleware(['quality']);
    Route::put('datatype_delete/{datatype}',[DataTypeController::class,'destroy'])->middleware(['quality']);

    /**Application dose configuration */
    Route::resource('application_dose',DoseConfigController::class)->middleware(['quality','checkStudyLock']);
    Route::put('application_dose_delete/{application_dose}',[DoseConfigController::class,'destroy'])->middleware(['quality']);

    /**Study Config */
    Route::resource('study_config',StudyConfigController::class)->middleware(['quality','checkStudyLock']);
    Route::put('study_config_delete/{study_config}',[StudyConfigController::class,'destroy'])->middleware(['quality']);

    /**Investigation type*/
    Route::resource('investigation_type',InvestigationTypeController::class)->middleware(['quality']);
    Route::put('investigation_type_delete/{investigation_type}',[InvestigationTypeController::class,'destroy'])->middleware(['quality']);

    /**AnalysisApproval */
    Route::resource('anlysis_approval',AnalysisApprovalController::class);
    Route::put('anlysis_approval_delete/{anlysis_approval}',[AnalysisApprovalController::class,'destroy']);
    Route::get('companies/pending-final-approvals/{companyId}',[AnalysisApprovalController::class,'ApprovalFinal']);
    Route::put('approvals/{approvalId}',[AnalysisApprovalController::class,'Approvals']);
    Route::post('analyses/approval',[AnalysisApprovalController::class,'CreateorUpdateApproval']);

    
/**GetBy y getAll StudyID */
    Route::get('subject_allstudy',[SubjectController::class,'getAll_StudyId']);
    Route::get('subject_bystudy/{studyid}',[SubjectController::class,'getBy_StudyId']);

    Route::get('timepoint_allstudy',[TimePointController::class,'getAll_StudyId']);
    Route::get('timepoint_bystudy/{studyid}',[TimePointController::class,'getBy_StudyId']);

    Route::get('group_allstudy',[GroupController::class,'getAll_StudyId']);
    Route::get('group_bystudy/{studyid}',[GroupController::class,'getBy_StudyId']);

    Route::get('experimental_allstudy',[ExperimentalConditionController::class,'getAll_StudyId']);
    Route::get('experimental_bystudy/{studyid}',[ExperimentalConditionController::class,'getBy_StudyId']);

    Route::get('dosage_allstudy',[DosageController::class,'getAll_StudyId']);
    Route::get('dosage_bystudy/{studyid}',[DosageController::class,'getBy_StudyId']);

    Route::get('egg_allstudy',[EEGController::class,'getAll_StudyId']);
    Route::get('egg_bystudy/{studyid}',[EEGController::class,'getBy_StudyId']);

    Route::get('subjectanalysis_allstudy',[SubjectAnalysisController::class,'getAll_StudyId']);
    Route::get('subjectanalysis_bystudy/{studyid}',[SubjectAnalysisController::class,'getBy_StudyId']);

    Route::get('analysisrequest_allstudy',[AnalysisRequestController::class,'getAll_StudyId']);
    Route::get('analysisrequest_bystudy/{studyid}',[AnalysisRequestController::class,'getBy_StudyId']);

    Route::get('resultfiles_allstudy',[ResultFilesController::class,'getAll_StudyId']);
    Route::get('resultfiles_bystudy/{studyid}',[ResultFilesController::class,'getBy_StudyId']);

/** Ends point by upload and download files */
/** 
  *File Test 
*/
    Route::post('upload_files_eeg',[EEGController::class,'upLoad_file_eegId']);
    Route::get('download_fileseeg/{eegid}',[EEGController::class,'download_file_eegId']);
/**
 * File Study 
 */
    Route::get('get_file_studys',[StudySubjectFileController::class,'index']);
    Route::post('upload_studys',[StudySubjectFileController::class,'upLoad_file_studyId']);
    Route::post('delete_studys',[StudySubjectFileController::class,'deleteFileByStudyid']);
    Route::get('download_filestudy/{studyid}',[StudySubjectFileController::class,'download_file_study']);
/**
 * Time of Dosage File
 */
    Route::resource('time_of_dosage_file',TimeofDosageFileController::class);
    Route::put('delete_time_of_dosage_file/{time_of_dosage_file}',[TimeofDosageFileController::class,'destroy']);
    Route::post('upload_files_time_of_dosage',[TimeofDosageFileController::class,'upLoad_file_Dosage']);
    Route::get('download_files_time_of_dosage/{studyid}',[TimeofDosageFileController::class,'download_file_study']);
/**
 * Result Files
 */
    Route::post('upload_result_files',[ResultFilesController::class,'upLoad_file_Result']);
    Route::get('download_result_files/{id}',[ResultFilesController::class,'download_file_Result']);

/**
 * Study ECG Files 
 */
    Route::resource('study-ecg-file',ECGFilesController::class);
    Route::put('study-ecg-file-delete/{ecg}',[ECGFilesController::class,'destroy']);
    Route::post('upload-study-ecg-file',[ECGFilesController::class,'upLoad_file_ECG']);
    Route::get('download-study-ecg-files/{studyid}',[ECGFilesController::class,'download_file_ECG']); 

/**
 * ECG Files [Copy de EEG]
 */
Route::resource('ecg',ECGFilesSubjectController::class)->middleware(['quality']);
Route::get('ecg-by-study/{studyid}',[ECGFilesSubjectController::class,'ECGbyStudy']);
Route::put('ecg_file_delete/{ecgid}',[ECGFilesSubjectController::class,'destroy']);
Route::post('upload_file_ecg',[ECGFilesSubjectController::class,'upLoad_file_eegId']);
Route::get('download_file_ecg/{ecgid}',[ECGFilesSubjectController::class,'download_file_eegId']);


///-----------------------/--/------/-------------///-------------------///-------------------///--------    
/** */
    Route::get('timepoint_by_studyID/{studyid}',[TimePointController::class,'TimepointByStudyId']);
    Route::get('experimental_by_studyID/{studyid}',[ExperimentalConditionController::class,'ExperimentalByStudyId']);
    Route::get('group_by_studyID/{studyid}',[GroupController::class,'GroupByStudyId']);
    Route::get('dosage_by_studyID/{studyid}',[DosageController::class,'DosageByStudyId']);
/** */
    Route::get('getall/{study}',[SubjectController::class,'GetallStudyId']);

    /**  */
    Route::post('list_compund',[CompoundController::class,'study_by_listcompound']);

    /**  */
    Route::post('list_compund_byID',[CompoundController::class,'list_compound_by_id']);

    /**  */
    Route::post('delete_dosage_by_compound_study_ids',[DosageController::class,'DeleteDosage']);

    /**  */
    Route::post('delete_experimental_by_list',[ExperimentalConditionController::class,'Deleted_by_list']);
    
    /**  */
    Route::post('delete_subject_by_list',[SubjectController::class,'Deleted_by_list']);

    /**  */
    Route::post('delete_eeg_by_list',[EEGController::class,'Deleted_by_list']);
    /**  */
    Route::get('eeg_by_subject/{subject}',[EEGController::class,'get_all_egg_by_subject']);

/** News end poitn by Hard Deletes users  */
    Route::put('delete_timepoints/{timepoint}',[TimePointController::class,'destroy']);
    Route::put('delete_groups/{group}',[GroupController::class,'destroy']);
    Route::put('delete_subjects/{subject}',[SubjectController::class,'destroy']);
    Route::put('delete_experimentals/{experimental}',[ExperimentalConditionController::class,'destroy']);

/**  new endpoint*/
    Route::get('all_tables',[OtherFunctionController::class,'AllTables']);
    Route::get('analysis_by_study/{studyid}',[AnalysisController::class,'getBy_StudyId']);
    Route::get('getall_ase/{studyid}',[OtherFunctionController::class,'getAll_ASE']);

    /**Created automatic Analysis Request By Id Study */
    Route::post('created_analysis_by_study',[OtherFunctionController::class,'createdAnalysisRequestByStudy']);
    Route::get('resultfiles_by_analysis/{analysis}',[ResultFilesController::class,'getResultFilesbyAnalysis']);
    Route::get('analysis_by_analysisrequest/{requestid}',[AnalysisController::class,'getByAnalysisRequest']);

/** Marker Files  */
    Route::get('eeg/marker-file/{eegId}',[MarkerFilesController::class,'GetMarkerFileEeg']);
    Route::post('eeg/marker_file/upload',[MarkerFilesController::class,'UploadMarkerFile']);
    Route::delete('eeg/marker-file/{eegId}',[MarkerFilesController::class,'destroyByEEG']);
    Route::get('eeg/marker-file/download/{eegId}',[MarkerFilesController::class,'DownloadFileMarkerByEEG']);
    Route::get('marker-file-by-study/{studyId}',[MarkerFilesController::class,'GetMarkerFileByStudy']);
    
    Route::get('marker-file/{id}',[MarkerFilesController::class,'GetMarkerFileById']);
    Route::delete('marker-file/{id}',[MarkerFilesController::class,'destroy']);
    Route::get('marker-file-download/{id}',[MarkerFilesController::class,'DownloadFileMarker']);

/** Data Collection Facility */
    Route::resource('data-collection-facilities',DataCollectionFacilityController::class);
    Route::put('data-collection-facilities_delete/{data_collection_facility}',[DataCollectionFacilityController::class,'destroy_soft_delete']);
    

/** Brain Signal Data Types */
    Route::resource('brain-signals-data-types',BrainSignalsDataTypeController::class);
    Route::put('brain-signals-data-types_delete/{brain_signals_data_type}',[BrainSignalsDataTypeController::class,'destroy_soft_delete']);
    Route::get('brain-signals-data-types/StudyType/{id}',[BrainSignalsDataTypeController::class,'GetBrainByStudyType']);

/** Bio Signal */
    Route::resource('biosignals',BiosignalController::class);
    Route::put('biosignals_delete/{biosignal}',[BiosignalController::class,'destroy_soft_delete']);

/** Reports */    
    Route::get('reports',[ReportsController::class,'filterReports']);
    Route::get('reportbystudy/{studyid}',[ReportsController::class,'reportbystudy']);
    Route::get('get_all_report',[ReportsController::class,'index']);
    Route::put('reports_delete/{report}',[ReportsController::class,'Hardelete']);
    Route::put('reports_soft_delete/{report}',[ReportsController::class,'destroy']);
    Route::post('upload_file_reports',[ReportsController::class,'upLoad_file_report']);
    Route::get('reports/download/{report_id}',[ReportsController::class,'download_file_report']);

    /**Export tabla auditable */
    //Route::get('export-json', [ExportLogController::class, 'exportToJson']);

    Route::get('study-petitions-files',[PetitionFilesController::class,'index']);
    Route::put('study-petitions-files-delete/{study_petitions_file}',[PetitionFilesController::class,'destroy']);
    Route::post('upload-study-petitions-files',[PetitionFilesController::class,'upLoad_file_petition']);
    Route::get('download-study-petitions-files/{study_petitions_file}',[PetitionFilesController::class,'DownloadFilePetition']);
    
    /** */
    Route::resource('study-petitions',StudyPetitionController::class);
    Route::get('study-petition',[StudyPetitionController::class,'getPetitios']);
    Route::put('study-petitions-delete/{study_petition}',[StudyPetitionController::class,'destroy']);
});

/**
 * public endpoint 
 */
Route::prefix('v1')->middleware('throttle:api')->group(function(){    
    Route::post('login', [AutenticateController::class,'authenticate']); 
    Route::get('export-json', [ExportLogController::class, 'exportToJson']);
    Route::post('/send-message', function (Request $request) {
    broadcast(new HolaMundoEvent($request->message))->toOthers();
    return response()->json(['status' => 'Message sent']);
});
    

    /**Code verified */
    Route::post('sendexpirytcode',[EmailController::class,'SendExpirytCode']);
    Route::post('verifycode',[EmailController::class,'VerifyEmailCode']);
    
    /**Two Factor Authentication */
    Route::post('2fa/verify-login', [TwoFactorController::class, 'verifyLogin']);
    
});

Route::post('/broadcasting/auth', function (Illuminate\Http\Request $request) {
            return Broadcast::auth($request);
})->middleware(['jwt.verify']);

Broadcast::routes(['middleware' => ['api', 'jwt.verify']]);




