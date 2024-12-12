<?php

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
use App\Http\Controllers\AutenticateController;
use App\Http\Controllers\DoseConfigController;
use App\Http\Controllers\EEGTypeController;
use App\Http\Controllers\FileStudyController;
use App\Http\Controllers\FileTestController;
use App\Http\Controllers\LevelUnitController;
use App\Http\Controllers\LockedConstroller;
use App\Http\Controllers\StudySubjectFileController;
use App\Http\Controllers\TargetActivityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Models\Subject;
use App\Models\TimePoint;
use App\Http\Middleware\JwtMiddleware;
use App\Models\StudySubjectFile;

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
Route::group(['middleware' => ['jwt.verify','cache.headers:public,max-age=60,s-maxage=60'], 'prefix' => 'v1'], function() {

    /**
     * Endpoints de registration
     */
    Route::post('register', [AutenticateController::class,'register'])->middleware('user');
    // Route::get('v1/user',[UserController::class,'getAuthenticatedUser'])->middleware('role:admin');
    Route::post('logout',[AutenticateController::class,'Logout']);

    /**User */
    Route::get('user',[UserController::class,'index']);
    Route::post('user',[UserController::class,'store'])->middleware(['user','internaluser']);
    Route::get('user/{user}',[UserController::class,'show']);
    Route::put('user/{user}',[UserController::class,'update']);
    Route::put('user_deleted/{user}',[UserController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /** Email */
    Route::resource('email', EmailController::class);
    Route::put('email_deleted/{email}',[EmailController::class,'destroy']);

    /**Company */
    Route::get('company', [CompanyController::class,'index']);
    Route::post('company', [CompanyController::class,'store'])->middleware(['user','companyadmin','internaluser']);
    Route::get('company/{company}', [CompanyController::class,'show']);
    Route::put('company/{company}', [CompanyController::class,'update'])->middleware(['user','internaluser']);
    Route::put('company_delete/{company}',[CompanyController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**Subject */
    Route::resource('subject',SubjectController::class);
    Route::put('subject_delete/{subject}',[SubjectController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**TimePoint */
    Route::resource('timepoint',TimePointController::class);
    Route::put('timepoint_delete/{timepoint}',[TimePointController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**Employee */
    Route::resource('employee',EmployeeController::class);
    Route::put('employee_delete/{employee}',[EmployeeController::class,'destroy']);

    /**Study */
    /* The above code is defining routes in a PHP Laravel application. Here is a breakdown of what each
    route is doing: */
    Route::resource('study',StudyController::class);
    Route::put('study_delete/{study}',[StudyController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);
    Route::get('unlocked_study',[StudyController::class,'unlockedStudy']);
    Route::get('unlocked_study_id/{study}',[StudyController::class,'unlockedStudyById']);
    
    Route::get('status_study/{study}',[LockedConstroller::class,'Status_locked_study_by_id']);
    Route::post('locked_study',[StudyController::class,'lockedStudy']);
    Route::get('all_locked_studies',[StudyController::class,'AllStudies']);
    Route::get('study_by_company/{company}',[StudyController::class,'StudyByOwnercompany'])->middleware(['user','companyadmin']);
    //Route::post('studytypemultiple',[StudyController::class,'studyTypemultiple']);
    
    /**Study Type */
    Route::resource('studytype',StudyTypeController::class);
    Route::put('studytype_delete/{studytype}',[StudyTypeController::class,'destroy']);
    

    /**Compound Class */
    Route::resource('compoundclass',CompoundClassController::class);
    Route::put('compoundclass_delete/{compoundclass}',[CompoundClassController::class,'destroy']);

    /**Compound */
    Route::resource('compound',CompoundController::class);
    Route::put('compound_delete/{compound}',[CompoundController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**Compound SubClass */
    Route::resource('compoundsubclass',CompoundSubclassController::class);
    Route::put('compoundsubclass_delete/{compoundsubclass}',[CompoundSubclassController::class,'destroy']);

    /**Dosage */
    Route::resource('dosage',DosageController::class);
    Route::put('dosage_delete/{dosage}',[DosageController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);
    Route::post('dosages_delete',[DosageController::class,'DeleteDosagebyCompound']);

    /**Dosage Route */
    Route::resource('dosageroute',DoseRouteController::class);
    Route::put('dosageroute_delete/{dosageroute}',[DoseRouteController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**EEG */
    Route::resource('eeg',EEGController::class);
    Route::put('eeg_delete/{eeg}',[EEGController::class,'destroy']);
    //Route::post('uploadfileegg',[EEGController::class,'destroy']);

    /**EEG TYPE */
    Route::resource('eegtype',EEGTypeController::class);
    Route::put('eegtype_delete/{eegtype}',[EEGTypeController::class,'destroy']);

    /**Effecton Sleep */
    Route::resource('effectionsleep',EffectonSleepController::class);
    Route::put('effectionsleep_delete/{effectionsleep}',[EffectonSleepController::class,'destroy']);

    /**Experimental Condition */
    Route::resource('experimental',ExperimentalConditionController::class);
    Route::put('experimental_delete/{experimental}',[ExperimentalConditionController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**genetically */
    Route::resource('genetically',GeneticallyModifiedTypeController::class);
    Route::put('genetically_delete/{genetically}',[GeneticallyModifiedTypeController::class,'destroy']);

    /**Group */
    Route::resource('group',GroupController::class);
    Route::get('group_not_deleted',[GroupController::class,'index_is_deleted']);
    Route::put('group_delete/{group}',[GroupController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);
    Route::get('is_deleted',[GroupController::class,'index_is_deleted']); 

    /**Result files */
    Route::resource('resultfiles',ResultFilesController::class);
    Route::put('resultfiles_delete/{resultfile}',[ResultFilesController::class,'destroy']);

    /**Specie  */
    Route::resource('specie',SpecieController::class);
    Route::put('specie_delete/{specie}',[SpecieController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**Strain  */
    Route::resource('strain',StrainController::class);
    Route::put('strain_delete/{strain}',[StrainController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**Target Class  */
    Route::resource('targetclass',TargetClassController::class);
    Route::put('targetclass_delete/{targetclass}',[TargetClassController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);

    /**Target */
    Route::resource('target',TargetController::class);
    Route::put('target_delete/{target}',[TargetController::class,'destroy']);

    /**Subject Analysis */
    Route::resource('subjectanalysis',SubjectAnalysisController::class);
    Route::put('subjectanalysis_delete/{subjectanalysi}',[SubjectAnalysisController::class,'destroy']);

    /**Analysis Request */
    Route::resource('analysisrequest',AnalysisRequestController::class);
    Route::put('analysisrequest_delete/{analysisrequest}',[AnalysisRequestController::class,'destroy']);

    /**Study Design */
    Route::resource('studydesign',StudyDesignController::class);
    Route::put('studydesign_delete/{studydesign}',[StudyDesignController::class,'destroy']);

    /** Analysis */
    Route::resource('analysis',AnalysisController::class);
    Route::put('analysis_delete/{analysi}',[AnalysisController::class,'destroy']);

    /** Level Unit */
    Route::resource('levelunit',LevelUnitController::class);
    Route::put('levelunit_delete/{levelunit}',[LevelUnitController::class,'destroy'])->middleware(['user','companyadmin','internaluser']);	
    Route::get('levelunit_by_dosage/{dosage}',[DosageController::class,'LevelUnitByDosage']);
    Route::get('levelunit_by_dosage_all',[DosageController::class,'LevelUnitByDosage_all']);

    /** Target Activity */
    Route::resource('target_activity',TargetActivityController::class);

    /** Analysis Type */
    Route::resource('analysistype', AnalysisTypeController::class);
    Route::put('analysistype_delete/{analysistype}',[AnalysisTypeController::class,'destroy']);

    /**Application dose configuration */
    Route::resource('application_dose',DoseConfigController::class);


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

//--------------------------------------------------------------------------------------------------------------------------------//
    /**File Test */
    Route::post('upload_files_eeg',[FileTestController::class,'upLoad_file_eegId']);
    Route::post('download_fileseeg',[FileTestController::class,'download_file_eegId']);
    
    /**File Study */
    Route::post('upload_studys',[StudySubjectFileController::class,'upLoad_file_studyId']);
    Route::post('delete_studys',[StudySubjectFileController::class,'deleteFileByStudyid']);
    Route::post('download_filestudy',[StudySubjectFileController::class,'download_file_study']);

// ------------------------------------------------------------------------------------------------------------------------------//

    Route::get('timepoint_by_studyID/{studyid}',[TimePointController::class,'TimepointByStudyId']);
    Route::get('experimental_by_studyID/{studyid}',[ExperimentalConditionController::class,'ExperimentalByStudyId']);
    Route::get('group_by_studyID/{studyid}',[GroupController::class,'GroupByStudyId']);
    Route::get('dosage_by_studyID/{studyid}',[DosageController::class,'DosageByStudyId']);

    /**
     * Se requiere un endpoint tal que a partir del id de un estudio se puedan obtener los timepoints, groups, experimental conditions,
     *  dosages y subjects(si el estudio tiene el campo manualSubjects en falso) que lo conforman(que tienen ese id que se envia como study id).
     */
    Route::get('getall/{study}',[SubjectController::class,'GetallStudyId']);

    /**
     * Se requiere un endpoint tal que a partir de una lista de id de Compound, obtener todos los estudios relacionados.
     */
    Route::post('list_compund',[CompoundController::class,'study_by_listcompound']);

    /**
     * Se requiere un endpoint tal que a partir de una lista de id de Compound, obtener todos los compounds.
     */
    Route::post('list_compund_byID',[CompoundController::class,'list_compound_by_id']);

    /***
     * Delete dosage by study and compound ID(Eliminar todos los dosages a partir del id de un compound y un estudio)
     */
    Route::post('delete_dosage_by_compound_study_ids',[DosageController::class,'DeleteDosage']);

    /**
     * Delete experimental condition by list IDs(eliminar varios experimental condition dado una lista).
     */
    Route::post('delete_experimental_by_list',[ExperimentalConditionController::class,'Deleted_by_list']);
    
    /**
     * Delete Subject condition by list IDs(eliminar varios subject condition dado una lista).
     */
    Route::post('delete_subject_by_list',[SubjectController::class,'Deleted_by_list']);

    /**
     * Delete EEG condition by list IDs(eliminar varios eeg condition dado una lista).
     */
    Route::post('delete_eeg_by_list',[EEGController::class,'Deleted_by_list']);

    Route::get('eeg_by_subject/{subject}',[EEGController::class,'get_all_egg_by_subject']);
//-----------------------------------------------------------------------------------------------------------------------------------------------------//
    /** News end poitn by Hard Deletes users  */

    Route::put('delete_timepoints/{timepoint}',[TimePointController::class,'destroy']);
    Route::put('delete_groups/{group}',[GroupController::class,'destroy']);
    Route::put('delete_subjects/{subject}',[SubjectController::class,'destroy']);
    Route::put('delete_experimentals/{experimental}',[ExperimentalConditionController::class,'destroy']);


});




Route::group(['prefix'=>'v1'],function(){    
    Route::post('login', [AutenticateController::class,'authenticate']);
    /**Code verified */
    Route::post('sendexpirytcode',[EmailController::class,'SendExpirytCode']);
    Route::post('verifycode',[EmailController::class,'VerifyEmailCode']);
});

Route::get('/websocket', [AutenticateController::class,'llamarEvento']);



