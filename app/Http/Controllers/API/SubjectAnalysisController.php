<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SubjectAnalysis;
use App\Http\Requests\StoreSubjectAnalysisRequest;
use App\Http\Requests\UpdateSubjectAnalysisRequest;
use App\Http\Resources\SubjectAnalysisResource;
use App\Models\Study;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/subject-analyses"
 * )
 */
class SubjectAnalysisController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/subject-analyses",
     *     summary="Get all subject analyses",
     *     description="Returns a paginated list of all subject analyses with role-based filtering",
     *     tags={"SubjectAnalyses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number for pagination",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject analyses retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/SubjectAnalysis")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No subject analyses found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is associated with a company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
         
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
               $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $subject = SubjectAnalysis::Where('is_deleted',false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }         
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false, 
                'message' => 'This model is associated with a company'
            ], Response::HTTP_NO_CONTENT);
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        }
    
    }

    /**
     * @OA\Post(
     *     path="/api/v1/subject-analyses",
     *     summary="Create a new subject analysis",
     *     description="Creates a new subject analysis record with validation",
     *     tags={"SubjectAnalyses"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "analysisid", "subjectid", "studyversion", "invalid", "filepath", "eegid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the associated study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="analysisid",
     *                 type="integer",
     *                 description="ID of the associated analysis",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="subjectid",
     *                 type="integer",
     *                 description="ID of the associated subject",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="studyversion",
     *                 type="integer",
     *                 description="Study version number",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="invalid",
     *                 type="boolean",
     *                 description="Whether the analysis is invalid",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="Path to the analysis file (must be unique)",
     *                 example="/files/analysis/123.pdf"
     *             ),
     *             @OA\Property(
     *                 property="eegid",
     *                 type="integer",
     *                 description="ID of the associated EEG (must be unique)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Subject analysis created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="SubjectAnalysis", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="SubjectAnalysis saved successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'        => ['required','integer',Rule::exists('analyses', 'id')],
                'subjectid'         => ['required','integer',Rule::exists('subjects', 'id')],
                'studyversion'      => 'required|integer',
                'invalid'           => 'required|boolean',
                'filepath'          => 'required|unique:subject_analyses,filepath',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'eegid'             => ['required','integer', 'unique:subject_analyses,eeg_id' ,Rule::exists('e_e_g_s', 'id')]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $subject = new SubjectAnalysis();
                $subject->study_id          = $request->studyid;
                $subject->eeg_id            = $request->eegid;
                $subject->analysis_id       = $request->analysisid;
                $subject->studyversion      = $request->studyversion;
                $subject->subject_id        = $request->subjectid;
                $subject->invalid           = $request->has('invalid') ? $request->invalid : false;
                $subject->filepath          = $request->filepath; 
                $subject->createdby         = Auth::user()->id;
                $subject->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $subject->lastupdatedby     = Auth::user()->id;
                $subject->save();
                
                return response()->json([
                    "success" => true,
                    "SubjectAnalysis" => $subject->id,
                    "message" => "SubjectAnalysis saved successfully"
                ], Response::HTTP_CREATED);
            }            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/subject-analyses/{subjectanalysi}",
     *     summary="Get a specific subject analysis",
     *     description="Returns the details of a specific subject analysis by ID with role-based filtering",
     *     tags={"SubjectAnalyses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="subjectanalysi",
     *         in="path",
     *         description="Subject analysis ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject analysis retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/SubjectAnalysis"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Subject analysis not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
               $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                        ->with('Study')->findorfail($request->subjectanalysi);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $subject = SubjectAnalysis::Where('is_deleted',false)->with('Study')->findorfail($request->subjectanalysi);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection(collect([$subject]));

        } catch (\Throwable $th) {
            throw $th;
            
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/subject-analyses/{subjectanalysi}",
     *     summary="Update a subject analysis",
     *     description="Updates an existing subject analysis record with study lock validation",
     *     tags={"SubjectAnalyses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="subjectanalysi",
     *         in="path",
     *         description="ID of the subject analysis to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "analysisid", "subjectid", "studyversion", "invalid", "filepath", "eegid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the associated study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="analysisid",
     *                 type="integer",
     *                 description="ID of the associated analysis",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="subjectid",
     *                 type="integer",
     *                 description="ID of the associated subject",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="studyversion",
     *                 type="integer",
     *                 description="Study version number",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="invalid",
     *                 type="boolean",
     *                 description="Whether the analysis is invalid",
     *                 example=false
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="Path to the analysis file (must be unique)",
     *                 example="/files/analysis/123.pdf"
     *             ),
     *             @OA\Property(
     *                 property="eegid",
     *                 type="integer",
     *                 description="ID of the associated EEG (must be unique)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="ownercompany",
     *                 type="integer",
     *                 description="ID of the owning company",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject analysis updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="SubjectAnalysis", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="SubjectAnalysis updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Subject analysis not found or study not locked by user",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $subject = SubjectAnalysis::findorfail($request->subjectanalysi);
            $study = Study::find($request->studyid);
            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'        => ['required','integer',Rule::exists('analyses', 'id')],
                'subjectid'         => ['required','integer',Rule::exists('subjects', 'id')],
                'studyversion'      => 'required|integer',
                'invalid'           => 'required|boolean',
                'filepath'          => 'required|unique:subject_analyses,filepath,'. $subject->id,
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'eegid'             => ['required','integer', 'unique:subject_analyses,eeg_id,'.$subject->id ,Rule::exists('e_e_g_s', 'id')]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }

            if ($study->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_NOT_FOUND);

            }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){           
                $subject->study_id          = $request->studyid;
                $subject->eeg_id            = $request->eegid;
                $subject->analysis_id       = $request->analysisid;
                $subject->studyversion      = $request->studyversion;
                $subject->subject_id        = $request->subjectid;
                $subject->invalid           = $request->has('invalid') ? $request->invalid : false;
                $subject->filepath          = $request->filepath; 
                $subject->createdby         = Auth::user()->id;
                $subject->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $subject->lastupdatedby     = Auth::user()->id;
                $subject->save();

                return response()->json([
                    "success" => true,
                    "SubjectAnalysis" => $subject->id,
                    "message" => "SubjectAnalysis updated successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "SubjectAnalysis" => $subject->id,
                    "message" => "This study not locked by this user."
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }     
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/subject-analyses/{subjectanalysi}",
     *     summary="Delete a subject analysis",
     *     description="Deletes a subject analysis record (soft delete)",
     *     tags={"SubjectAnalyses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="subjectanalysi",
     *         in="path",
     *         description="ID of the subject analysis to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject analysis deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="SubjectAnalysis", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Subject analysis not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $subject = SubjectAnalysis::Where('is_deleted', false)->findorfail($request->subjectanalysi);
            $subject->is_deleted = true;
            $subject->deleted_at = Carbon::now();

            $subject->save();

            return response()->json([
                "success" => true,
                "SubjectAnalysis" => $subject->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }         
    }
    
    /**
     * @OA\Get(
     *     path="/api/v1/subject-analyses/by-study/{studyid}",
     *     summary="Get subject analyses by study ID",
     *     description="Returns subject analyses filtered by study ID",
     *     tags={"SubjectAnalyses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="path",
     *         description="Study ID to filter by",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Subject analyses retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/SubjectAnalysis"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No subject analyses found for this study",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'message' => "This model is empty"
                ], Response::HTTP_NOT_FOUND);            
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/subject-analyses/all-with-study",
     *     summary="Get all subject analyses with study",
     *     description="Returns all subject analyses that have an associated study",
     *     tags={"SubjectAnalyses"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Subject analyses retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/SubjectAnalysis"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No subject analyses found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getAll_StudyId(){
        $subject = SubjectAnalysis::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model is empty"
            ], Response::HTTP_NOT_FOUND);            
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        }
    }
}
