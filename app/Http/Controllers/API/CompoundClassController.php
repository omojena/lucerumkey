<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundClassResource;
use App\Models\CompoundClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CompoundClassController extends Controller
{
    private  $idusercompany;
    public function __construct()
    {
        $this->idusercompany = Auth::user()->company_id;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compound = CompoundClass::Where('ownercompany', $this->idusercompany)->get();
        if ($compound->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return CompoundClassResource::collection($compound); 
        }

        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $compound = new CompoundClass();
        $compound->name             = $request->name;
        $compound->uid              = Hash::make($request->name);
        $compound->createdby        = Auth::user()->id;   
        $compound->lastupdatedby    = Auth::user()->id; 
        $compound->ownercompany     = $request->ownercompany;             
        $compound->save();

        return response()->json([
            "success" => true,
            "compound" => $compound->id,
            "msg"       => "Created Successfully"
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(CompoundClass $compoundclass)
    {
        $compound = CompoundClass::Where('ownercompany', $this->idusercompany)->Where('id',$compoundclass->id)->get();
        if ($compound->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return CompoundClassResource::collection($compound); 
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $compound = CompoundClass::findorfail($request->compoundClass);
        if ($compound->ownercompany == $this->idusercompany)
        {
            $compound->name             = $request->name;
            $compound->uid              = Hash::make($request->name);    
            $compound->lastupdatedby    = Auth::user()->id; 
            $compound->ownercompany     = $request->ownercompany;                     
            $compound->save();

            return response()->json([
                "success" => true,
                "compound" => $compound->id,
                "msg"       => "Update Successfully"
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
        $compound = CompoundClass::findorfail($request->compoundClass);
        $compound->is_deleted = true;
        $compound->save();

        return response()->json([
            "success" => true,
            "compound" => $compound->id,
            "msg"       => "Deleted Successfully"
        ]);
    }
}
