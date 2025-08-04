<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\DosageRouteResource;
use App\Models\Dosage;
use App\Models\DoseRoute;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Database\QueryException;
use App\Traits\PaginationTrait;

/**
 * @OA\PathItem(
 *     path="/api/v1/dose-routes"
 * )
 */
class DoseRouteController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/dose-routes",
     *     summary="Get all dose routes",
     *     description="Returns a paginated list of all dose routes",
     *     tags={"DoseRoutes"},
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
     *         description="Dose routes retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DoseRoute")),
     *             @OA\Property(property="current_page", type="integer", example=1),
     *             @OA\Property(property="last_page", type="integer", example=5),
     *             @OA\Property(property="per_page", type="integer", example=15),
     *             @OA\Property(property="total", type="integer", example=75)
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dose routes found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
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
                $doseRoute = DoseRoute::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $doseRoute = DoseRoute::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($doseRoute->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
        
            return DosageRouteResource::collection($doseRoute);
        
    }

    /**
     * @OA\Post(
     *     path="/api/v1/dose-routes",
     *     summary="Create a new dose route",
     *     description="Creates a new dose route record with validation",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(
     *                 property="name",
     *                 type="string",
     *                 description="Dose route name (must be unique)",
     *                 example="Oral"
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
     *         description="Dose route created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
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
                'name'          => 'required|max:255|min:1|string|unique:dose_routes,name',
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],    
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $doseRoute = new DoseRoute();
                $doseRoute->name            = $request->name;
                $doseRoute->createdby       = Auth::user()->id;
                $doseRoute->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $doseRoute->lastupdatedby   = Auth::user()->id;
                $doseRoute->save();
    
                return response()->json([
                    "success" => true,
                    "doseRoute" => $doseRoute->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);    
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }

    /**
     * @OA\Get(
     *     path="/api/v1/dose-routes/{dosageroute}",
     *     summary="Get a specific dose route",
     *     description="Returns the details of a specific dose route by ID",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="Dose route ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dose route retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/DoseRoute"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No dose route found",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="mensaje", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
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
                $doseRoute = DoseRoute::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$request->dosageroute)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $doseRoute = DoseRoute::Where('is_deleted',false)->Where('id',$request->dosageroute)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($doseRoute->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            
            return DosageRouteResource::collection(collect($doseRoute));
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * @OA\Put(
     *     path="/api/v1/dose-routes/{dosageroute}",
     *     summary="Update a dose route",
     *     description="Updates an existing dose route record with validation",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="ID of the dose route to update",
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
     *                 description="Dose route name (must be unique)",
     *                 example="Oral"
     *             ),
     *             @OA\Property(
     *                 property="lastupdatedby",
     *                 type="integer",
     *                 description="ID of the user who last updated",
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
     *         description="Dose route updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Update successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request)
    {
        try {
            $doseRoute = DoseRoute::find($request->dosageroute);

            $validator = Validator::make($request->all(), [
                'name'          => 'required|max:255|min:1|string|unique:dose_routes,name,  '.$doseRoute->id,
                'lastupdatedby' => ['nullable','integer',Rule::exists('users', 'id')],
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')], 
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } elseif($doseRoute->ownercompany == Auth::user()->company_id) {
                $doseRoute->name            = $request->name;
                $doseRoute->lastupdatedby   = Auth::user()->id;
                $doseRoute->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $doseRoute->save();

                return response()->json([
                    "success" => true,
                    "doseRoute" => $doseRoute->id,
                    "message"   => "Update successfully"
                ], Response::HTTP_OK);
            }
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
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
     *     path="/api/v1/dose-routes/{dosageroute}",
     *     summary="Delete a dose route",
     *     description="Deletes a dose route record (soft delete) if not referenced by other records",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="ID of the dose route to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dose route deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete - referenced by other records",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot delete DoseRoute because it is referenced by other records.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request){
        try{
            $doseRoute = DoseRoute::Where('is_deleted', false)->findorfail($request->dosageroute);
            
            $dosageroute = Dosage::Where('is_deleted', false)->where('route_id',$request->dosageroute)->paginate($paginationParams['per_page']);
            if($dosageroute){
                return response()->json([
                    "success"   => false,
                    "message"   => "Cannot delete Compound because it is referenced by other records."
            ], Response::HTTP_OK);
            }else{
                $doseRoute->is_deleted = true;
                $doseRoute->save();
                return response()->json([
                    "success" => true,
                    "doseRoute" => $doseRoute->id, 
                    "message"   => "Deleted successfully"
                ], Response::HTTP_OK);
            }
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "DoseRoute not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e){
            // Capturamos el error de restricción de clave foránea
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete DoseRoute because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }
        
        } catch (\Exception $e){
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred while deleting the DoseRoute.". $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    /**
     * @OA\Delete(
     *     path="/api/v1/dose-routes/hard-delete/{dosageroute}",
     *     summary="Hard delete a dose route",
     *     description="Permanently deletes a dose route record from the database",
     *     tags={"DoseRoutes"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="dosageroute",
     *         in="path",
     *         description="ID of the dose route to permanently delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Dose route permanently deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="doseRoute", type="integer", example=1),
     *             @OA\Property(property="message", type="string", example="Deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=409,
     *         description="Cannot delete - referenced by other records",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Cannot delete DoseRoute because it is referenced by other records.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Dose route not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function HardDeleteDosageRoute(Request $request)
    {
        try{
            $doseRoute = DoseRoute::findorfail($request->dosageroute);
            $doseRoute->delete();
        
            return response()->json([
                "success" => true,
                "doseRoute" => $doseRoute->id, 
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "DoseRoute not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e){
            // Capturamos el error de restricción de clave foránea
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete DoseRoute because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }
        
        } catch (\Exception $e){
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred while deleting the DoseRoute.". $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }
}
