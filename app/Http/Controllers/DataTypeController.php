<?php

namespace App\Http\Controllers;

use App\Models\DataType;
use App\Http\Resources\AnalysisTypeResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class DataTypeController extends Controller
{
    use PaginationTrait;
    
    /**
     * Display a listing of the resource.
     */ 
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $analysisType = DataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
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
                'name'            => 'required|string|min:1|max:255|unique:data_types,name',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $analysisType = new DataType();
                $analysisType->name            = $request->name;
                $analysisType->createdby       = Auth::user()->id;
                $analysisType->lastupdatedby   = Auth::user()->id;
                //$analysisType->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisType->save();
        
                return response()->json([
                    "success" => true,
                    "datatype" => $analysisType->id,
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
    public function show(DataType $datatype)
    {
        try {
            $analysisType = DataType::find($datatype->id);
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
            $analysisType = DataType::findorfail($request->datatype);
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:data_types,name,'. $analysisType->id,                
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
                    "datatype" => $analysisType->id,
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
            $analysisType = DataType::Where('is_deleted', false)->findorfail($request->datatype);
            $analysisType->is_deleted = true;
            $analysisType->deleted_at = Carbon::now();

            $analysisType->save();

            return response()->json([
                "success" => true,
                "datatype" => $analysisType->id,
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
