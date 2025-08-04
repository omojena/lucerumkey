<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/study-petitions")
 */
use App\Models\StudyPetition;
use App\Http\Requests\StoreStudyPetitionRequest;
use App\Http\Requests\UpdateStudyPetitionRequest;
use App\Http\Resources\StudyPetitionResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class StudyPetitionController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/study-petitions",
     *     summary="Get all study petitions",
     *     description="Returns a paginated list of study petitions with role-based access control",
     *     tags={"StudyPetitions"},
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
     *         description="Study petitions retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyPetition")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No study petitions available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is Empty")
     *         )
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        if(Auth::user()->role == 4){
            $studyPetition = StudyPetition::where('is_deleted',false)->paginate($paginationParams['per_page']);
            if($studyPetition->isEmpty()){
                return response()->json([ 
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT);
            } else {
                return StudyPetitionResource::collection($studyPetition);
            }
        } else {
            $studyPetition = StudyPetition::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->paginate($paginationParams['per_page']);
            if($studyPetition->isEmpty()){
                return response()->json([ 
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT);
            } else {
                return StudyPetitionResource::collection($studyPetition);
            }
        }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/study-petitions",
     *     summary="Create a new study petition",
     *     description="Creates a new study petition record",
     *     tags={"StudyPetitions"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"valid", "name"},
     *             @OA\Property(
     *                 property="status",
     *                 type="string",
     *                 enum={"Pendant", "Processing", "Completed", "Rejected", "Draft"},
     *                 description="Petition status (optional)",
     *                 example="Pendant"
     *             ),
     *             @OA\Property(
     *                 property="valid",
     *                 type="boolean",
     *                 description="Whether the petition is valid",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Petition name (must be unique within company)",
     *                 example="Study Petition 2024"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Study petition created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyPetition", type="integer", example=1),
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
                'status'            => ['nullable','in:"Pendant","Processing","Completed","Rejected","Draft"'],
                'valid'             =>  'required|boolean|min:1|max:255',
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                            Rule::unique('study_petitions')->where(function ($query) use ($request) {
                                                return $query->where('ownercompany', Auth()->user()->company_id)->where('is_deleted', false); 
                                        }),
                                    ],
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); // Código de estado 422: Entidad no procesable
            } else {
                $studyPetition = new StudyPetition();
                $studyPetition->name            = $request->name;
                $studyPetition->status          = $request->status;
                $studyPetition->valid           = $request->valid;
                $studyPetition->createdby       = Auth()->user()->id;
                $studyPetition->lastupdatedby   = Auth()->user()->id;
                $studyPetition->ownercompany    = Auth()->user()->company_id;
                $studyPetition->save();
    
                return response()->json([
                    "success"   => true,
                    "studyPetition" => $studyPetition->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'studyPetition not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }

    /**
     * @OA\Get(
     *     path="/api/v1/study-petitions/{study_petition}",
     *     summary="Get a specific study petition",
     *     description="Returns the details of a specific study petition by ID with role-based access control",
     *     tags={"StudyPetitions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_petition",
     *         in="path",
     *         description="Study petition ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study petition retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyPetition")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Study petition not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is Empty")
     *         )
     *     )
     * )
     */
    public function show(Request $request)
    {
        try {
            if(Auth::user()->role == 4){
                $studyPetition = StudyPetition::where('is_deleted',false)->where('id',$request->study_petition)->paginate($paginationParams['per_page']);
                if($studyPetition->isEmpty()){
                    return response()->json([ 
                        "success" => false,
                        'message' => 'This model is Empty'
                    ], Response::HTTP_NO_CONTENT);
                } else {
                    return StudyPetitionResource::collection($studyPetition);
                }
            } else {
                $studyPetition = StudyPetition::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                        where('id',$request->study_petition)->paginate($paginationParams['per_page']);
                if($studyPetition->isEmpty()){
                    return response()->json([ 
                        "success" => false,
                        'message' => 'This model is Empty'
                    ], Response::HTTP_NO_CONTENT);
                } else {
                    return StudyPetitionResource::collection($studyPetition);
                }
            }
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/study-petitions/{study_petition}",
     *     summary="Update a study petition",
     *     description="Updates an existing study petition record",
     *     tags={"StudyPetitions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_petition",
     *         in="path",
     *         description="ID of the study petition to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"valid", "name"},
     *             @OA\Property(
     *                 property="status",
     *                 type="string",
     *                 enum={"Pendant", "Processing", "Completed", "Rejected", "Draft"},
     *                 description="Petition status (optional)",
     *                 example="Processing"
     *             ),
     *             @OA\Property(
     *                 property="valid",
     *                 type="boolean",
     *                 description="Whether the petition is valid",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Petition name (must be unique within company)",
     *                 example="Updated Study Petition 2024"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Study petition updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyPetition", type="integer", example=1),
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
     *         description="Study petition not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $studyPetition = StudyPetition::where('is_deleted',false)->where('id',$request->study_petition)->first();
            $validator = Validator::make($request->all(), [
                'status'            => ['nullable','in:"Pendant","Processing","Completed","Rejected","Draft"'],
                'valid'             =>  'required|boolean',
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                            Rule::unique('study_petitions')->where(function ($query) use ($request) {
                                                return $query->where('ownercompany', Auth()->user()->company_id)->where('is_deleted', false); 
                                        }),
                                    ],            
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); // Código de estado 422: Entidad no procesable
            } else {
                $studyPetition->name            = $request->name;
                $studyPetition->status          = $request->status;
                $studyPetition->valid           = $request->valid;
                $studyPetition->createdby       = Auth()->user()->id;
                $studyPetition->lastupdatedby   = Auth()->user()->id;
                $studyPetition->ownercompany    = Auth()->user()->company_id;
                $studyPetition->save();
    
                return response()->json([
                    "success"   => true,
                    "studyPetition" => $studyPetition->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'studyPetition not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }
    /**
     * @OA\Delete(
     *     path="/api/v1/study-petitions/{study_petition}",
     *     summary="Delete a study petition",
     *     description="Soft deletes a study petition by setting is_deleted to true",
     *     tags={"StudyPetitions"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="study_petition",
     *         in="path",
     *         description="ID of the study petition to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="Study petition deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="studyPetition", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study petition not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {        
        try {
            $studyPetition = StudyPetition::Where('is_deleted', false)->findorfail($request->study_petition);
            $studyPetition->is_deleted = true;              
            $studyPetition->save();
            
            return response()->json([
                "success" => true,
                "studyPetition" => $studyPetition->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_NO_CONTENT);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'TimePoint not found.'
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/study-petitions/petitions",
     *     summary="Get petitions",
     *     description="Returns a list of petitions with role-based access control",
     *     tags={"StudyPetitions"},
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
     *         description="Petitions retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudyPetition")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No petitions available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is Empty")
     *         )
     *     )
     * )
     */
    public function getPetitios(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'nullable|string',
            'status'        => 'nullable',
            'createdBy'     => 'nullable|integer',
            'ownerCompany'  => 'nullable|integer',
            'createdAfter'  => 'nullable|date|after_or_equal:createdBefore',
            'createdBefore' => 'nullable|date',
            'id'            => 'nullable',
            'valid'         => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->stream(function () use ($validator) {
                echo json_encode([
                    'error' => 'Error de validación',
                    'messages' => $validator->errors(),
                ]);
            }, 422, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="error.json"',
            ]);
        }

        try {
            // Parsea las fechas correctamente
            $createdBefore = $request->filled('createdBefore') ? Carbon::parse($request->createdBefore)->startOfDay() : null;
            $createdAfter = $request->filled('createdAfter') ? Carbon::parse($request->createdAfter)->endOfDay() : null;

            $query = StudyPetition::query();

            // Aplica los filtros
            if ($request->filled('name')) {
                $query->where('name', $request->name);
            }
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }
            if ($request->filled('valid')) {
                $query->where('valid', $request->valid);
            }
            if ($request->filled('id')) {
                $query->where('id', $request->id);
            }
            if ($request->filled('createdBy')) {
                $query->where('createdby', $request->createdBy);
            }
            if ($request->filled('ownerCompany')) {
                $query->where('ownercompany', $request->ownerCompany);
            }

            // Aplica los filtros de fecha
            if ($createdBefore && $createdAfter) {
                $query->whereBetween('created_at', [$createdBefore, $createdAfter]);
            } elseif ($createdBefore) {
                $query->where('created_at', '>=', $createdBefore);
            } elseif ($createdAfter) {
                $query->where('created_at', '<=', $createdAfter);
            }
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $query->where('is_deleted', false);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }
            // Obtiene los resultados
            $audits = $query->paginate($paginationParams['per_page']);
            return StudyPetitionResource::collection($audits);

        } catch (\Throwable $th) {
            // Maneja la excepción
            return response()->json(['error' => 'Error'], 500);
        }
    }
    
}
