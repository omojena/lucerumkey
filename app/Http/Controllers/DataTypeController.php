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

class DataTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $datatype = DataType::Where('is_deleted',false)->get();
        if ($datatype->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return AnalysisTypeResource::collection($datatype);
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
                $datatype = new DataType();
                $datatype->name            = $request->name;
                $datatype->createdby       = Auth::user()->id;
                $datatype->lastupdatedby   = Auth::user()->id;
                //$datatype->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $datatype->save();
        
                return response()->json([
                    "success" => true,
                    "DataType" => $datatype->id,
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
            $datatype = DataType::find($datatype);
            return AnalysisTypeResource::collection(collect($datatype));   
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
            $datatype = DataType::findorfail($request->datatype);
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:data_types,name,'. $datatype->id,                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $datatype->name            = $request->name;
                $datatype->createdby       = Auth::user()->id;
                $datatype->lastupdatedby   = Auth::user()->id;
                //$datatype->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $datatype->save();
        
                return response()->json([
                    "success" => true,
                    "DataType" => $datatype->id,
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
            $datatype = DataType::findorfail($request->datatype);
            $datatype->is_deleted = true;
            $datatype->deleted_at = Carbon::now();

            $datatype->save();

            return response()->json([
                "success" => true,
                "Analysis Type" => $datatype->id,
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
