<?php

namespace App\Http\Controllers;

use App\Models\AnalysisType;
use App\Http\Resources\AnalysisTypeResource;
use App\Models\Analysis;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AnalysisTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $analysisType = AnalysisType::all();
        if ($analysisType->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return AnalysisTypeResource::collection($analysisType);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:analysis_types,name,',
                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $analysisType = new AnalysisType();
                $analysisType->name            = $request->name;
                $analysisType->createdby       = Auth::user()->id;
                $analysisType->lastupdatedby   = Auth::user()->id;
                //$analysisType->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisType->save();
        
                return response()->json([
                    "success" => true,
                    "Analysis type" => $analysisType->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(AnalysisType $analysisType)
    {
        try {
            $analysisType = AnalysisType::find($analysisType);
            return AnalysisTypeResource::collection(collect([$analysisType]));    
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }        
    

    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $analysisType = AnalysisType::findorfail($request->analysisType);
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:analysis_types,name,'. $analysisType->id,
                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $analysisType->name            = $request->name;
                $analysisType->createdby       = Auth::user()->id;
                $analysisType->lastupdatedby   = Auth::user()->id;
                //$analysisType->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisType->save();
        
                return response()->json([
                    "success" => true,
                    "Analysis type" => $analysisType->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $analysisType = AnalysisType::findorfail($request->analysisType);
            $analysisType->is_deleted = true;
            $analysisType->deleted_at = Carbon::now();

            $analysisType->save();

            return response()->json([
                "success" => true,
                "Analysis Type" => $analysisType->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }  
    }
}
