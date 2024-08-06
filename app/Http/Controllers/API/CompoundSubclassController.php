<?php

namespace App\Http\Controllers\API;


use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundSubClassResource;
use App\Models\CompoundSubclass;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompoundSubclassController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compoundSubclass = CompoundSubclass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->get();

        if ($compoundSubclass->isEmpty()) {
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            return CompoundSubClassResource::collection($compoundSubclass);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|min:3|max:255',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        $compoundSubclass = new CompoundSubclass();
        $compoundSubclass->name             = $request->name;
        $compoundSubclass->uid              = Hash::make($request->name);
        $compoundSubclass->createdby        = Auth::user()->id;
        $compoundSubclass->lastupdatedby    = Auth::user()->id;
        $compoundSubclass->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $compoundSubclass->save();

        return response()->json([
            "success" => true,
            "compoundSubclassid" => $compoundSubclass->id,
            "msg" => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $compoundSubclass = CompoundSubclass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->where('id', $request->compoundsubclass)
            ->first();

        if (!$compoundSubclass) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            return CompoundSubClassResource::collection(collect([$compoundSubclass]));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $compoundSubclass = CompoundSubclass::findOrFail($request->compoundsubclass);

        $validator = Validator::make($request->all(), [
            'name'          => 'required|min:3|max:255',            
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],          
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        if ($compoundSubclass->ownercompany == Auth::user()->company_id) {
            $compoundSubclass->name             = $request->name;
            $compoundSubclass->uid              = Hash::make($request->name);
            $compoundSubclass->lastupdatedby    = Auth::user()->id;
            $compoundSubclass->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $compoundSubclass->save();

            return response()->json([
                "success" => true,
                "compoundSubclassid" => $compoundSubclass->id,
                "msg" => "Update successfully"
            ], 200);
        } else {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $compoundSubclass = CompoundSubclass::findOrFail($request->compoundsubclass);
        $compoundSubclass->is_deleted = true;
        $compoundSubclass->deleted_at = Carbon::now();
        $compoundSubclass->save();

        return response()->json([
            "success" => true,
            "compound" => $compoundSubclass->id,
            "msg" => "Deleted successfully"
        ], 200);
    }
}
