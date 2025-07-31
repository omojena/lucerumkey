<?php

namespace App\Http\Controllers;

use App\Models\TargetActivity;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class TargetActivityController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        try {
            $targetActivity = TargetActivity::all();
            if($targetActivity->isEmpty()){
                return response()->json([
                    "success" => true,
                    "message" => "This model is empty"
                ],Response::HTTP_OK);
            }else{
                return $targetActivity;    
            }
        } catch (\Throwable $th) {
            throw $th;
        }        
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                'target_activity' => 'required|string'
            ]);

            if($validator->fails()){
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); 
            } else {
                $targetActivity = new TargetActivity();
                $targetActivity->target_activity = $request->target_activity;
                $targetActivity->save();

                return response()->json([
                    "success" => true,
                    "message" => "Target activity created successfully"
                ],Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    /**
     * Display the specified resource.
     */
    public function show(TargetActivity $targetActivity)
    {
        try {
            $targetActivity = TargetActivity::find($targetActivity);
            return $targetActivity;
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found"
            ],Response::HTTP_NOT_FOUND);
        } 
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $targetActivity = TargetActivity::findorfail($request->target_activity);
            $validator = Validator::make($request->all(), [
                'target_activity'   => ['required'],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 422: Entidad no procesable
            }else{
                $targetActivity->target_activity = $request->target_activity;
                $targetActivity->save();

                return response()->json([
                    "success" => true,
                    "message" => "Target Activity updated successfully"
                ], Response::HTTP_OK);       
            }
        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found"
            ], Response::HTTP_NOT_FOUND);

        } catch(Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $targetActivity = TargetActivity::Where('is_deleted', false)->findorfail($request->target_activity);
            $targetActivity->is_deleted = true;
            $targetActivity->deleted_at = Carbon::now();
            $targetActivity->save();

            return response()->json([
                "success"           => true,
                "TargetAnalysis"    => $targetActivity->id,
                "message"           => "Deleted successfully"
            ], Response::HTTP_OK);    

        } catch (\Throwable $th) {
            return $th;

        } catch(ModelNotFoundException  $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        }        
    }
}
