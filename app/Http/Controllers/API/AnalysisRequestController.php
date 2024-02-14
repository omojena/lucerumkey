<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnalysisequestResource;
use App\Models\AnalysisRequest;
use App\Models\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AnalysisRequestController extends Controller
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
        $analysis = AnalysisRequest::where('is_deleted', false)
            ->where('ownercompany', $this->idusercompany)
            ->get();

        if ($analysis->isEmpty()) {
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            return AnalysisequestResource::collection($analysis);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'studyid'           => 'required',
            'studyversion'      => 'required',
            'countryoforigin'   => 'required',
            'invalid'           => 'required',
            'notes'             => 'required',
            'ownercompany'      => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }
        
        $analysis = new AnalysisRequest();
        $analysis->study_id             = $request->studyid;
        $analysis->studyversion         = $request->studyversion;
        $analysis->countryoforigin      = $request->countryoforigin;
        $analysis->invalid              = $request->invalid;
        $analysis->notes                = $request->notes;
        $analysis->createdby            = Auth::user()->id;
        $analysis->ownercompany         = $request->ownercompany;
        $analysis->lastupdatedby        = Auth::user()->id;
        $analysis->save();

        return response()->json([
            "success" => true,
            "AnalysisRequest" => $analysis->id,
            "msg" => "AnalysisRequest created correctly"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $analysis = AnalysisRequest::where('is_deleted', false)
            ->where('ownercompany', $this->idusercompany)
            ->where('id', $request->analysisrequest)
            ->get();

        if ($analysis->isEmpty()) {
            $mensaje = 'This user does not have an associated company';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            return AnalysisequestResource::collection($analysis);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $analysis = AnalysisRequest::findOrFail($request->analysisrequest);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'studyid'           => 'required',
            'studyversion'      => 'required',
            'countryoforigin'   => 'required',
            'invalid'           => 'required',
            'notes'             => 'required',
            'ownercompany'      => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        if ($analysis->ownercompany != $this->idusercompany) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);
        } elseif ($study->locked == false || ($study->locked == true && $study->lockedby == Auth::user()->id)) {
            $analysis->study_id         = $request->studyid;
            $analysis->studyversion     = $request->studyversion;
            $analysis->countryoforigin  = $request->countryoforigin;
            $analysis->invalid          = $request->invalid;
            $analysis->notes            = $request->notes;
            $analysis->ownercompany     = $request->ownercompany;
            $analysis->lastupdatedby    = Auth::user()->id;
            $analysis->save();

            return response()->json([
                "success" => true,
                "AnalysisRequest" => $analysis->id,
                "msg" => "AnalysisRequest updated correctly"
            ], 200);
        } else{
            return response()->json([
                "success" => false,
                "msg" => "This study is not locked by this user."
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $analysis = AnalysisRequest::findOrFail($request->analysisrequest);
        $analysis->is_deleted = true;
        $analysis->save();

        return response()->json([
            "success" => true,
            "AnalysisRequest" => $analysis->id,
            "msg" => "Deleted successfully"
        ], 200);
    }

    public function getBy_StudyId(Request $request){
        $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->Where('ownercompany', $this->idusercompany)
                    ->where('study_id',$request->studyid)
                    ->get();
        if ($analysis->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return AnalysisequestResource::collection($analysis);
        } 
    }

    public function getAll_StudyId(){
        $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->Where('ownercompany', $this->idusercompany)
                    ->whereNotNull('study_id')
                    ->get();
        if ($analysis->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return AnalysisequestResource::collection($analysis);
        }
    }
}
