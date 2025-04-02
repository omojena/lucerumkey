<?php

namespace App\Http\Controllers;

use App\Models\BrainSignalsDataType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class BrainSignalsDataTypeController extends Controller
{
    public function index()
    {
        $briansignals = BrainSignalsDataType::Where('is_deleted',false)->get();
        if ($briansignals->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return BrainSignalsDataType::collection($briansignals);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $briansignals = new BrainSignalsDataType();
                $briansignals->name            = $request->name;
                $briansignals->createdby       = Auth::user()->id;
                $briansignals->lastupdatedby   = Auth::user()->id;
                $briansignals->save();
        
                return response()->json([
                    "success" => true,
                    "datatype" => $briansignals->id,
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
            $briansignals = BrainSignalsDataType::find($request->briansignals);
            return BrainSignalsDataType::collection(collect([$briansignals]));           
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
            $briansignals = BrainSignalsDataType::findorfail($request->biosignal);
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|min:1|max:255',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                
                $briansignals->name            = $request->name;
                $briansignals->createdby       = Auth::user()->id;
                $briansignals->lastupdatedby   = Auth::user()->id;
                $briansignals->save();
        
                return response()->json([
                    "success" => true,
                    "datatype" => $briansignals->id,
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
            $briansignals = BrainSignalsDataType::findorfail($request->briansignals);
            $briansignals->is_deleted = true;
            $briansignals->deleted_at = Carbon::now();
            $briansignals->save();

            return response()->json([
                "success" => true,
                "datatype" => $briansignals->id,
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
