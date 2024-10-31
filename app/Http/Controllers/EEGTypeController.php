<?php

namespace App\Http\Controllers;

use App\Models\EEGType;
use App\Http\Requests\StoreEEGTypeRequest;
use App\Http\Requests\UpdateEEGTypeRequest;
use App\Http\Resources\EEGTypeResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class EEGTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $eEGType = EEGType::where('is_deleted',false)->get();
        if (!$eEGType) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return EEGTypeResource::collection($eEGType);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255|min:3',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $eEGType = new EEGType();
        $eEGType->name          = $request->name;
        $eEGType->createdby     = Auth::user()->id;
        $eEGType->lastupdatedby = Auth::user()->id;
        $eEGType->save();

        return response()->json([
            "success" => true,
            "eEGType" => $eEGType->id,
            "msg" => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(EEGType $eegtype)
    {
        try {
            $eEGType = EEGType::Where('is_deleted',false)->Where('id',$eegtype->id)->first();    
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
        $eEGType = EEGType::findorfail($request->eegtype);
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255|min:3',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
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
            ], 201);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $eEGType = EEGType::findorfail($request->eegtype);
        $eEGType->is_deleted = true;
        $eEGType->deleted_at = Carbon::now();
        $eEGType->save();

        return response()->json([
            "success" => true,
            "eEGType" => $eEGType->id,
            "msg" => "Deleted successfully"
        ], 200);
    }
}
