<?php


namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\SpecieResource;
use App\Models\Specie;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class SpecieController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $specie = Specie::Where('is_deleted',false)->get();
        return SpecieResource::collection($specie);
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|min:3',
            'description' => 'required|string|max:255|min:3',
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $specie =  new Specie();
        $specie->name           = $request->name;
        $specie->description    = $request->description;
        $specie->createdby      = Auth::user()->id;
        $specie->lastupdatedby  = Auth::user()->id;
        $specie->save();

        return response()->json([
            "success" => true,
            "specie" => $specie->id,
            "msg"   => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Specie $specie)
    {
        $specie = Specie::Where('is_deleted',false)->Where('id',$specie->id)->first();

        if (!$specie) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return SpecieResource::collection(collect([$specie]));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $specie =  Specie::findorfail($request->spacie);
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|min:3',
            'description' => 'required|string|max:255|min:3',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        
        $specie->name           = $request->name;
        $specie->description    = $request->description;
        $specie->lastupdatedby  = Auth::user()->id;
        $specie->save();

        return response()->json([
            "success" => true,
            "specie" => $specie->id,
            "msg"   => "Update successfully"
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $specie =  Specie::findorfail($request->spacie);
        $specie->is_deleted  = true;
        $specie->deleted_at = Carbon::now();
        $specie->save();

        return response()->json([
            "success" => true,
            "specie" => $specie->id,
            "msg"   => "Deleted successfully"
        ], 200);
    }
}
