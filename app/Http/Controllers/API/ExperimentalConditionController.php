<?php

namespace App\Http\Controllers\API;

use App\Events\Names_Compound_StudyEvent;
use App\Http\Controllers\Controller;
use App\Models\ExperimentalCondition;
use App\Http\Resources\ExperimentalConditionResource;
use App\Models\Compound;
use App\Models\Dosage;
use App\Models\Study;
use App\Services\CompoundService;
use Carbon\Carbon;
use Exception;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class ExperimentalConditionController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
        
            if ($experimentalConditions->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'messages' => 'This model is empty',
                ], Response::HTTP_NO_CONTENT);
            }
            return ExperimentalConditionResource::collection($experimentalConditions);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, CompoundService $compoundService)
    {
        try {
            $validator = Validator::make($request->all(), [
                'dosageid'      => ['required','integer',Rule::exists('dosages', 'id')],
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'timepointid'   => ['required','integer',Rule::exists('time_points', 'id')],
                'groupid'       => ['required','integer',Rule::exists('groups', 'id')], 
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
                $experimentalCondition->ownercompany    = Auth::user()->company_id;                
                $experimentalCondition->save();

                // obtener el compound asociado al study
                try {
                    $list_name = $compoundService->getCompoundsByExperimental($request->studyid);                
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }

                return response()->json([
                    "success" => true,
                    "experimental" => $experimentalCondition->id,
                    "message" => "Created successfully",
                    "list_compounds_ids" => $list_name 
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
            	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)
            ->where('id', $experimental->id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $experimentalConditions = ExperimentalCondition::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                                                ->where('id', $experimental->id)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($experimentalConditions->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }            
                // El registro no está vacío, devolver los recursos
                return ExperimentalConditionResource::collection(collect($experimentalConditions));        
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
    public function update(Request $request, CompoundService $compoundService)
    {
        try {
            $experimentalCondition = ExperimentalCondition::findOrFail($request->experimental);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'dosageid'      => ['required','integer',Rule::exists('dosages', 'id')],
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'timepointid'   => ['required','integer',Rule::exists('time_points', 'id')],
                'groupid'       => ['required','integer',Rule::exists('groups', 'id')],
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
                $experimentalCondition->ownercompany    = Auth::user()->company_id;                 
                $study->save();
                $experimentalCondition->save();

                
                 // obtener el compound asociado al study
                try {
                    $list_name = $compoundService->getCompoundsByExperimental($request->studyid);                  
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }
                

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
    public function destroy(Request $request, CompoundService $compoundService)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            $experimentalCondition = ExperimentalCondition::Where('is_deleted', false)->findOrFail($request->experimental);            
            // Verificar si el ownercompany coincide
            if($experimentalCondition->ownercompany == Auth::user()->company_id){
            $experimentalCondition->is_deleted = true;
            $experimentalCondition->deleted_at = Carbon::now();
            $experimentalCondition->save();
            // obtener el compound asociado al study
                try {
                    $list_name = $compoundService->getCompoundsByExperimental($experimentalCondition->study_id);                
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }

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
            $experimentalCondition = ExperimentalCondition::Where('is_deleted', false)->findOrFail($request->experimental);
            $experimentalCondition->is_deleted = true;
            $experimentalCondition->deleted_at = Carbon::now();
            $experimentalCondition->save();
            try {
                    $list_name = $compoundService->getCompoundsByExperimental($experimentalCondition->study_id);                
                    broadcast(new Names_Compound_StudyEvent('UPDATE_COMPOUNDS', $experimentalCondition,$list_name))->toOthers();
                } catch (BroadcastException $e) {
                    // Aquí controlas el error, por ejemplo, devolver respuesta o loguear
                    return response()->json([
                        'success' => false,
                        'message' => 'The event could not be notified via WebSocket. Please verify that the server is online.',
                        'error'   => $e->getMessage(),
                    ], 500);
                }
            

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
                    ->paginate($paginationParams['per_page']);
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
                    ->whereNotNull('study_id')->paginate($paginationParams['per_page']);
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
                        ->where('study_id', $request->studyid)->paginate($paginationParams['per_page']);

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
            $experimentals = ExperimentalCondition::Where('is_deleted',false)->Where('id',$experimental)->paginate($paginationParams['per_page']);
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
