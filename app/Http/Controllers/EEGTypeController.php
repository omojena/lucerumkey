<?php

namespace App\Http\Controllers;

use App\Models\EEGType;
use App\Http\Requests\StoreEEGTypeRequest;
use App\Http\Requests\UpdateEEGTypeRequest;
use App\Http\Resources\EEGTypeResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class EEGTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $eEGType = EEGType::where('is_deleted',false)->get();
        if ($eEGType->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => "This model is empty "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return EEGTypeResource::collection($eEGType);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $eEGType = new EEGType();
                $eEGType->name          = $request->name;
                $eEGType->createdby     = Auth::user()->id;
                $eEGType->lastupdatedby = Auth::user()->id;
                $eEGType->save();
        
                return response()->json([
                    "success" => true,
                    "eEGType" => $eEGType->id,
                    "message" => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }

    /**
     * Display the specified resource.
     */
    public function show(EEGType $eegtype)
    {
        try {
            $eEGType = EEGType::Where('is_deleted',false)->Where('id',$eegtype->id)->first();    
            // El registro no está vacío, devolver los recursos
            return EEGTypeResource::collection(collect([$eEGType]));
            
        } catch (\Throwable $th) {
            throw $th;

        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $eEGType = EEGType::findorfail($request->eegtype);
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else {
                $eEGType->name = $request->name;
                $eEGType->createdby = Auth::user()->id;
                $eEGType->lastupdatedby = Auth::user()->id;
                $eEGType->save();

                return response()->json([
                    "success" => true,
                    "eEGType" => $eEGType->id,
                    "msg" => "Update successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $eEGType = EEGType::findorfail($request->eegtype);
            $eEGType->is_deleted = true;
            $eEGType->deleted_at = Carbon::now();
            $eEGType->save();

            return response()->json([
                "success" => true,
                "eEGType" => $eEGType->id,
                "msg" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
