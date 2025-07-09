<?php


namespace App\Http\Controllers\API;

use App\Events\LoginUserEvent;
use App\Events\SpecieDelete;
use App\Http\Controllers\Controller;
use App\Http\Resources\SpecieResource;
use App\Models\Specie;
use App\Models\Subject;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class SpecieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $specie = Specie::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $specie = Specie::Where('is_deleted',false)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
        
            if($specie->isEmpty()){
                // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'messages' => 'This model is empty'
                ]);
            }
            // El registro no está vacío, devolver los recursos
            return SpecieResource::collection($specie);
        
    }
    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
                'description'   => 'required|string|max:255|min:3',
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }
        
            $specie = new Specie();
            $specie->name           = $request->name;
            $specie->description    = $request->description;
            $specie->createdby      = Auth::user()->id;
            $specie->lastupdatedby  = Auth::user()->id;
            $specie->save();
        
            return response()->json([
                "success" => true,
                "specie" => $specie->id,
                "message" => "Created successfully"
            ], Response::HTTP_CREATED);
            
        } catch (Exception $e) {
            // Manejar cualquier excepción que pueda ocurrir
            Log::error('Error al crear la especie: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while created the species',
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Specie $specie)
    {
        try{
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $specie = Specie::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$specie->id)->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $specie = Specie::Where('is_deleted',false)->Where('id',$specie->id)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($specie->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
    
            // El registro no está vacío, devolver los recursos
            return SpecieResource::collection(collect($specie));

        } catch (\Throwable $th) {
            return $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $specie = Specie::findOrFail($request->specie);
        
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
                'description'   => 'required|string|max:255|min:3',
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }
        
            $specie->name               = $request->name;
            $specie->description        = $request->description;
            $specie->lastupdatedby      = Auth::user()->id;
            $specie->save();
        
            return response()->json([
                "success" => true,
                "specie" => $specie->id,
                "message" => "Update successfully"
            ], Response::HTTP_OK);

        } catch (Exception $e) {
            // Manejar cualquier excepción que pueda ocurrir
            Log::error('Error al actualizar la especie: ' . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while updating the species',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            DB::beginTransaction();
        
            $specie = Specie::Where('is_deleted', false)->findOrFail($request->specie);
            $specie->delete();            
            
            DB::commit();
            return response()->json([
                "success" => true,
                "specie" => $specie->id,
                "message"   => "Deleted successfully"
            ], Response ::HTTP_OK);

        } catch(ModelNotFoundException $e){
            DB::rollBack();
            return response()->json([
                "success" => false,
                "message" => "Specie not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (QueryException $e) {
            DB::rollBack();
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete Specie because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred: ". $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
