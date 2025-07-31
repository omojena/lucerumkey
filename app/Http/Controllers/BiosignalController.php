<?php

namespace App\Http\Controllers;

use App\Http\Resources\BiosignalResource;
use App\Models\Biosignal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class BiosignalController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $biosignal = Biosignal::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($biosignal->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return BiosignalResource::collection($biosignal); 
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255|unique:biosignals,name',                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $biosignal = new Biosignal();
                $biosignal->name            = $request->name;
                $biosignal->createdby       = Auth::user()->id;
                $biosignal->save();
        
                return response()->json([
                    "success" => true,
                    "biosignal" => $biosignal->id,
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
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            return BiosignalResource::collection(collect([$biosignal]));           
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
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|min:1|max:255|unique:biosignals,name,' .$biosignal->id,                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {                
                $biosignal->name            = $request->name;
                $biosignal->lastupdatedby   = Auth::user()->id;
                $biosignal->save();
        
                return response()->json([
                    "success" => true,
                    "biosignal" => $biosignal->id,
                    "message"   => "Updated successfully"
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
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            $biosignal->delete();

            return response()->json([
                "success" => true,
                "biosignal" => $biosignal->id,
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

    /**
     * Soft delete
     */
    public function destroy_soft_delete(Request $request)
    {
        try {
            $biosignal = Biosignal::Where('is_deleted',false)->where('id',$request->biosignal)->firstOrFail();
            $biosignal->is_deleted = true;
            $biosignal->deleted_at = Carbon::now();
            $biosignal->save();

            return response()->json([
                "success" => true,
                "biosignal" => $biosignal->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
}
