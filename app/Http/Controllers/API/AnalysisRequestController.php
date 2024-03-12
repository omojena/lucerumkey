<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnalysisequestResource;
use App\Models\AnalysisRequest;
use App\Models\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AnalysisRequestController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    { 
        $analysis = AnalysisRequest::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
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
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'studyversion'      => 'required|integer',
            'configuration'     => 'required|string',
            'invalid'           => 'nullable|boolean',
            'notes'             => 'nullable|string',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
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
        $analysis->configuration        = $request->configuration;
        $analysis->invalid              = $request->has('invalid') ? $request->invalid : false;
        $analysis->notes                = $request->notes;
        $analysis->createdby            = Auth::user()->id;
        $analysis->ownercompany         = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $analysis->lastupdatedby        = Auth::user()->id;
        $analysis->save();

        return response()->json([
            "success" => true,
            "AnalysisRequestid" => $analysis->id,
            "msg" => "AnalysisRequest created correctly"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(AnalysisRequest $analysisrequest)
    {
        $analysis = AnalysisRequest::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->where('id', $analysisrequest->id)
            ->first();

        if (!$analysis) {
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], 404);
        } else {
            return AnalysisequestResource::collection(collect([$analysis]));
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
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'studyversion'      => 'required|integer',
            'configuration'     => 'required|string',
            'invalid'           => 'nullable|boolean',
            'notes'             => 'nullable|string',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        if ($analysis->ownercompany != Auth::user()->company_id) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);
        } elseif ($study->locked == false || ($study->locked == true && $study->lockedby == Auth::user()->id)) {
            $analysis->study_id         = $request->studyid;
            $analysis->studyversion     = $request->studyversion;
            $analysis->configuration    = $request->configuration;
            $analysis->invalid          = $request->has('invalid') ? $request->invalid : false;
            $analysis->notes            = $request->notes;
            $analysis->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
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
                    ->Where('ownercompany', Auth::user()->company_id)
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
                    ->Where('ownercompany', Auth::user()->company_id)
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
