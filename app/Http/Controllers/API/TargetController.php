<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\Target;
use App\Http\Requests\StoreTargetRequest;
use App\Http\Requests\UpdateTargetRequest;
use App\Http\Resources\TargetResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TargetController extends Controller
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
        $target = Target::Where('ownercompany', $this->idusercompany)->get();
        if ($target->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return TargetResource::collection($target);
        }
        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $target = new Target();
        $target->name            = $request->name;
        $target->accession       = $request->accession;
        $target->targetclass_id  = $request->targetclassid;
        $target->swissprotid     = $request->swissprotid;
        $target->organism        = $request->organism;
        $target->gene            = $request->gene;
        $target->createdby       = Auth::user()->id;
        $target->ownercompany    = $request->ownercompany;
        $target->lastupdatedby   = Auth::user()->id;
        $target->save();

        return response()->json([
            "success" => true,
            "targetclass" => $target->target->id,
            "msg"   => "Created successfully"
        ], 201);
        
    }

    /**
     * Display the specified resource.
     */
    public function show(Target $target)
    {
        $target = Target::Where('ownercompany', $this->idusercompany)->Where('id',$target->id)->get();
        if ($target->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return TargetResource::collection($target);
        }
    }

    

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $target = Target::findorfail($request->target);
        if ($target->ownercompany == $this->idusercompany) 
        {
            $target->name               = $request->name;
            $target->accession          = $request->accession;
            $target->targetclass_id     = $request->targetclassid;
            $target->swissprotid        = $request->swissprotid;
            $target->organism           = $request->organism;
            $target->gene               = $request->gene;
            $target->lastupdatedby      = Auth::user()->id;
            $target->ownercompany       = $request->ownercompany;        
            $target->save();
    
            return response()->json([
                "success" => true,
                "targetclass" => $target->target->id,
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
        $target = Target::findorfail($request->target);
        $target->is_deleted       = true;
        $target->save();

        return response()->json([
            "success" => true,
            "targetclass" => $target->target->id,
            "msg"   => "Deleted successfully"
        ], 200);
    }
}
