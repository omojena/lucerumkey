<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\ResultFiles;
use App\Http\Requests\StoreResultFilesRequest;
use App\Http\Requests\UpdateResultFilesRequest;
use App\Http\Resources\ResultFilesResource;
use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\Study;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/result-files"
 * )
 */
class ResultFilesController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/result-files",
     *     summary="Get all result files",
     *     description="Returns a paginated list of all result files with role-based filtering",
     *     tags={"ResultFiles"},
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
     *         description="Result files retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ResultFiles")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No result files found",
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
                $resultFiles = ResultFiles::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                            ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $resultFiles = ResultFiles::where('is_deleted', false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            if ($resultFiles->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This model is associated with a company'
                ]);
            } 
            return ResultFilesResource::collection($resultFiles);
        
    }
    /**
     * @OA\Post(
     *     path="/api/v1/result-files",
     *     summary="Create a new result file",
     *     description="Creates a new result file record with validation",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "analysisid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the associated study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="analysisid",
     *                 type="integer",
     *                 description="ID of the associated analysis (must be unique)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="Path to the result file",
     *                 example="/ResultFiles/study1/analysis1/file.pdf"
     *             ),
     *             @OA\Property(
     *                 property="studyversion",
     *                 type="integer",
     *                 description="Study version number",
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
     *         description="Result file created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="resultFiles", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'    => ['required','integer','unique:result_files,analysis_id',Rule::exists('analyses', 'id')],
                'filepath'      => 'nullable',
                'studyversion'  => ['nullable','integer'],
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else {
                
                $resultFiles = new ResultFiles();
                $resultFiles->study_id          = $request->studyid;
                $resultFiles->analysis_id       = $request->analysisid;
                $resultFiles->studyversion       = $request->studyversion;
                $resultFiles->filepath          = $request->filepath;
                $resultFiles->createdby         = Auth::user()->id;
                $resultFiles->lastupdatedby     = Auth::user()->id;
                $resultFiles->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $resultFiles->save();
        
                return response()->json([
                    "success" => true,
                    "resultFiles" => $resultFiles->id,
                    "msg" => "Created successfully"
                ], Response::HTTP_CREATED);    
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    /**
     * @OA\Get(
     *     path="/api/v1/result-files/{resultfile}",
     *     summary="Get a specific result file",
     *     description="Returns the details of a specific result file by ID with role-based filtering",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="resultfile",
     *         in="path",
     *         description="Result file ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Result file retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ResultFiles"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No result file found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Result file not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(ResultFiles $resultfile)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $resultFiles = ResultFiles::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                            ->where('id', $resultfile->id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $resultFiles = ResultFiles::where('is_deleted', false)->where('id', $resultfile->id)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($resultFiles->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection(collect($resultFiles));

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){ 
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
            
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
    /**
     * @OA\Put(
     *     path="/api/v1/result-files/{resultfile}",
     *     summary="Update a result file",
     *     description="Updates an existing result file record with study lock validation",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="resultfile",
     *         in="path",
     *         description="ID of the result file to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "analysisid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the associated study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="analysisid",
     *                 type="integer",
     *                 description="ID of the associated analysis (must be unique)",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="Path to the result file",
     *                 example="/ResultFiles/study1/analysis1/file.pdf"
     *             ),
     *             @OA\Property(
     *                 property="studyversion",
     *                 type="integer",
     *                 description="Study version number",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Result file updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="resultFiles", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Result file not found or study not locked by user",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Study not locked by this user",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $resultFiles = ResultFiles::findOrFail($request->resultfile);
            
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'    => ['required','integer', Rule::unique('result_files', 'analysis_id')->ignore($resultFiles->id), Rule::exists('analyses', 'id'),],
                'studyversion'  => ['nullable','integer'],
                'filepath'      => 'nullable',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }

            if ($study->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "msg" => "This user does not have an associated company."
                ], Response::HTTP_NOT_FOUND);
            } elseif (!$study->locked || ($study->locked && $study->lockedby == Auth::user()->id)) {
                $resultFiles->study_id          = $request->studyid;
                $resultFiles->analysis_id       = $request->analysisid;
                $resultFiles->studyversion      = $request->studyversion;
                $resultFiles->filepath      = $request->filepath;
                $resultFiles->lastupdatedby = Auth::user()->id;
                $resultFiles->ownercompany  = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $resultFiles->save();

                return response()->json([
                    "success" => true,
                    "resultFiles" => $resultFiles->id,
                    "message" => "Updated successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }    
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }            
    }
    /**
     * @OA\Delete(
     *     path="/api/v1/result-files/{resultfile}",
     *     summary="Delete a result file",
     *     description="Deletes a result file record and removes the file from storage",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="resultfile",
     *         in="path",
     *         description="ID of the result file to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Result file deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="resultFiles", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Result file not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $resultFiles = ResultFiles::Where('is_deleted', false)->findOrFail($request->resultfile);
            //$resultFiles->is_deleted = true;
            //$resultFiles->deleted_at = Carbon::now();
            Storage::delete('public/' . $resultFiles->filepath); 
            
            $resultFiles->delete();

            return response()->json([
                "success" => true,
                "resultFiles" => $resultFiles->id,
                "message" => "Deleted successfully"
            ], 200);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch(\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    /**
     * @OA\Get(
     *     path="/api/v1/result-files/by-study/{studyid}",
     *     summary="Get result files by study ID",
     *     description="Returns result files filtered by study ID",
     *     tags={"ResultFiles"},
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
     *         description="Result files retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ResultFiles"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No result files found for this study",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        $resultFiles = ResultFiles::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)->paginate($paginationParams['per_page']);
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => false,
                'message' => 'Not found records'
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        } 
    }
    /**
     * @OA\Get(
     *     path="/api/v1/result-files/all-with-study",
     *     summary="Get all result files with study",
     *     description="Returns all result files that have an associated study",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Result files retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ResultFiles"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No result files found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getAll_StudyId(){
        $resultFiles = ResultFiles::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')->paginate($paginationParams['per_page']);
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => false,
                'message' => 'Not found records'
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/result-files/upload",
     *     summary="Upload a result file",
     *     description="Uploads a result file for a specific analysis and updates study status",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"analysisid", "file"},
     *                 @OA\Property(
     *                     property="analysisid",
     *                     type="integer",
     *                     description="ID of the associated analysis",
     *                     example=1
     *                 ),
     *                 @OA\Property(
     *                     property="file",
     *                     type="string",
     *                     format="binary",
     *                     description="Result file to upload"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="idfile", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="ResultFiles File uploaded successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function upLoad_file_Result(Request $request)
    { 
        try {
            $validator = Validator::make($request->all(), [
                'analysisid'    => ['required','integer',Rule::exists('analyses', 'id')],
                'file'          => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }           

            $existingFile = ResultFiles::where('analysis_id', $request->analysisid)->first();
            $analysisRequests = AnalysisRequest::whereIn('id', function($query) use ($request) {
                    $query->select('request_id')
                    ->from('analyses')
                    ->where('id', $request->analysisid);
            })->first();
            $analysis = Analysis::find($request->analysisid);        
            
            if ($existingFile) {
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->filepath);
                $existingFile->delete();                
                // Actualiza los datos del registro existente
                $existingFile->analysis_id       = $request->analysisid;    
                $existingFile->study_id         = $analysisRequests->study_id;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('ResultFiles/study'. $analysisRequests->study_id .'/analysis'. $request->analysisid, $existingFile->file, 'public');
                $existingFile->filepath         = $newFilePath;
                $existingFile->filesize         = Storage::disk('public')->size($existingFile->filepath);    	
                $existingFile->createdby        = Auth()->user()->id;
                $existingFile->ownercompany     = Auth()->user()->id;
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();

                /**Changing the status of study */
                $analysis->state = "Completed";
                $analysis->save();
                /**Changing the status of study */
                $study = Study::find($analysisRequests->study_id); 
                $study->state = "Analysis requested";
                $study->save();

                return response()->json([
                    'success'   => true,
                    "idfile"    => $existingFile->id,
                    "message"   => "the existing file has been modified and saved successfully"
                ], Response::HTTP_OK);
            } else {
                // El registro no existe, crea uno nuevo */
                $newFile = new ResultFiles();
                $newFile->analysis_id   = $request->analysisid;
                $newFile->study_id      = $analysisRequests->study_id; 
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('ResultFiles/study'. $analysisRequests->study_id .'/analysis'. $request->analysisid, $newFile->file, 'public');
                $newFile->filepath      = $newFilePath;
                $newFile->filesize     = Storage::disk('public')->size($newFile->filepath);    	
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = Auth()->user()->id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();

                /**Changing the status of study */
                $analysis->state = "Completed";
                $analysis->save();
                /**Changing the status of study */
                $study = Study::find($analysisRequests->study_id);
                $study->state = "Analysis requested";
                $study->save();
                                
                return response()->json([
                    'success'   => true,
                    'path'      => $newFile->file, 
                    "idfile"    => $newFile->id,
                    "message"   => "ResultFiles File uploaded successfully"
                ], Response::HTTP_OK);
            }            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }
    /**
     * @OA\Get(
     *     path="/api/v1/result-files/download/{id}",
     *     summary="Download a result file",
     *     description="Downloads a result file by ID with file metadata in headers",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Result file ID to download",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File downloaded successfully",
     *         @OA\Header(
     *             header="Content-Type",
     *             description="File content type",
     *             @OA\Schema(type="string", example="application/json")
     *         ),
     *         @OA\Header(
     *             header="file_name",
     *             description="Original file name",
     *             @OA\Schema(type="string", example="attachment; filename=analysis_result.pdf")
     *         ),
     *         @OA\Header(
     *             header="id_file",
     *             description="File ID",
     *             @OA\Schema(type="integer", example=1)
     *         ),
     *         @OA\Header(
     *             header="file_size",
     *             description="File size in bits",
     *             @OA\Schema(type="integer", example=8192000)
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="File not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal server error",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function download_file_Result($id)
    {
        try {
            $tps = ResultFiles::Where('id',$id)->first();
                        
            if($tps)
            {                
                $pathToFile = Storage::path('public/'.$tps->filepath);
                $fileSize = Storage::disk('public')->size($tps->filepath);
                $headers = [
                    'Content-Type'  => 'application/json',
                    'file_name'     => 'attachment; filename="' . $tps->file . '"',
                    'id_file'       => $tps->id,
                    'file_size'     => $fileSize * 8,                
                ];                
                return response()->download($pathToFile, $tps->file,$headers);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }  

    /**
     * @OA\Get(
     *     path="/api/v1/result-files/by-analysis/{analysis}",
     *     summary="Get result files by analysis ID",
     *     description="Returns result files filtered by analysis ID",
     *     tags={"ResultFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="analysis",
     *         in="path",
     *         description="Analysis ID to filter by",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Result files retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ResultFiles"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No result files found for this analysis",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Analysis not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getResultFilesbyAnalysis(Request $request){
        try {
            $resultfile = ResultFiles::where('is_deleted',false)->Where('analysis_id',$request->analysis)->paginate($paginationParams['per_page']);
            if ($resultfile->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This model is empty'
                ]);
            } else {
                return ResultFilesResource::collection($resultfile);
            }
        } catch (\Throwable $th) {
            throw $th;
        }catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        }    
        


    }
}
