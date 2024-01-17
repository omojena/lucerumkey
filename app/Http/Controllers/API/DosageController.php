<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\DosageResources;
use App\Models\Dosage;
use App\Models\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DosageController extends Controller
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
        $dosage = Dosage::Where('ownercompany', $this->idusercompany)->with('DoseRoute')->get();
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
        }
        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'          => 'required|max:255,|string|unique:dosages,name',
            'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
            'routeid'       => ['required','integer',Rule::exists('dose_routes', 'id')],
            'compoundid'    => ['required','integer',Rule::exists('compounds', 'id')],
            'level'         => 'nullable',
            'levelunit'     => 'nullable',
            'createdby'     => ['required','integer',Rule::exists('users', 'id')],
            'ownercompany'  => ['required','integer',Rule::exists('companies', 'id')],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }else{
            $dosage = new Dosage();
            $dosage->name           = $request->name;
            $dosage->study_id       = $request->studyid;
            $dosage->route_id       = $request->routeid;
            $dosage->compound_id    = $request->compoundid;
            $dosage->level          = $request->level;
            $dosage->levelunit      = $request->levelunit;
            $dosage->createdby      = Auth::user()->id;
            $dosage->ownercompany   = $request->ownercompany;
            $dosage->lastupdatedby  = Auth::user()->id;
            $dosage->save();

            return response()->json([
                "success" => true,
                "dosage" => $dosage->id,
                "msg"   => "Created successfully"
            ], 201);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $dosage = Dosage::Where('ownercompany', $this->idusercompany)->Where('id',$request->dosage)->with('DoseRoute')->get();
        if ($dosage->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return DosageResources::collection($dosage);
        }
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $dosage = Dosage::findorfail($request->dosage);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'name'          => 'required|max:255,|string|unique:dosages,name,'.$dosage->id,
            'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
            'routeid'       => ['required','integer',Rule::exists('dose_routes', 'id')],
            'compoundid'    => ['required','integer',Rule::exists('compounds', 'id')],
            'level'         => 'nullable',
            'levelunit'     => 'nullable',
            'createdby'     => ['required','integer',Rule::exists('users', 'id')],
            'ownercompany'  => ['required','integer',Rule::exists('companies', 'id')],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        if ($study->ownercompany != $this->idusercompany) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);

        }elseif($study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){
            $dosage->name           = $request->name;            
            $dosage->study_id    = $request->studyid;
            $study->version++;            
            $dosage->route_id       = $request->routeid;
            $dosage->compound_id    = $request->compoundid;
            $dosage->level          = $request->level;
            $dosage->levelunit      = $request->levelunit;
            $dosage->lastupdatedby  = Auth::user()->id;
            $dosage->ownercompany   = $request->ownercompany;
            $study->save();
            $dosage->save();

            return response()->json([
                "success" => true,
                "dosage" => $dosage->id,
                "msg"   => "Update successfully"
            ] , 200);
        }else{
            return response()->json([
                "success" => false,
                "msg" => "This study not locked by this user."
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $dosage = Dosage::findorfail($request->dosage);
        $dosage->is_deleted       = true;
        $dosage->save();

        return response()->json([
            "success" => true,
            "dosage" => $dosage->id,
            "msg"   => "Deleted successfully"
        ] , 200);
    }
}
