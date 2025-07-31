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

class DoseRouteController extends Controller
{
    use PaginationTrait;
    
    /**
     * Display a listing of the resource.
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
     * Store a newly created resource in storage.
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
     * Display the specified resource.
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
     * Update the specified resource in storage.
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
     * Remove the specified resource from storage.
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
