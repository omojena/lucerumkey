<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundClassResource;
use App\Models\CompoundClass;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/compound-classes"
 * )
 */
class CompoundClassController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/compound-classes",
     *     summary="Get all compound classes",
     *     description="Returns a paginated list of all compound classes with role-based filtering",
     *     tags={"CompoundClasses"},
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
     *         description="Compound classes retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/CompoundClass")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No compound classes found",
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
                $compound = CompoundClass::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $compound = CompoundClass::where('is_deleted', false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 

            if ($compound->isEmpty()) {
                return response()->json([
                        "success" => true,
                        'message' => 'This model is associated with a company'
                    ], Response::HTTP_OK);
            } else {
                return CompoundClassResource::collection($compound);
            }
    }

    /**
     * @OA\Post(
     *     path="/api/v1/compound-classes",
     *     summary="Create a new compound class",
     *     description="Creates a new compound class record with company-specific validation",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Name of the compound class (must be unique per company)",
     *                 example="Organic Compounds"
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
     *         description="Compound class created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compound", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Created Successfully")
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
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('compound_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        }),
                                    ],
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else {
                $compound = new CompoundClass();
                $compound->name             = $request->name;
                $compound->uid              = Hash::make($request->name);
                $compound->createdby        = Auth::user()->id;
                $compound->lastupdatedby    = Auth::user()->id;
                $compound->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compound->save();
        
                return response()->json([
                    "success" => true,
                    "compound" => $compound->id,
                    "message" => "Created Successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * @OA\Get(
     *     path="/api/v1/compound-classes/{compoundclass}",
     *     summary="Get a specific compound class",
     *     description="Returns the details of a specific compound class by ID with role-based filtering",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundclass",
     *         in="path",
     *         description="Compound class ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound class retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/CompoundClass"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No compound class found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="This model is associated with a company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(CompoundClass $compoundclass)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $compound = CompoundClass::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                            ->where('id', $compoundclass->id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $compound = CompoundClass::where('is_deleted', false)->where('id', $compoundclass->id)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            if ($compound->isEmpty()) {
                return response()->json([
                        "success" => true,
                        'message' => 'This model is associated with a company'
                    ], Response::HTTP_NO_CONTENT);
            } else {
                return CompoundClassResource::collection(collect($compound));
            }

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/v1/compound-classes/{compoundclass}",
     *     summary="Update a compound class",
     *     description="Updates an existing compound class record with company-specific validation",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundclass",
     *         in="path",
     *         description="ID of the compound class to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Name of the compound class (must be unique per company)",
     *                 example="Organic Compounds"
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
     *         description="Compound class updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compound", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update Successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="User does not have associated company",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound class not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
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
    public function update(Request $request)
    {
        try {
            $compound = CompoundClass::findOrFail($request->compoundclass);

            $validator = Validator::make($request->all(), [
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'            => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('compound_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        })->ignore($compound->id),
                                    ],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } elseif ($compound->ownercompany == Auth::user()->company_id) {
                $compound->name             = $request->name;
                $compound->uid              = Hash::make($request->name);
                $compound->lastupdatedby    = Auth::user()->id;
                $compound->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compound->save();
    
                return response()->json([
                    "success" => true,
                    "compound" => $compound->id,
                    "message" => "Update Successfully"
                ], Response::HTTP_OK);

            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            } 

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "msg" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
        
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/compound-classes/{compoundClass}",
     *     summary="Delete a compound class",
     *     description="Deletes a compound class record (soft delete)",
     *     tags={"CompoundClasses"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="compoundClass",
     *         in="path",
     *         description="ID of the compound class to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Compound class deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="compound", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted Successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Compound class not found",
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
            $compound = CompoundClass::Where('is_deleted', false)->findOrFail($request->compoundClass);
            $compound->is_deleted = true;
            $compound->deleted_at = Carbon::now();
            $compound->save();

            //Actualizar registros en cascada relacionados
            //$this->deleteCompoundClassCascade($compound);
            return response()->json([
                "success" => true,
                "compound" => $compound->id,
                "message" => "Deleted Successfully"
            ], Response::HTTP_OK);

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_OK);

        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
