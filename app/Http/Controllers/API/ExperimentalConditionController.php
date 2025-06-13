<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ExperimentalCondition;
use App\Http\Resources\ExperimentalConditionResource;
use App\Models\Study;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ExperimentalConditionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $experimentalConditions = ExperimentalCondition::where('is_deleted', false)->with('Study')->get();
        if ($experimentalConditions->isEmpty()) {
            return response()->json([
                'success' => true,
                'messages' => 'This model is empty',
            ], Response::HTTP_NO_CONTENT);
        }else{
            return ExperimentalConditionResource::collection($experimentalConditions);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'dosageid'      => 'required',
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'timepointid'   => 'required',
                'groupid'       => 'required', 
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }else{    
                $experimentalCondition   = new ExperimentalCondition();
                $experimentalCondition->dosage_id       = $request->dosageid;
                $experimentalCondition->study_id        = $request->studyid;
                $experimentalCondition->timepoint_id    = $request->timepointid;
                $experimentalCondition->group_id        = $request->groupid;
                $experimentalCondition->lastupdatedby   = Auth::user()->id;
                $experimentalCondition->save();
        
                return response()->json([
                    "success" => true,
                    "experimental" => $experimentalCondition->id,
                    "message" => "Created successfully"
                ], Response::HTTP_CREATED);
            }
    
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
        
    }

    /**
     * Display the specified resource.
     */
    public function show(ExperimentalCondition $experimental)
    {
        try {
            $experimentalConditions = ExperimentalCondition::where('is_deleted', false)
            ->where('id', $experimental->id)->with('Study')->first();
                // El registro no está vacío, devolver los recursos
                return ExperimentalConditionResource::collection(collect([$experimentalConditions]));        
        } catch (\Throwable $th){
            throw $th;
    
        } catch (ModelNotFoundException $e){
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
            $experimentalCondition = ExperimentalCondition::findOrFail($request->experimental);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'dosageid'      => 'required',
                'studyid'       => 'required',
                'timepointid'   => 'required',
                'groupid'       => 'required',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } elseif (!$study->locked || ($study->locked && $study->lockedby == Auth::id())) {
                $experimentalCondition->dosage_id       = $request->dosageid;
                $experimentalCondition->study_id        = $request->studyid;
                $study->version++;
                $experimentalCondition->timepoint_id    = $request->timepointid;
                $experimentalCondition->group_id        = $request->groupid;
                $experimentalCondition->lastupdatedby   = Auth::user()->id;
                $study->save();
                $experimentalCondition->save();

                return response()->json([
                    "success" => true,
                    "experimental" => $experimentalCondition->id,
                    "message" => "Updated successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], 400);
            }
        } catch (\Throwable $th) {
            throw $th;

        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            $experimentalCondition = ExperimentalCondition::findOrFail($request->experimental);
            
            // Verificar si el ownercompany coincide
            if($experimentalCondition->ownercompany == Auth::user()->company_id){
            $experimentalCondition->is_deleted = true;
            $experimentalCondition->deleted_at = Carbon::now();
            $experimentalCondition->save();

            return response()->json([
                "success" => true,
                "experimental" => $experimentalCondition->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        }
            return response()->json([
                'success' => false,
                'message' => 'Access denied: Owner company does not match.'
            ], 403);
        }elseif (Auth::user()->role == 4){
            $experimentalCondition = ExperimentalCondition::findOrFail($request->experimental);
            $experimentalCondition->is_deleted = true;
            $experimentalCondition->deleted_at = Carbon::now();
            $experimentalCondition->save();

            return response()->json([
                "success" => true,
                "experimental" => $experimentalCondition->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        }
            return response()->json([
                'success' => false,
                'message' => 'Access denied: You do not have the right role.'
            ], 403);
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
     * Obtener experiment condition por estudio 
     */
    public function getBy_StudyId(Request $request){
        $experimentalCondition = ExperimentalCondition::Where('is_deleted',false)
                    ->where('study_id',$request->studyid)
                    ->get();
        if ($experimentalCondition->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['message' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return ExperimentalConditionResource::collection($experimentalCondition);
        } 
    }

    public function getAll_StudyId(){
        $experimentalCondition = ExperimentalCondition::Where('is_deleted',false)
                    ->whereNotNull('study_id')->get();
        if ($experimentalCondition->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['message' => 'not found records']);
        } else {
            // El registro no está vacío, devolver los recursos
            return ExperimentalConditionResource::collection($experimentalCondition);
        }
    }

    /**
     * Obtener el ExperimentalCondition por id de studio siempre que sea falso el manual subject 
     */
    public function ExperimentalByStudyId(Request $request){
        //verificar este endpoint 
        try {
            $study = Study::Where('is_deleted', false)->find($request->studyid);

            if (!$study) {
                return response()->json(['message' => 'Not Found']);
            }
        
            $experimentalConditions = ExperimentalCondition::where('is_deleted', false)
                        ->where('study_id', $request->studyid)->get();

            if ($experimentalConditions->isEmpty()) {
                return response()->json([
                    'message' => 'Not Found Records'
                ]);
            }
            return ExperimentalConditionResource::collection($experimentalConditions);
            
        } catch (\Throwable $th) {
            throw $th;
        } 
    }

    /**
     * Delete experimental condition by list IDs(eliminar varios experimental condition dado una lista).
     */
    public function Deleted_by_list(Request $request) {
        $data = $request->json()->all();
        $list = [];
        foreach ($data['experimental'] as $experimental){
            $experimentals = ExperimentalCondition::Where('is_deleted',false)->Where('id',$experimental)->get();
            foreach($experimentals as $exper){
                $exper->is_deleted = true;
                $exper->save();
            }
        }
        return response()->json([
            "success" => true,
            "message" => "Listing successfully deleted"
        ], 200);
    }

}
