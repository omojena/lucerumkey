<?php

namespace App\Http\Controllers;

use App\Models\LevelUnit;
use App\Http\Requests\StoreLevelUnitRequest;
use App\Http\Requests\UpdateLevelUnitRequest;
use App\Http\Resources\LevelUnitResources;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class LevelUnitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $unit = LevelUnit::Where('is_deleted',false)->get();
        return LevelUnitResources::collection($unit);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'              => 'required|min:1|max:255,|string|unique:level_units,name',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $unit = new LevelUnit();
        $unit->name            = $request->name;
        $unit->createdby       = Auth::user()->id;
        $unit->lastupdatedby   = Auth::user()->id;
        $unit->save();

        return response()->json([
            "success" => true,
            "LevelUnit" => $unit->id,
            "msg"   => "Created successfully"
        ], Response::HTTP_OK);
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
        $unit = LevelUnit::findorfail($request->levelunit);
        $validator = Validator::make($request->all(), [
            'name'              => 'required|min:1|max:255,|string|unique:level_units,name,'.$unit->id,
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        
        $unit->name            = $request->name;
        $unit->createdby       = Auth::user()->id;
        $unit->lastupdatedby   = Auth::user()->id;
        $unit->save();

        return response()->json([
            "success" => true,
            "LevelUnit" => $unit->id,
            "msg"   => "Update successfully"
        ], Response::HTTP_OK);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $unit = LevelUnit::findOrFail($request->levelunit);
            $unit->delete();
    
            return response()->json([
                "success" => true,
                "LevelUnit" => $unit->id,
                "msg"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "msg" => "LevelUnit not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e) {
            // Capturamos el error de restricción de clave foránea
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "msg" => "Cannot delete LevelUnit because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }
    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "msg" => "An error occurred while deleting the LevelUnit."
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
