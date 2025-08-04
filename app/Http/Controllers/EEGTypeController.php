<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/eeg-types")
 */
use App\Models\EEGType;
use App\Http\Requests\StoreEEGTypeRequest;
use App\Http\Requests\UpdateEEGTypeRequest;
use App\Http\Resources\EEGTypeResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class EEGTypeController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    /**
     * @OA\Get(
     *     path="/api/v1/eeg-types",
     *     summary="Get all EEG types",
     *     description="Returns a paginated list of all non-deleted EEG types",
     *     tags={"EEG Types"},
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
     *         description="EEG types retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/EEGType")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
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
                $eEGType = EEGType::where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']); 
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eEGType = EEGType::where('is_deleted',false)->paginate($paginationParams['per_page']); 
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                    
            if ($eEGType->isEmpty()) {
                return response()->json([
                    "success" => false,
                    'message' => "This model is empty "
                ], 404);
            } 
            // El registro no está vacío, devolver los recursos
            return EEGTypeResource::collection($eEGType);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $eEGType = new EEGType();
                $eEGType->name          = $request->name;
                $eEGType->createdby     = Auth::user()->id;
                $eEGType->lastupdatedby = Auth::user()->id;
                $eEGType->save();
        
                return response()->json([
                    "success" => true,
                    "eEGType" => $eEGType->id,
                    "message" => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }

    /**
     * Display the specified resource.
     */
    public function show(EEGType $eegtype)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $eEGType = EEGType::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->findorfail($eegtype->id);    
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eEGType = EEGType::Where('is_deleted',false)->findorfail($eegtype->id);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            // El registro no está vacío, devolver los recursos
            return EEGTypeResource::collection(collect([$eEGType]));
            
        } catch (\Throwable $th) {
            throw $th;

        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $eEGType = EEGType::findorfail($request->eegtype);
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else {
                $eEGType->name = $request->name;
                $eEGType->createdby = Auth::user()->id;
                $eEGType->lastupdatedby = Auth::user()->id;
                $eEGType->save();

                return response()->json([
                    "success" => true,
                    "eEGType" => $eEGType->id,
                    "msg" => "Update successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $eEGType = EEGType::Where('is_deleted', false)->findorfail($request->eegtype);
            $eEGType->is_deleted = true;
            $eEGType->deleted_at = Carbon::now();
            $eEGType->save();

            return response()->json([
                "success" => true,
                "eEGType" => $eEGType->id,
                "msg" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
