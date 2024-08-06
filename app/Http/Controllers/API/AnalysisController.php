<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;

use App\Models\Analysis;
use App\Http\Requests\StoreAnalysisRequest;
use App\Http\Requests\UpdateAnalysisRequest;
use App\Http\Resources\AnalysisResource;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AnalysisController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $analysis = Analysis::Where('is_deleted',false)->get();
        if($analysis->isEmpty()){
            return response()->json([
                "success" => false,
                "message" => "This model is empty"
            ], Response::HTTP_OK);
        }else{
            return AnalysisResource::collection($analysis);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'requestid'    => ['required','integer',Rule::exists('analysis_requests', 'id')],
            'state'        => 'required|in:"Empty"',
            'ownercompany' => ['nullable','integer',Rule::exists('companies', 'id')],

        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }        
        $analysis = new Analysis();
        $analysis->request_id       = $request->requestid;
        $analysis->state            = $request->state;
        $analysis->createdby        = Auth::user()->id;
        $analysis->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $analysis->lastupdatedby    = Auth::user()->id;
        $analysis->save();

        return response()->json([
            "success" => true,
            "Analysisid" => $analysis->id,
            "message" => "Analysis created correctly"
        ], Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $analysis = Analysis::Where('is_deleted',false)->findorfail($request->analysi)->get();
        if($analysis->isEmpty()){
            return response()->json([
                "success" => false,
                "message" => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        }else{
            return AnalysisResource::collection($analysis);
        }        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $analysis = Analysis::findorfail($request->analysi);

        $validator = Validator::make($request->all(), [
            'requestid'    => ['required','integer',Rule::exists('analysis_requests', 'id')],
            'state'        => 'required|in:"Empty"',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        $analysis->request_id       = $request->requestid;
        $analysis->state            = $request->state;
        $analysis->createdby        = Auth::user()->id;
        $analysis->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $analysis->lastupdatedby    = Auth::user()->id;
        $analysis->save();

        return response()->json([
            "success" => true,
            "Analysisid" => $analysis->id,
            "message" => "Analysis updated correctly"
        ], Response::HTTP_OK);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $analysis = Analysis::findorfail($request->analysi);
        $analysis->is_deleted        = true;
        $analysis->deleted_at = Carbon::now();
        $analysis->save();

        return response()->json([
            "success" => true,
            "Analysisid" => $analysis->id,
            "message"   => "Deleted successfully"
        ], Response::HTTP_OK);
    }
}
