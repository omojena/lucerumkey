<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\TimePointResource;
use App\Models\Study;
use App\Models\TimePoint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TimePointController extends Controller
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
        $timePoint = TimePoint::Where('ownercompany', $this->idusercompany)->get();
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        }
        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'              => 'required|min:3|max:255,|string|unique:time_points,name',
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'createdby'         => ['nullable','integer',Rule::exists('users', 'id')],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }else{
            $timePoint = new TimePoint();
            $timePoint->name            = $request->name;
            $timePoint->study_id        = $request->studyid;
            $timePoint->ownercompany    = $request->ownercompany;
            $timePoint->createdby       = Auth::user()->id;
            $timePoint->lastupdatedby   = Auth::user()->id;
            $timePoint->save();

            return response()->json([
                "success"   => true,
                "id"        => $timePoint->id,
                "msg"       => "Created successfully"
            ], 201);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(TimePoint $timepoint)
    {
        $timePoint = TimePoint::Where('ownercompany', $this->idusercompany)->Where('id',$timepoint->id)->get();
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        }
    }

    

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $timePoint = TimePoint::findorfail($request->timepoint);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'name'              => 'required|min:3|max:255,|string|unique:time_points,name,'.$timePoint->id,
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'lastupdatedby'     => ['nullable','integer',Rule::exists('users', 'id')],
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

        }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){   
            $timePoint->name            = $request->name;
            $timePoint->study_id        = $request->studyid;
            $study->version++;
            $timePoint->ownercompany    = $request->ownercompany;
            $timePoint->lastupdatedby   = Auth::user()->id;
            $timePoint->save();
            $study->save();

            return response()->json([
                "success"   => true,
                "id"        => $timePoint->id,
                "msg"       => "Updated successfully"
            ], 200);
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
        $timePoint = TimePoint::findorfail($request->timepoint);
        $timePoint->is_deleted = true;
        $timePoint->save();

        return response()->json([
            "id"        => $timePoint->id,
        ], 200);
    }
}
