<?php

namespace App\Http\Controllers;

use App\Models\DataCollectionFacility;
use App\Http\Resources\DataCollectionResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class DataCollectionFacilityController extends Controller
{

    public function index()
    {
        $datacollection = DataCollectionFacility::Where('is_deleted',false)->get();
        if ($datacollection->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return DataCollectionResource::collection($datacollection);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'   => 'required|string|min:1|max:255',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $datacollection = new DataCollectionFacility();
                $datacollection->name            = $request->name;
                $datacollection->createdby       = Auth::user()->id;
                $datacollection->lastupdatedby   = Auth::user()->id;
                $datacollection->save();
        
                return response()->json([
                    "success" => true,
                    "datatype" => $datacollection->id,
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
    public function show(Request $request)
    {
        try {
            $datacollection = DataCollectionFacility::find($request->datacollection);
                return DataCollectionResource::collection(collect([$datacollection]));           
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th) {
            throw $th;
        } 
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $datacollection = DataCollectionFacility::findorfail($request->datacollection);
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|min:1|max:255',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                
                $datacollection->name            = $request->name;
                $datacollection->createdby       = Auth::user()->id;
                $datacollection->lastupdatedby   = Auth::user()->id;
                $datacollection->save();
        
                return response()->json([
                    "success" => true,
                    "datatype" => $datacollection->id,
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
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $datacollection = DataCollectionFacility::findorfail($request->datacollection);
            $datacollection->is_deleted = true;
            $datacollection->deleted_at = Carbon::now();
            $datacollection->save();

            return response()->json([
                "success" => true,
                "datatype" => $datacollection->id,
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
