<?php

namespace App\Http\Controllers;

use App\Models\StudyConfig;
use App\Http\Requests\StoreStudyConfigRequest;
use App\Http\Requests\UpdateStudyConfigRequest;
use App\Http\Resources\StudyConfigResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StudyConfigController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->Where('ownercompany',Auth::user()->company_id)->with('ApplicationDoseConfig')->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->with('ApplicationDoseConfig')->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                    
        if($studyConfig->isEmpty()){
            return response()->json([ 
                "success" => false,
                'message' => 'This model is associated with a company'
            ], Response::HTTP_BAD_REQUEST);
        } else {
            return StudyConfigResource::collection($studyConfig);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
                $validator = Validator::make($request->all(),[
                    'studyid'               => ['required','integer',Rule::exists('studies', 'id')],
                    'investigationtypeid'   => ['required','integer',Rule::exists('investigation_types', 'id')],
                    'extraconfig'           => 'nullable'
                ]);

                if ($validator->fails()) {
                    return response()->json([
                        'error' => 'Validation error',
                        'messages' => $validator->errors(),
                    ], 422); // Código de estado 422: Entidad no procesable
                } else {
                    $studyConfig = new StudyConfig();
                    $studyConfig->study_id              = $request->studyid;
                    $studyConfig->investigationtype_id  = $request->investigationtypeid;
                    if (is_array($request->extraconfig)) {
                        $studyConfig->extraconfig = json_encode($request->extraconfig);
                    } else {
                        $studyConfig->extraconfig = $request->extraconfig; // Si ya es un string JSON válido
                    }
                    $studyConfig->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                    $studyConfig->createdby             = Auth::user()->id;
                    $studyConfig->lastupdatedby         = Auth::user()->id;
                    $studyConfig->save();

                    return response()->json([
                        "success"       => true,
                        "studyConfig"   => $studyConfig->id,
                        "message"           => "Created successfully"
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
                $studyConfig = StudyConfig::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->findorfail($request->study_config);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->findorfail($request->study_config);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            // El registro no está vacío, devolver los recursos
            return StudyConfigResource::collection(collect([$studyConfig]));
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
            $studyConfig = StudyConfig::findorfail($request->study_config);
            $validator = Validator::make($request->all(),[
                'studyid'               => ['required','integer',Rule::exists('studies', 'id')],
                'investigationtypeid'   => ['required','integer',Rule::exists('investigation_types', 'id')],
                'extraconfig'           => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else{
                $studyConfig->study_id              = $request->studyid;
                    $studyConfig->investigationtype_id  = $request->investigationtypeid;
                    if (is_array($request->extraconfig)) {
                        $studyConfig->extraconfig = json_encode($request->extraconfig);
                    } else {
                        $studyConfig->extraconfig = $request->extraconfig; // Si ya es un string JSON válido
                    }
                    $studyConfig->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                    $studyConfig->lastupdatedby         = Auth::user()->id;
                    $studyConfig->save();

                return response()->json([
                    "success"       => true,
                    "studyConfig"   => $studyConfig->id,
                    "message"           => "Update successfully"
                ], Response::HTTP_OK);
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
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $studyConfig = StudyConfig::Where('is_deleted', false)->findorfail($request->study_config);
            $studyConfig->is_deleted = True;
            $studyConfig->save();
            
            return response()->json([
                "success" => true,
                "studyConfig" => $studyConfig->id,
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

    public function StudyConfigByStudyid(Request $request){
        try{
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->where('study_id',$request->studyid)
                                            ->Where('ownercompany', Auth::user()->company_id)
                                            ->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyConfig = StudyConfig::Where('is_deleted',false)->where('study_id',$request->studyid)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            }    
            
            if($studyConfig->isEmpty()){
                return response()->json([],Response::HTTP_NO_CONTENT);
            }
            return StudyConfigResource::collection($studyConfig);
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
