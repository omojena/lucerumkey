<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\EfectonSleepResource;
use App\Models\EffectonSleep;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class EffectonSleepController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $effectonSleep = EffectonSleep::Where('is_deleted',false)->get();
        return EfectonSleepResource::collection($effectonSleep);
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'  => 'required|unique:effecton_sleeps,name'
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        
        $effectonSleep = new EffectonSleep();
        $effectonSleep->name            = $request->name;
        $effectonSleep->createdby       = Auth::user()->id;
        $effectonSleep->lastupdatedby   = Auth::user()->id;
        $effectonSleep->save();

        return response()->json([
            "success" => true,
            "effectonSleep" => $effectonSleep->id,
            "msg" => "Created successfully"
        ] , 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $effectonSleep = EffectonSleep::Where('is_deleted',false)->Where('id',$request->effectionsleep)->first();
        if (!$effectonSleep) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return EfectonSleepResource::collection(collect([$effectonSleep]));
        }
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $effectonSleep = EffectonSleep::findorfail($request->effectionsleep);
        $validator = Validator::make($request->all(), [
            'name'  => 'required|unique:effecton_sleeps,name'.$effectonSleep->id,
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }

        $effectonSleep->name            = $request->name;
        $effectonSleep->lastupdatedby   = Auth::user()->id;
        $effectonSleep->save();

        return response()->json([
            "success" => true,
            "effectonSleep" => $effectonSleep->id,
            "msg" => "Update successfully"
        ] , 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $effectonSleep = EffectonSleep::findorfail($request->effectionsleep);
        $effectonSleep->is_deleted = true;
        $effectonSleep->deleted_at = Carbon::now();
        $effectonSleep->save();

        return response()->json([
            "success" => true,
            "effectonSleep" => $effectonSleep,
            "msg" => "Delete successfully"
        ] , 200);
    }
}
