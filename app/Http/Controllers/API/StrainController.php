<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\StrainResource;
use App\Models\Strain;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StrainController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $strain = Strain::Where('is_deleted',false)->get();
        return StrainResource::collection($strain);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|min:1|unique:strains,name',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $strain = new Strain();
        $strain->name           = $request->name;
        $strain->createdby      = Auth::user()->id;
        $strain->lastupdatedby  = Auth::user()->id;
        $strain->save();

            return response()->json([
                "success" => true,
                "strain" => $strain->id,
                "msg"   => "Created successfully"
            ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Strain $strain)
    {
        $strain = Strain::Where('is_deleted',false)->Where('id',$strain->id)->first();

        if (!$strain) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return StrainResource::collection(collect([$strain]));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $strain = Strain::findorfail($request->strain);
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|min:1|unique:strains,name'.$strain->id,
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }

        $strain->name           = $request->name;
        $strain->lastupdatedby  = Auth::user()->id;
        $strain->save();

            return response()->json([
                "success" => true,
                "strain" => $strain->id,
                "msg"   => "Update successfully"
            ], Response::HTTP_OK);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            DB::beginTransaction();
            $strain = Strain::findorfail($request->strain);
            $strain->delete();

            DB::commit();
            return response()->json([
                "success" => true,
                "strain" => $strain->id,
                "msg"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                "success" => false,
                "msg" => "Strain not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e) {
            DB::rollBack();
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "msg" => "Cannot delete Strain because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "msg" => "An error occurred while deleting the Strain."
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
