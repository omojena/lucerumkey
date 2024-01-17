<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\TargetClassResource;
use App\Models\TargetClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TargetClassController extends Controller
{
    private $idusercompany;
    public function __construct()
    {
        $this->idusercompany = Auth::user()->company_id;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $targetClass = TargetClass::Where('ownercompany', $this->idusercompany)->get();
        if ($targetClass->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return TargetClassResource::collection($targetClass);
        }
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $targetClass = new TargetClass();
        $targetClass->name            = $request->name;
        $targetClass->createdby       = Auth::user()->id;
        $targetClass->lastupdatedby   = Auth::user()->id;
        $targetClass->ownercompany    = $request->ownercompany;
        $targetClass->save();

        return response()->json([
            "success" => true,
            "targetClass" => $targetClass->id,
            "msg"   => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TargetClass $targetclass)
    {
        $targetClass = TargetClass::Where('ownercompany', $this->idusercompany)->Where('id',$targetclass->id)->get();
        if ($targetClass->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return TargetClassResource::collection($targetClass);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $targetClass = TargetClass::findorfail($request->targetclass);
        if($targetClass->ownercompany == $this->idusercompany){
            $targetClass->name              = $request->name;
            $targetClass->lastupdatedby     = Auth::user()->id;
            $targetClass->ownercompany      = $request->ownercompany;
            $targetClass->save();

            return response()->json([
                "success" => true,
                "targetClass" => $targetClass->id,
                "msg"   => "Update successfully"
            ], 200);
        }else{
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
        $targetClass = TargetClass::findorfail($request->targetclass);
        $targetClass->is_deleted        = true;
        $targetClass->save();

        return response()->json([
            "success" => true,
            "targetClass" => $targetClass->id,
            "msg"   => "Deleted successfully"
        ], 200);
    }
}
