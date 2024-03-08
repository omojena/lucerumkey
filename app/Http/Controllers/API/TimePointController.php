<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\TimePointResource;
use App\Models\ExperimentalCondition;
use App\Models\Study;
use App\Models\TimePoint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TimePointController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index() 
    {
        $timePoint = TimePoint::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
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
            'name'              => [
                'required','string',
                'min:3','max:255',
                /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                no se puede repetir ese nombre*/
                Rule::unique('time_points')->where(function ($query) use ($request) {
                    return $query->where('study_id', $request->studyid);
                }),
            ],
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'index'             => [
                'required',
                'integer',
                Rule::unique('time_points')->where(function ($query) use ($request) {
                    return $query->where('study_id', $request->studyid);
                }),
            ],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }else{
            $timePoint = new TimePoint();
            $timePoint->name            = $request->name;
            $timePoint->index           = $request->index;
            $timePoint->study_id        = $request->studyid;
            $timePoint->ownercompany    = Auth::user()->id;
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
        $timePoint = TimePoint::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$timepoint->id)->first();
        if (!$timePoint) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection(collect([$timePoint]));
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
            'name'              => [
                'required','string',
                'min:3','max:255',
                /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                no se puede repetir ese nombre*/
                Rule::unique('time_points')->where(function ($query) use ($request) {
                    return $query->where('study_id', $request->studyid);
                }),
            ],
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'index'             => [
                'required',
                'integer',
                Rule::unique('time_points')->where(function ($query) use ($request) {
                    return $query->where('study_id', $request->studyid);
                }),
            ],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        
        if ($study->ownercompany != Auth::user()->company_id) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);

        }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){   
            $timePoint->name            = $request->name;
            $timePoint->index           = $request->index;
            $timePoint->study_id        = $request->studyid;
            $study->version++;
            $timePoint->ownercompany    = Auth::user()->id;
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

        $experimentals = ExperimentalCondition::where('timepoint_id',$request->timepoint)->get();
        foreach($experimentals as $experimental){
            $experimental->is_deleted = true;
            $experimental->save();
        }

        return response()->json([
            "id"  => $timePoint->id,
        ], 200);
    }

    public function getBy_StudyId(Request $request){
        $timePoint = TimePoint::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->get();
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['mensaje' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        } 
    }

    public function getAll_StudyId(){
        $timePoint = TimePoint::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->get();
        if ($timePoint->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['mensaje' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return TimePointResource::collection($timePoint);
        }
    }

    /**
     * Obtener el TimePoint por id de studio siempre que sea falso el manual subject 
     */
    public function TimepointByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json(['mensaje' => 'Not Found']);
        }

        if ($study->manualsubjects) {
            return response()->json(['mensaje' => 'This studio has the subjects manual in true']);
        }

        $timePoints = TimePoint::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $request->studyid)
                    ->get();

        if ($timePoints->isEmpty()) {
            return response()->json(['mensaje' => 'This user does not have an associated company.']);
        }

        return TimePointResource::collection($timePoints);
    }
}
