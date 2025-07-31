<?php

namespace App\Http\Controllers;

use App\Models\LevelUnit;
use App\Http\Requests\StoreLevelUnitRequest;
use App\Http\Requests\UpdateLevelUnitRequest;
use App\Http\Resources\LevelUnitResources;
use App\Models\Dosage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class LevelUnitController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $unit = LevelUnit::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($unit->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], 404);
        } else {
            return LevelUnitResources::collection($unit);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'    =>  'required|string|min:1|max:255|unique:level_units,name',
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); // Código de estado 422: Entidad no procesable
            } else {
                $unit = new LevelUnit();
                $unit->name            = $request->name;
                $unit->createdby       = Auth::user()->id;
                $unit->save();
    
                return response()->json([
                    "success"   => true,
                    "LevelUnit" => $unit->id,
                    "message"   => "Created successfully"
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
    public function show(LevelUnit $levelunit)
    {
        try {
            $unit = LevelUnit::Where('is_deleted',false)->Where('id',$levelunit->id)->first();    
            // El registro no está vacío, devolver los recursos
            return LevelUnitResources::collection(collect([$unit])); 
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
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $unit = LevelUnit::findorfail($request->levelunit);
            $validator = Validator::make($request->all(), [
                'name'              => 'required|min:1|max:255,|string|unique:level_units,name,'.$unit->id,
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $unit->name            = $request->name;
                $unit->createdby       = Auth::user()->id;
                $unit->lastupdatedby   = Auth::user()->id;
                $unit->save();

                return response()->json([
                    "success" => true,
                    "LevelUnit" => $unit->id,
                    "message"   => "Update successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }      
    }

    public function softdelete(Request $request){
        try {
            $unit = LevelUnit::Where('is_deleted', false)->findOrFail($request->levelunit);

            $dosageroute = Dosage::Where('is_deleted', false)->where('levelunit_id',$request->levelunit)->paginate($paginationParams['per_page']);
                if($dosageroute){
                    return response()->json([
                        "success"   => false,
                        "message"   => "Cannot delete Compound because it is referenced by other records."
                ], Response::HTTP_OK);
            }else{ 
                $unit->is_deleted = true;
                $unit->save();
                return response()->json([
                    "success" => true,
                    "doseRoute" => $unit->id, 
                    "message"   => "Deleted successfully"
                ], Response::HTTP_OK);
            }
    
            return response()->json([
                "success" => true,
                "LevelUnit" => $unit->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "LevelUnit not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e) {
            // Capturamos el error de restricción de clave foránea
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete LevelUnit because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred while deleting the LevelUnit."
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }
    /**
     * Remove the specified resource from storage.
     */
    public function HardDeleteLevelUnit(Request $request)
    {
        try {
            $unit = LevelUnit::findOrFail($request->levelunit);
            $unit->delete();
    
            return response()->json([
                "success" => true,
                "LevelUnit" => $unit->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "LevelUnit not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e) {
            // Capturamos el error de restricción de clave foránea
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete LevelUnit because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred while deleting the LevelUnit."
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
