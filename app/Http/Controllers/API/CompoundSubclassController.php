<?php

namespace App\Http\Controllers\API;


use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundSubClassResource;
use App\Models\CompoundSubclass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CompoundSubclassController extends Controller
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
        $compoundSubclass = CompoundSubclass::Where('ownercompany', $this->idusercompany)->get();
        if ($compoundSubclass->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return CompoundSubClassResource::collection($compoundSubclass);
        }
    
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $compoundSubclass = new CompoundSubclass();
        $compoundSubclass->name             = $request->name;
        $compoundSubclass->uid              = Hash::make($request->name);
        $compoundSubclass->createdby        = Auth::user()->id;
        $compoundSubclass->lastupdatedby    = Auth::user()->id;
        $compoundSubclass->ownercompany     = $request->ownercompany;
        $compoundSubclass->save();

        return response()->json([
            "success"   => true,
            "compound"  => $compoundSubclass->id,
            "msg"       => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $compoundSubclass = CompoundSubclass::Where('ownercompany', $this->idusercompany)->Where('id',$request->compoundsubclass)->get();
        if ($compoundSubclass->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return CompoundSubClassResource::collection($compoundSubclass);
        }
        
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $compoundSubclass = CompoundSubclass::findorfail($request->compoundsubclass);
        if ($compoundSubclass->ownercompany == $this->idusercompany) {
            $compoundSubclass->name             = $request->name;
            $compoundSubclass->uid              = Hash::make($request->name);
            $compoundSubclass->lastupdatedby    = Auth::user()->id;
            $compoundSubclass->ownercompany     = $request->ownercompany;
            $compoundSubclass->save();

            return response()->json([
                "success"   => true,
                "compound"  => $compoundSubclass->id,
                "msg"       => "Update successfully"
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
        $compoundSubclass = CompoundSubclass::findorfail($request->compoundsubclass);
        $compoundSubclass->is_deleted = true;
        $compoundSubclass->save();

        return response()->json([
            "success"   => true,
            "compound"  => $compoundSubclass->id,
            "msg"       => "Deleted successfully"
        ], 200);
    }
}
