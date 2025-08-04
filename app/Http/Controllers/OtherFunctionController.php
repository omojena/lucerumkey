<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/other-functions")
 */
use App\Http\Resources\AnalysisTypeResource;
use App\Http\Resources\BiosignalResource;
use App\Http\Resources\BrainSignalsDataTypeResource;
use App\Http\Resources\DataCollectionResource;
use App\Http\Resources\DosageRouteResource;
use App\Http\Resources\InvestigationTypeResource;
use App\Http\Resources\LevelUnitResources;
use App\Http\Resources\StudyConfigResource;
use App\Http\Resources\StudyTypeResource;
use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\AnalysisType;
use App\Models\Biosignal;
use App\Models\BrainSignalsDataType;
use App\Models\DataCollectionFacility;
use App\Models\DoseRoute; 
use App\Models\InvestigationType;
use App\Models\LevelUnit;
use App\Models\DataType;
use App\Models\EEGAnalysisi;
use App\Models\Study;
use App\Models\StudyConfig;
use App\Models\StudyDesign;
use App\Models\StudyType;
use App\Models\SubjectAnalysis;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class OtherFunctionController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/other-functions/all-tables",
     *     summary="Get all menu tables",
     *     description="Returns all configuration tables with role-based access control. Admin users see all data, regular users see only data from their company.",
     *     tags={"Other Functions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="All tables data retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="StudyType", type="array", @OA\Items(ref="#/components/schemas/StudyType")),
     *             @OA\Property(property="Studydesign", type="array", @OA\Items(ref="#/components/schemas/StudyDesign")),
     *             @OA\Property(property="DataType", type="array", @OA\Items(ref="#/components/schemas/DataType")),
     *             @OA\Property(property="Investigationtype", type="array", @OA\Items(ref="#/components/schemas/InvestigationType")),
     *             @OA\Property(property="DoseRoute", type="array", @OA\Items(ref="#/components/schemas/DoseRoute")),
     *             @OA\Property(property="StudyConfig", type="array", @OA\Items(ref="#/components/schemas/StudyConfig")),
     *             @OA\Property(property="LevelUnit", type="array", @OA\Items(ref="#/components/schemas/LevelUnit")),
     *             @OA\Property(property="DataCollection", type="array", @OA\Items(ref="#/components/schemas/DataCollectionFacility")),
     *             @OA\Property(property="AnalysisType", type="array", @OA\Items(ref="#/components/schemas/AnalysisType")),
     *             @OA\Property(property="Biosignal", type="array", @OA\Items(ref="#/components/schemas/Biosignal")),
     *             @OA\Property(property="BrainSignal", type="array", @OA\Items(ref="#/components/schemas/BrainSignalsDataType"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    /**Get all meny tables */
    public function AllTables(){


        	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $Studytype      = StudyType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $Studydesign    = StudyDesign::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $DataType       = DataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $Investigationtype = InvestigationType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $DoseRoute      = DoseRoute::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $studyConfig    = StudyConfig::Where('is_deleted',false)->Where('ownercompany',Auth::user()->company_id)->paginate($paginationParams['per_page']);
                $LevelUnit      = LevelUnit::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $DataCollection = DataCollectionFacility::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $AnalysisType   = AnalysisType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $Biosignal      = Biosignal::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $BrainSignal    = BrainSignalsDataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $Studytype      = StudyType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $Studydesign    = StudyDesign::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $DataType       = DataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $Investigationtype = InvestigationType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $DoseRoute      = DoseRoute::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $studyConfig    = StudyConfig::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $LevelUnit      = LevelUnit::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $DataCollection = DataCollectionFacility::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $AnalysisType   = AnalysisType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $Biosignal      = Biosignal::Where('is_deleted',false)->paginate($paginationParams['per_page']);
                $BrainSignal    = BrainSignalsDataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            } 

        

        
        $headers = [
            'Content-Type' => 'application/json',
        ];                
        return response()->json([
            "StudyType"         => StudyTypeResource::collection($Studytype),
            "Studydesign"       => StudyTypeResource::collection($Studydesign),
            "DataType"          => StudyTypeResource::collection($DataType),
            "Investigationtype" => InvestigationTypeResource::collection($Investigationtype),
            "DoseRoute"         => DosageRouteResource::collection($DoseRoute),
            "StudyConfig"       => StudyConfigResource::collection($studyConfig),
            "LevelUnit"         => LevelUnitResources::collection($LevelUnit),
            "DataCollection"    => DataCollectionResource::collection($DataCollection),
            "AnalysisType"      => AnalysisTypeResource::collection($AnalysisType),
            "Biosignal"         => BiosignalResource::collection($Biosignal),
            "BrainSignal"       => BrainSignalsDataTypeResource::collection($BrainSignal)           
        ], Response::HTTP_OK, $headers = ['Content-Type' => 'application/json']);
    }
    /**
     * Created automatic Analysis Request By Id Study 
     */
    public function createdAnalysisRequestByStudy(Request $request){
        try {
            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            ]);  

            $study = Study::find($request->studyid);
            $exists = AnalysisRequest::where('study_id', $study->id)->where('studyversion',$study->version)->exists();
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            } elseif($exists) {
                return response()->json([
                    'error' => "There is already an Analysis Request for this version of the study."
                ], Response::HTTP_CONFLICT);
            } else {            
                $analysis = new AnalysisRequest();
                $analysis->study_id             = $request->studyid;
                $analysis->studyversion         = $study->version;
                $analysis->configuration        = "null";
                $analysis->invalid              = $request->has('invalid') ? $request->invalid : false;
                $analysis->notes                = "null";
                $analysis->createdby            = Auth::user()->id;
                $analysis->ownercompany         = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysis->lastupdatedby        = Auth::user()->id;
                $analysis->save();

                $study = Study::find($request->studyid);
                $study->state = "Analysis requested";
                $study->save();
        
                return response()->json([
                    "success" => true,
                    "AnalysisRequestid" => $analysis->id,
                    "message" => "AnalysisRequest created correctly"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Request: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    /**
     * get All data for analysis, Subject analysis , Eeg analysis
     */
    public function getAll_ASE(Request $request){
        $analysis = Analysis::Where('is_deleted',false)
                            ->where('ownercompany', Auth::user()->company_id)
                            ->whereIn('request_id', function($query) use ($request){
                                $query->select('id')
                                ->from('analysis_requests')
                                ->where('study_id', $request->studyid);
                            })->paginate($paginationParams['per_page']);
        $subjectanalysis = SubjectAnalysis::Where('is_deleted',false)->where('study_id',$request->studyid)
                                            ->where('ownercompany', Auth::user()->company_id)
                                            ->paginate($paginationParams['per_page']);

        $eegAnalysis = EEGAnalysisi::Where('ownercompany', Auth::user()->company_id)
                                    ->whereIn('eeg_id', function($query) use ($request){
                                        $query->select('id')
                                        ->from('e_e_g_s')
                                        ->where('study_id',$request->studyid);
                                    })->paginate($paginationParams['per_page']);
        return response()->json([
            "Analysis"        => $analysis,
            //"SubjectAnalysis" => $subjectanalysis,
            //"EegAnalysis"     => $eegAnalysis
        ], Response::HTTP_OK);

    }
}
