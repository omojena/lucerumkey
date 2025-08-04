<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Models\ExperimentalCondition;
use App\Models\Group;
use App\Models\Study;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpParser\Node\Stmt\While_;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/groups"
 * )
 */
class GroupController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/groups",
     *     summary="Get all groups",
     *     description="Returns a paginated list of all groups with their associated studies",
     *     tags={"Groups"},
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
     *         description="Groups retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Group")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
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
                $group = Group::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                        ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $group = Group::Where('is_deleted',false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($group->isEmpty()) {
                // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'message' => 'This model is associated with a company'
                ], Response::HTTP_OK);
            } 
            // El registro no está vacío, devolver los recursos
            return GroupResource::collection($group);        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/groups/deleted",
     *     summary="Get all deleted groups",
     *     description="Returns a paginated list of all soft-deleted groups",
     *     tags={"Groups"},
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
     *         description="Deleted groups retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Group"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No deleted groups found",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     )
     * )
     */
    public function index_is_deleted(Request $request)
    {
        $paginationParams = $this->validatePaginationParams($request);
        $group = Group::Where('is_deleted',true)->paginate($paginationParams['per_page']);
        if($group->isEmpty()){
            return response()->json(["message" => "This model is empty"]);
        }
        return GroupResource::collection($group);
    }
        
    /**
     * @OA\Post(
     *     path="/api/v1/groups",
     *     summary="Create a new group",
     *     description="Creates a new group record with validation and automatic index assignment",
     *     tags={"Groups"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "studyid"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Group name (must be unique per study)",
     *                 example="Control Group"
     *             ),
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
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
     *         description="Group created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="group", type="integer", example=1),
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
                'name'              => ['required','string','min:1','max:255',
                                            /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                            no se puede repetir ese nombre*/
                                            Rule::unique('groups')->where(function ($query) use ($request) {
                                                return $query->where('study_id', $request->studyid)->where('is_deleted', false);                            
                                            }),
                                        ],
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],         
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else{                
                $group = new Group();
                $group->name            = $request->name;
                $group->study_id        = $request->studyid;
                $last_index             = Group::where('is_deleted',false)->where('study_id',$request->studyid)->latest('index')->pluck('index')->first();    
                $group->index           = $last_index + 1;
                $group->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $group->createdby       = Auth::user()->id;
                $group->lastupdatedby   = Auth::user()->id;
                $group->save();
    
                return response()->json([
                    "success" => true,
                    "group" => $group->id,
                    "message"  => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/groups/{group}",
     *     summary="Get a specific group",
     *     description="Returns the details of a specific group by ID",
     *     tags={"Groups"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="group",
     *         in="path",
     *         description="Group ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Group retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Group"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No group found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Group not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Group $group)
    {
        try{
            	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $group = Group::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$group->id)
                            ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $group = Group::Where('is_deleted',false)->Where('id',$group->id)
                            ->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($group->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }            
            return GroupResource::collection(collect($group));
            
        } catch(\Throwable $th){
            return $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/groups/{group}",
     *     summary="Update a group",
     *     description="Updates an existing group record with validation, study lock checks, and index reordering",
     *     tags={"Groups"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="group",
     *         in="path",
     *         description="ID of the group to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "index", "name"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="index",
     *                 type="integer",
     *                 description="New index/position for the group",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Group name (must be unique per study)",
     *                 example="Control Group"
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
     *         description="Group updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="group", type="integer", example=1),
     *             @OA\Property(property="old_index", type="integer", example=2),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Study not associated with user company or study locked",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This user does not have an associated company.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Group not found or study not locked by user",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $group = Group::findorfail($request->group);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'index'             => ['required','integer'],
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'              => ['required','string','min:1','max:255',
                                            /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                            no se puede repetir ese nombre*/
                                            Rule::unique('groups')->where(function ($query) use ($request) {
                                                return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                            })->ignore($group->id),
                                        ],    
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
                ], 400);
            }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){
                $group->name        = $request->name;
                $group->study_id    = $request->studyid;  
                $study->version++; 
                $group->ownercompany  = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $group->lastupdatedby = Auth::user()->id;
                $ultimoIndexGuardado = Group::where('is_deleted',false)->where('study_id', $request->studyid)
                                                ->latest('index')->pluck('index')
                                                ->first();
                if($request->index > $ultimoIndexGuardado){
                    $group->index = $ultimoIndexGuardado + 1; //ultimo index guardado, es el ultimo elemento de la lista de index 
                }
                $old_index = Group::where('is_deleted',false)->where('study_id',$request->studyid)
                                    ->where('index',$group->index)->pluck('index')
                                    ->first();
                /**reubicando index pocision */
                $this->reubicar_index_modified($request->studyid, $request->index, $old_index);
                $group->index       = $request->index; 
                $group->save();
                $study->save();            

                return response()->json([
                    "success"    => true,
                    "group"      => $group->id,
                    "old_index"  => $old_index,
                    "message"    => "Update successfully"
                ], Response::HTTP_OK);
            }else{
                return response()->json([
                    "success" => false,
                    "message" => "This study not locked by this user."
                ], Response::HTTP_NOT_FOUND);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        }
        
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/groups/{group}",
     *     summary="Delete a group",
     *     description="Deletes a group record (hard delete) with index reordering",
     *     tags={"Groups"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="group",
     *         in="path",
     *         description="ID of the group to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Group deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="groupid", type="integer", example=1),
     *             @OA\Property(property="msg", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Access denied - Owner company does not match or insufficient role",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Access denied: Owner company does not match.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Group not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                $group = Group::Where('is_deleted', false)->findorfail($request->group);
                if ($group->ownercompany == Auth::user()->company_id) {
                    $studyid            = $group->study_id;
                    $index_eliminado    = $group->index;
                    $group->save();
                    $group->delete();
                            
                    /**reubicando index pocision */
                    $this->reubicar_index_deleted($studyid,$index_eliminado);

                    /**Delete all experimentals by group */
                    /* $experimentals = ExperimentalCondition::where('group_id',$request->group)->paginate($paginationParams['per_page']);
                        foreach($experimentals as $experimental){
                            $experimental->is_deleted = true;
                            $experimental->save();
                        }*/

                        /**Delete all subjects by group */
                        /*$subjects = Subject::where('group_id',$request->group)->paginate($paginationParams['per_page']);
                        foreach($subjects as $subject){
                            $subject->is_deleted = true;
                            $subject->save();
                        }*/                        
                        return response()->json([
                            "success" => true,
                            "groupid" => $group->id,
                            "msg"  => "Deleted successfully"
                        ], 200);
                }
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied: Owner company does not match.'
                ], 403);    
            }elseif ( Auth::user()->role == 4){
                $group = Group::Where('is_deleted', false)->findorfail($request->group);
                $studyid            = $group->study_id;
                $index_eliminado    = $group->index;
                $group->save();
                $group->delete();

                /**reubicando index pocision */
                $this->reubicar_index_deleted($studyid,$index_eliminado);

                return response()->json([
                    "success" => true,
                    "groupid" => $group->id,
                    "message"  => "Deleted successfully"
                ], 200);
            }
            return response()->json([
                'success' => false,
                'message' => 'Access denied: You do not have the right role.'
            ], 403);

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }       
    }

    /** Others functions  */
    /**
     * Reeubicar index
     */
    public function reubicar_index_deleted( $study, $index){
        $query = Group::where('is_deleted',false)->where('study_id', $study)
                        ->where('index', '>', $index)
                        ->decrement('index');
    }
    public function reubicar_index_modified( $study, $index, $old_index){
        $query = Group::where('is_deleted',false)->where('study_id', $study);

        if ($old_index < $index) {
            $query->whereBetween('index', [$old_index + 1, $index])
                ->decrement('index');
        } else {
            $query->whereBetween('index', [$index, $old_index - 1])
                ->increment('index');
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/groups/by-study",
     *     summary="Get groups by study ID",
     *     description="Returns groups filtered by study ID for the user's company",
     *     tags={"Groups"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter groups",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Groups retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Group"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No groups found for the study",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty.")
     *         )
     *     )
     * )
     */
    public function getBy_StudyId(Request $request){
        try{
            $group = Group::Where('is_deleted',false)
                        ->Where('ownercompany', Auth::user()->company_id)
                        ->where('study_id',$request->studyid)
                        ->paginate($paginationParams['per_page']);
            if ($group->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This model is empty.'
                ], Response::HTTP_NOT_FOUND);
            } else {
                return GroupResource::collection($group);
            }
        } catch(\Throwable $th){
            return $th;

        } catch(ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'This model not found.'
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/groups/all-study-ids",
     *     summary="Get all study IDs with groups",
     *     description="Returns all study IDs that have associated groups for the user's company",
     *     tags={"Groups"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Study IDs retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Group"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="No groups found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty.")
     *         )
     *     )
     * )
     */
    public function getAll_StudyId(){
        $group = Group::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
        if ($group->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => false,
                'message' => 'This model is empty.'
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return GroupResource::collection($group);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/groups/group-by-study-id",
     *     summary="Get groups by study ID with manual subjects check",
     *     description="Returns groups filtered by study ID, checking if study has manual subjects enabled",
     *     tags={"Groups"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="query",
     *         description="Study ID to filter groups",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Groups retrieved successfully or study has manual subjects enabled",
     *         @OA\JsonContent(
     *             oneOf={
     *                 @OA\Schema(
     *                     type="object",
     *                     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Group"))
     *                 ),
     *                 @OA\Schema(
     *                     @OA\Property(property="success", type="boolean", example=true),
     *                     @OA\Property(property="message", type="string", example="This studio has the subjects manual in true")
     *                 )
     *             }
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study not found or no groups found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Not Found Records")
     *         )
     *     )
     * )
     */
    public function GroupByStudyId(Request $request){
        try {
            $study = Study::Where('is_deleted', false)->find($request->studyid);
        
            if ($study->manualsubjects) {
                return response()->json([
                    "success" => true,
                    'message' => 'This studio has the subjects manual in true'
                ], Response::HTTP_OK);
            }
            $groups = Group::where('is_deleted', false)
                        ->where('study_id', $request->studyid)
                        ->paginate($paginationParams['per_page']);

            if ($groups->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Not Found Records'
                ], Response::HTTP_NOT_FOUND);
            }
            return GroupResource::collection($groups);

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'Not Found'
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
}
