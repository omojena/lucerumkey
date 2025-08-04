<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/eegs")
 */
use App\Http\Controllers\Controller;
use App\Http\Controllers\MarkerFilesController;
use App\Http\Resources\EEGResource;
use App\Models\EEG;
use App\Models\MarkerFiles;
use App\Models\Study;
use App\Models\TimeofDosageFile;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class EEGController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/eegs",
     *     summary="Get all EEG records",
     *     description="Returns a paginated list of all non-deleted EEG records. Admin users see all records, regular users see only records from their company.",
     *     tags={"EEG"},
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
     *         description="EEG records retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EEG")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No EEG records available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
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
                $eeg = EEG::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                            ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = EEG::where('is_deleted', false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            if ($eeg->isEmpty()) {
                return response()->json([
                    "success" => true,
                    'message' => 'This model is associated with a company'
                ], Response::HTTP_NO_CONTENT);
            } 
            return EEGResource::collection($eeg);
        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/eegs",
     *     summary="Create a new EEG record",
     *     description="Creates a new EEG record with auto-generated UID",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "experimentalconditionid", "subjectid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="experimentalconditionid",
     *                 type="integer",
     *                 description="ID of the experimental condition",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="subjectid",
     *                 type="integer",
     *                 description="ID of the subject",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="Path to the EEG file",
     *                 example="/storage/eeg/files/eeg_001.edf"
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
     *         description="EEG record created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="eeg", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created successfully")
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
                'studyid'                   => ['required','integer',Rule::exists('studies', 'id')],
                'experimentalconditionid'   => ['required','integer',Rule::exists('experimental_conditions', 'id')],
                'subjectid'                 => ['required','integer',Rule::exists('subjects', 'id')],
                'experimentalconditionid'   => 'required',
                'filepath'                  => 'nullable',
                'ownercompany'              => ['nullable','integer',Rule::exists('companies', 'id')],
                //'name'                  => ['required','string','min:3','max:255',
                                            /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                            no se puede repetir ese nombre*/
                //                            Rule::unique('e_e_g_s')->where(function ($query) use ($request) {
                //                                return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                //                            }),
                //                        ], 
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else {    
                $eeg = new EEG();
                $eeg->subject_id                = $request->subjectid;
                $eeg->study_id                  = $request->studyid;
                $eeg->experimentalcondition_id  = $request->experimentalconditionid;
                /*Generate uid automatic*/
                $eeg->name                      = EEG::generateUID($request->subjectid, $request->experimentalconditionid);
                $eeg->filepath                  = $request->filepath;
                $eeg->createdby                 = Auth::user()->id;
                $eeg->lastupdatedby             = Auth::user()->id;
                $eeg->ownercompany              = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;       
                $eeg->save();
        
                return response()->json([
                    "success"   => true,
                    "eeg"       => $eeg->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);    
            }
        } catch (\Throwable $th) {
            throw $th;

        } catch (\Exception $e) {
            return response()->json([
                "success"       => false,
                "message"       => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/eegs/{eeg}",
     *     summary="Get a specific EEG record",
     *     description="Returns the details of a specific EEG record by ID",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="eeg",
     *         in="path",
     *         description="EEG record ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="EEG record retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EEG"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="EEG record not found",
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
                $eeg = EEG::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                            ->where('id', $request->eeg)->with('Study')->paginate($paginationParams['per_page']);      
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = EEG::where('is_deleted', false)->where('id', $request->eeg)->with('Study')->paginate($paginationParams['per_page']);      
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($eeg->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
    
            // El registro no está vacío, devolver los recursos
            return EEGResource::collection(collect($eeg));
            
        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * @OA\Put(
     *     path="/api/v1/eegs/{eeg}",
     *     summary="Update an EEG record",
     *     description="Updates an existing EEG record",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="eeg",
     *         in="path",
     *         description="ID of the EEG record to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "experimentalconditionid", "subjectid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="experimentalconditionid",
     *                 type="integer",
     *                 description="ID of the experimental condition",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="subjectid",
     *                 type="integer",
     *                 description="ID of the subject",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="filepath",
     *                 type="string",
     *                 description="Path to the EEG file",
     *                 example="/storage/eeg/files/eeg_001.edf"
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
     *         description="EEG record updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="eeg", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Updated successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="EEG record not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $eeg = EEG::findOrFail($request->eeg);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'                   => ['required','integer',Rule::exists('studies', 'id')],
                'experimentalconditionid'   => ['required','integer',Rule::exists('experimental_conditions', 'id')],
                'subjectid'                 => ['required','integer',Rule::exists('subjects', 'id')],
                'filepath'                  => 'nullable',
                'ownercompany'              => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'                      => ['required','string','min:3','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                        Rule::unique('e_e_g_s')->where(function ($query) use ($request) {
                                            return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                        })->ignore($eeg->id),
                                    ], 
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
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            } elseif (!$study->locked || ($study->locked && $study->lockedby == Auth::user()->id)) {
                $eeg->name                      = $request->name;
                $eeg->study_id                  = $request->studyid;
                $study->version++;
                $eeg->experimentalcondition_id  = $request->experimentalconditionid;
                $eeg->subject_id                = $request->subjectid;
                $eeg->filepath                  = $request->filepath;
                $eeg->lastupdatedby             = Auth::user()->id;
                $eeg->ownercompany              = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $study->save();
                $eeg->save();
    
                return response()->json([
                    "success" => true,
                    "eeg" => $eeg->id,
                    "message" => "Update successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], Response::HTTP_BAD_REQUEST);
            }
            
        } catch (\Throwable $th) {
            throw $th;
        } catch(Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/eegs/{eeg}",
     *     summary="Delete an EEG record",
     *     description="Deletes an EEG record (soft delete)",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="eeg",
     *         in="path",
     *         description="ID of the EEG record to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="EEG record deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="eeg", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="EEG record not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            $eeg = EEG::Where('is_deleted', false)->findOrFail($request->eeg);
                    Storage::delete('public/' . $eeg->filepath);
                    $eeg->is_deleted = true;
                    $eeg->deleted_at = Carbon::now();
                    $eeg->save();

            $markerfiles = MarkerFiles::Where('is_deleted', false)->where('ownercompany',Auth()->user()->company_id)->Where('eeg_id',$request->eeg)->first();
            if ($markerfiles !== null) {
                $markerfiles->delete();
            } 
            

            return response()->json([
                "success" => true,
                "eeg" => $eeg->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);    
                        
        } catch (\Throwable $th) {
            throw $th;
        } catch(Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
    /**
     * @OA\Get(
     *     path="/api/v1/eegs/by-study",
     *     summary="Get EEG records by study ID",
     *     description="Returns EEG records filtered by study ID",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_id",
     *         in="query",
     *         description="Study ID to filter EEG records",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="EEG records by study retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EEG"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid study ID",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function getBy_StudyId(Request $request)
    {
         if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $eeg = EEG::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                            ->where('study_id',$request->studyid)
                            ->paginate($paginationParams['per_page']);
                $timeofdosagefile = TimeofDosageFile::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                                    ->where('study_id',$request->studyid)
                                                    ->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                    $eeg = EEG::Where('is_deleted',false)->where('study_id',$request->studyid)->paginate($paginationParams['per_page']);
                    $timeofdosagefile = TimeofDosageFile::Where('is_deleted',false)->where('study_id',$request->studyid)->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            } 
        if ($eeg->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'No records found'
            ], Response::HTTP_OK);
        }
        
        // El registro no está vacío, preparar la respuesta
        $responseData = [
            "eeg" => EEGResource::collection($eeg),
        ];
        
        if ($timeofdosagefile !== null) {
            $responseData["timeOfDosageFile"] = [
                "id" => $timeofdosagefile->id,
                "path" => $timeofdosagefile->path,
            ];
        }
        return response()->json($responseData, Response::HTTP_OK);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/eegs/all-study-ids",
     *     summary="Get all study IDs with EEG records",
     *     description="Returns all study IDs that have associated EEG records",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs with EEG records retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(type="integer"))
     *         )
     *     )
     * )
     */
    public function getAll_StudyId(){
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $eeg = EEG::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = EEG::Where('is_deleted',false)->whereNotNull('study_id')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            }        

        if ($eeg->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => true,
                'message' => 'Not found records'
            ], Response::HTTP_OK);
        } else {
            // El registro no está vacío, devolver los recursos
            return EEGResource::collection($eeg);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/eegs/deleted-list",
     *     summary="Get deleted EEG records",
     *     description="Returns a list of deleted EEG records",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Deleted EEG records retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EEG"))
     *         )
     *     )
     * )
     */
    public function Deleted_by_list(Request $request){
        $data = $request->json()->all();
        $list = [];

        foreach ($data['eeg'] as $key){
            $eegs = EEG::Where('is_deleted',false)->Where('id',$key)->paginate($paginationParams['per_page']);
            foreach($eegs as $keys){
                $keys->is_deleted = true;    
                $keys->save();
            }
        }
        return response()->json([
            "success" => true,
            "message" => "Listing successfully deleted"
        ], Response::HTTP_OK);
    }

    /**
     * Dado un Subject ID obtener todos los egg vinculados en el
     */
    /**
     * @OA\Get(
     *     path="/api/v1/eegs/by-subject",
     *     summary="Get EEG records by subject",
     *     description="Returns EEG records filtered by subject ID",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="subject_id",
     *         in="query",
     *         description="Subject ID to filter EEG records",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="EEG records by subject retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EEG"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid subject ID",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function get_all_egg_by_subject(Request $request){

        $id = $request->subject;
        $eeg = EEG::where('is_deleted', false)->where('subject_id',$id)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->paginate($paginationParams['per_page']);
            
        if ($eeg->isEmpty()) {            
            return response()->json([
                "success" => true,
                'message' => 'Not have record'
            ], Response::HTTP_OK);
        } else {
            return EEGResource::collection($eeg);
        }        
    }
    /** Subida de ficheros asociados a los study para los eeg */

    /**
     * @OA\Post(
     *     path="/api/v1/eegs/upload-file",
     *     summary="Upload EEG file",
     *     description="Uploads an EEG file for a specific EEG record",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="eeg_id",
     *                     type="integer",
     *                     description="EEG record ID",
     *                     example=1
     *                 ),
     *                 @OA\Property(
     *                     property="file",
     *                     type="string",
     *                     format="binary",
     *                     description="EEG file to upload"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File uploaded successfully"),
     *             @OA\Property(property="filepath", type="string", example="/storage/eeg/files/eeg_001.edf")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid file or EEG ID",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function upLoad_file_eegId(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'eegid'   => ['required','integer',Rule::exists('e_e_g_s', 'id')],
            'file'      => 'required|file', 
        ]);
        $fileName = $request->file('file')->getClientOriginalName();
        $existingFile = EEG::where('id', $request->eegid)->first();
        $eeg = EEG::findOrFail($request->eegid);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error:',
                'messages' => $validator->errors(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }    
        if ($existingFile) {
            // Si existe un archivo, lo eliminamos
            Storage::delete('public/' . $existingFile->filepath);
            $marker = MarkerFiles::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->where('eeg_id',$request->eegid)->first();
            if($marker){
                Storage::delete('public/' . $marker->filepath);
                $marker->delete();
            }
            $eeg->file = $fileName;
            $eeg->filepath = $request->file('file')->storeAs('FilesEEG/study'.$eeg->study_id .'/eeg'. $eeg->id, $fileName, 'public');    
            $eeg->filesize = Storage::disk('public')->size($eeg->filepath);    
            $eeg->save();

            return response()->json([
                "success"   => true,
                'path'      => $eeg->filepath,
                "message"   => "file upload successfully"
            ]);
        }else{
            $eeg->file = $fileName;
            $eeg->filepath = $request->file('file')->storeAs('FilesEEG/study'.$eeg->study_id .'/eeg'. $eeg->id, $fileName, 'public');
            $eeg->filesize = Storage::disk('public')->size($eeg->filepath);        
            $eeg->save();
                
            return response()->json([
                "success"   => true,
                'path'      => $eeg->filepath,
                "message"   => "file upload successfully"
            ]);
        }  
    }
    /**
     * Download eegId
     */
    /**
     * @OA\Get(
     *     path="/api/v1/eegs/download-file/{eegid}",
     *     summary="Download EEG file",
     *     description="Downloads an EEG file for a specific EEG record",
     *     tags={"EEG"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="eegid",
     *         in="path",
     *         description="EEG record ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File downloaded successfully",
     *         @OA\MediaType(
     *             mediaType="application/octet-stream",
     *             @OA\Schema(type="string", format="binary")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="EEG record or file not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function download_file_eegId($eegid)
    {
        $tps = EEG::where('id', $eegid)->first();

        if($tps)
        {
            //$pathToFile = Storage::path('public/FilesEEG/study'.$tps->study_id . $tps->file);
            $pathToFile = Storage::path('public/'.$tps->filepath);
            $fileSize = Storage::disk('public')->size($tps->filepath);
            $headers = [
                'Content-Type' => 'application/json',
                'file_name' => 'attachment; filename="' . $tps->file . '"',
                'file_size' => $fileSize,                
            ];   
            return response()->download($pathToFile, $tps->file,$headers);
        }
    } 
    
}
