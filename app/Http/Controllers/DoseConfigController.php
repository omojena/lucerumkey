<?php

namespace App\Http\Controllers;

use App\Models\DoseConfig;
use App\Http\Requests\StoreDoseConfigRequest;
use App\Http\Requests\UpdateDoseConfigRequest;
use App\Http\Resources\DoseConfigResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**Application dose config */
class DoseConfigController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->Where('ownercompany',Auth::user()->company_id)
                                    ->with('Study')->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->with('Study')->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($doseConfig->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return DoseConfigResource::collection($doseConfig);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                'studyid'           => ['nullable','integer',Rule::exists('studies', 'id')],
                'studyconfigid'     => ['nullable','integer',Rule::exists('study_configs', 'id')],
                'generalspeciesid'  => ['nullable','integer',Rule::exists('species', 'id')],
                'generalstrainid'   => ['nullable','integer',Rule::exists('strains', 'id')],
                'agedeterminationdate' => "nullable|date",
                'studyinitiationdate' => "nullable|date|after:1990-01-01",
                'isagedateactive'   => "nullable|boolean",
                'eeguploadtype'     => ['nullable','in:"Granular","Batch","None"']   
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $doseConfig = new DoseConfig();
                $doseConfig->study_id           = $request->studyid;
                $doseConfig->study_config_id    = $request->studyconfigid;
                $doseConfig->general_species_id = $request->generalspeciesid;
                $doseConfig->general_strain_id  = $request->generalstrainid;
                $doseConfig->agedeterminationdate  = $request->agedeterminationdate;
                $doseConfig->isagedateactive    = $request->isagedateactive;
                $doseConfig->studyinitiationdate  = $request->has('studyinitiationdate') ? $request->studyinitiationdate : now()->toDateString();
                //$doseConfig->age                = $request->age;
                //$doseConfig->ageunit            = $request->has('ageunit') ? $request->ageunit : "D";
                $doseConfig->eeguploadtype      = $request->has('eeguploadtype') ? $request->eeguploadtype : "None";
                $doseConfig->ownercompany       = $request->has('ownercompany')  ? $request->ownercompany : Auth::user()->company_id;
                $doseConfig->createdby          = Auth::user()->id;
                $doseConfig->lastupdatedby      = Auth::user()->id;
                $doseConfig->save();

                return response()->json([
                    "success"       => true,
                    "doseConfig"    => $doseConfig->id,
                    "message"       => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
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
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                    ->with('Study')->findorfail($request->application_dose);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->with('Study')
                                    ->findorfail($request->application_dose);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            return DoseConfigResource::collection(collect([$doseConfig]));
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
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
            $doseConfig = DoseConfig::findorfail($request->application_dose);
            $validator = Validator::make($request->all(),[
                'studyid'           => ['nullable','integer',Rule::exists('studies', 'id')],
                'studyconfigid'     => ['nullable','integer',Rule::exists('study_configs', 'id')],
                'generalspeciesid'  => ['nullable','integer',Rule::exists('species', 'id')],
                'generalstrainid'   => ['nullable','integer',Rule::exists('strains', 'id')],
                //'age'               => "nullable|integer",
                'agedeterminationdate' => "nullable|date",
                'studyinitiationdate' => "required|date|after:1990-01-01",
                'isagedateactive'   => "nullable|boolean",
                //'ageunit'           => ['nullable','in:"Y","M","W","D"'],
                'eeguploadtype'     => ['nullable','in:"Granular","Batch","None"']  
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {                
                $doseConfig->study_id           = $request->studyid;
                $doseConfig->study_config_id    = $request->studyconfigid;
                $doseConfig->general_species_id = $request->generalspeciesid;
                $doseConfig->general_strain_id  = $request->generalstrainid;
                $doseConfig->studyinitiationdate  = $request->has('studyinitiationdate') ? $request->studyinitiationdate : now()->toDateString();
                //$doseConfig->age                = $request->age;
                $doseConfig->agedeterminationdate  = $request->agedeterminationdate;
                $doseConfig->isagedateactive    = $request->isagedateactive;
                //$doseConfig->ageunit            = $request->has('ageunit') ? $request->ageunit : "D";
                $doseConfig->eeguploadtype      = $request->has('eeguploadtype') ? $request->eeguploadtype : "None";
                $doseConfig->ownercompany       = $request->has('ownercompany')  ? $request->ownercompany : Auth::user()->company_id;
                $doseConfig->lastupdatedby         = Auth::user()->id;
                $doseConfig->save();


                return response()->json([
                    "success"       => true,
                    "doseConfig"    => $doseConfig->id,
                    "message"       => "Updated successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found ". $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $doseConfig = DoseConfig::Where('is_deleted', false)->findorfail($request->application_dose);
            $doseConfig->is_deleted = True;
            $doseConfig->save();
            
            return response()->json([
                "success" => true,
                "doseConfig" => $doseConfig->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'TimePoint not found.'
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function DoseConfigByStudyid(Request $request){
        try{
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->where('study_id',$request->studyid)
                                        ->Where('ownercompany', Auth::user()->company_id)->with('DoseRoute','Study')
                                        ->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $doseConfig = DoseConfig::Where('is_deleted',false)->where('study_id',$request->studyid)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            }             
            if($doseConfig->isEmpty()){
                return response()->json([],Response::HTTP_NO_CONTENT);
            }
                return DoseConfigResource::collection($doseConfig);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred : ' . $e->getMessage()
            ], 500);
        } 
    }
}
