<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;

use App\Models\StudyDesign;
use App\Http\Requests\StoreStudyDesignRequest;
use App\Http\Requests\UpdateStudyDesignRequest;
use App\Http\Resources\StudyDesignResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StudyDesignController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $design = StudyDesign::Where('is_deleted',false)->get();
        if ($design->isEmpty()){
            return response()->json([
                'success' => false,
                'message' => 'This model is empty'
            ], Response::HTTP_OK);
        } else {
            return StudyDesignResource::collection($design);
        }
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3|unique:study_designs,name',
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $design = new StudyDesign();
                $design->name             = $request->name;
                $design->createdby        = Auth::user()->id;
                $design->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $design->lastupdatedby    = Auth::user()->id;
                $design->save();
    
                return response()->json([
                    "success" => true,
                    "Study Design" => $design->id,
                    "msg" => "Study Design created correctly"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try {
            $design = StudyDesign::Where('is_deleted',false)->findorfail($request->studydesign)->first();    
            return StudyDesignResource::collection(collect([$design]));
            
        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $design = StudyDesign::findorfail($request->studydesign);
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|max:255|min:3|unique:study_designs,name'. $design->id,
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        } else {
            $design->name             = $request->name;
            $design->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $design->lastupdatedby    = Auth::user()->id;
            $design->save();

            return response()->json([
                "success" => true,
                "Study Design" => $design->id,
                "message" => "Study Design Updated correctly"
            ], Response::HTTP_OK);
        }

        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $design = StudyDesign::findorfail($request->studydesign);
            $design->is_deleted = true;
            $design->deleted_at = Carbon::now();
            $design->save();

            // Actualizar los registros Study relacionados
            $this->deleteStudyCascade('design_id', $design->id);

            return response()->json([
                "success" => true,
                "Study Design" => $design->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);    
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }          
    }
}
