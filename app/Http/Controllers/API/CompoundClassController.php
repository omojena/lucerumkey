<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundClassResource;
use App\Models\CompoundClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompoundClassController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compound = CompoundClass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->get();

        if ($compound->isEmpty()) {
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            return CompoundClassResource::collection($compound);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|min:3|max:255',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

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
            "msg" => "Created Successfully"
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(CompoundClass $compoundclass)
    {
        $compound = CompoundClass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->where('id', $compoundclass->id)
            ->first();

        if (!$compound) {
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], 404);
        } else {
            return CompoundClassResource::collection(collect([$compound]));
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $compound = CompoundClass::findOrFail($request->compoundclass);

        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|min:3|max:255',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        if ($compound->ownercompany == Auth::user()->company_id) {
            $compound->name             = $request->name;
            $compound->uid              = Hash::make($request->name);
            $compound->lastupdatedby    = Auth::user()->id;
            $compound->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $compound->save();

            return response()->json([
                "success" => true,
                "compound" => $compound->id,
                "msg" => "Update Successfully"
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
        $compound = CompoundClass::findOrFail($request->compoundClass);
        $compound->is_deleted = true;
        $compound->save();

        return response()->json([
            "success" => true,
            "compound" => $compound->id,
            "msg" => "Deleted Successfully"
        ]);
    }
}
