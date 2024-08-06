<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\Target;
use App\Http\Requests\StoreTargetRequest;
use App\Http\Requests\UpdateTargetRequest;
use App\Http\Resources\TargetResource;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TargetController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $target = Target::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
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
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255|min:3|unique:targets,name',
            'accession'     => 'required',
            'targetclassid' => 'required',
            'swissprotid'   => 'required',
            'organism'      => 'required',
            'gene'          => 'required',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        
        $target = new Target();
        $target->name            = $request->name;
        $target->accession       = $request->accession;
        $target->targetclass_id  = $request->targetclassid;
        $target->swissprotid     = $request->swissprotid;
        $target->organism        = $request->organism;
        $target->gene            = $request->gene;
        $target->createdby       = Auth::user()->id;
        $target->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $target->lastupdatedby   = Auth::user()->id;
        $target->save();

        return response()->json([
            "success" => true,
            "targetclass" => $target->target->id,
            "msg"   => "Created successfully"
        ], Response::HTTP_CREATED);
        
    }

    /**
     * Display the specified resource.
     */
    public function show(Target $target)
    {
        $target = Target::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$target->id)->first();
        if (!$target) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return TargetResource::collection(collect([$target]));
        }
    }

    

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $target = Target::findorfail($request->target);
        $validator = Validator::make($request->all(), [
            'name'          => 'required|string|max:255|min:3|unique:targets,name'.$target->id,
            'accession'     => 'required',
            'targetclassid' => 'required',
            'swissprotid'   => 'required|unique:targets,swissprotid'.$target->id,
            'organism'      => 'required',
            'gene'          => 'required',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        if ($target->ownercompany == Auth::user()->company_id) 
        {
            $target->name               = $request->name;
            $target->accession          = $request->accession;
            $target->targetclass_id     = $request->targetclassid;
            $target->swissprotid        = $request->swissprotid;
            $target->organism           = $request->organism;
            $target->gene               = $request->gene;
            $target->lastupdatedby      = Auth::user()->id;
            $target->ownercompany       = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;   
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
        $target->is_deleted = true;
        $target->deleted_at = Carbon::now();
        $target->save();

        return response()->json([
            "success" => true,
            "targetclass" => $target->target->id,
            "msg"   => "Deleted successfully"
        ], 200);
    }
}
