<?php

namespace App\Http\Controllers;

use App\Http\Resources\BrainSignalsDataTypeResource;
use App\Models\BrainSignalsDataType;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class BrainSignalsDataTypeController extends Controller
{
    use PaginationTrait;
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $briansignals = BrainSignalsDataType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($briansignals->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_BAD_REQUEST);
        } else{
            return BrainSignalsDataTypeResource::collection($briansignals);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'            => 'required|string|min:1|max:255||unique:brain_signals_data_types,name',
                'studytypeid'     => ['required','array',Rule::exists('study_types','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $briansignals = new BrainSignalsDataType();
                $briansignals->name            = $request->name;
                $briansignals->study_type_id   = $request->studytypeid;
                $briansignals->createdby       = Auth::user()->id;
                $briansignals->lastupdatedby   = Auth::user()->id;
                $briansignals->save();
        
                return response()->json([
                    "success" => true,
                    "BrainSignalsDataType" => $briansignals->id,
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
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();
            return BrainSignalsDataTypeResource::collection(collect([$briansignals]));           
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
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();

            $validator = Validator::make($request->all(), [
                'name'         => 'required|string|min:1|max:255|unique:brain_signals_data_types,name,' . $briansignals->id,
                'studytypeid'  => ['nullable',Rule::exists('study_types','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                
                $briansignals->name            = $request->name;
                $briansignals->study_type_id   = $request->studytypeid;
                $briansignals->createdby       = Auth::user()->id;
                $briansignals->lastupdatedby   = Auth::user()->id;
                $briansignals->save(); 
        
                return response()->json([
                    "success" => true,
                    "BrainSignalsDataType" => $briansignals->id,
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
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();
            $briansignals->delete();

            return response()->json([
                "success" => true,
                "BrainSignalsDataType" => $briansignals->id,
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
    /**Soft Delete */
    public function destroy_soft_delete(Request $request)
    {
        try {
            $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('id',$request->brain_signals_data_type)->firstOrFail();
            $briansignals->is_deleted = true;
            $briansignals->deleted_at = Carbon::now();
            $briansignals->save();

            return response()->json([
                "success" => true,
                "BrainSignalsDataType" => $briansignals->id,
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
     * Get Brain Signals Data Type by StudyTypeId
     */
    public function GetBrainByStudyType($id){
        try {

            $validator = Validator::make(['id' => $id], [
                'id'  => ['nullable','integer',Rule::exists('study_types','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $briansignals = BrainSignalsDataType::where('is_deleted',false)->where('study_type_id',$id)->firstOrFail();
                return BrainSignalsDataTypeResource::collection([$briansignals]);
            }
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

    }
}
