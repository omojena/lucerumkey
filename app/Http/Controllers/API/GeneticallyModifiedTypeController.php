<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Models\GeneticallyModifiedType;
use App\Http\Resources\GeneticallyResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class GeneticallyModifiedTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $genetically = GeneticallyModifiedType::Where('is_deleted',false)->get();
        if($genetically->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty'
            ], Response::HTTP_OK);
        }else{
            return GeneticallyResource::collection($genetically);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|unique:genetically_modified_types,name'
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else{
                $genetically = new GeneticallyModifiedType();
                $genetically->name            = $request->name;
                $genetically->createdby       = Auth::user()->id;
                $genetically->lastupdatedby   = Auth::user()->id;
                $genetically->save();
    
                return response()->json([
                    "success" => true,
                    "genetically" => $genetically,
                    "msg" => "created successfully"
                ], Response::HTTP_CREATED);
            }
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }

    /**
     * Display the specified resource.
     */
    public function show(GeneticallyModifiedType $genetically)
    {
        try {
            $genetically = GeneticallyModifiedType::Where('is_deleted',false)->Where('id',$genetically->id)->first();
            // El registro no está vacío, devolver los recursos
            return GeneticallyResource::collection(collect([$genetically]));
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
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
            $genetically = GeneticallyModifiedType::findorfail($request->genetically);
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|unique:genetically_modified_types,name'. $genetically->id
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $genetically->name            = $request->name;
                $genetically->lastupdatedby   = Auth::user()->id;
                $genetically->save();

                return response()->json([
                    "success" => true,
                    "genetically" => $genetically,
                    "message" => "Update successfully"
                ], Response::HTTP_OK);
            }         
        } catch (\Throwable $th) {
            throw $th;
        }  catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $genetically = GeneticallyModifiedType::findorfail($request->genetically);
            $genetically->is_deleted = true;
            $genetically->deleted_at = Carbon::now();
            $genetically->save();

            // Actualizar los registros Subject relacionados
            $this->deleteSubjectCascade('geneticmodtype',$genetically->id);

            return response()->json([
                "success" => true,
                "genetically" => $genetically,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
}
