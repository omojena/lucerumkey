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
        $studyConfig = StudyConfig::Where('is_deleted',false)->Where('ownercompany',Auth::user()->company_id)->get();
        if($studyConfig->isEmpty()){
             // El registro está vacío, muestra un mensaje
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
                    'extraconfig'           => 'nullable|string|max:255'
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
                    $studyConfig->extraconfig           = $request->extraconfig;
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
    public function show(StudyConfig $studyConfig)
    {
        try {
            $studyConfig = StudyConfig::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$studyConfig->id)->first();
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
            $studyConfig = StudyConfig::findorfail($request->studyConfig);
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
                $studyConfig->extraconfig           = $request->extraconfig;
                $studyConfig->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $studyConfig->createdby             = Auth::user()->id;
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
    public function destroy(StudyConfig $studyConfig)
    {
        try {
            $studyConfig = StudyConfig::findorfail($studyConfig)->first();
            $studyConfig->is_deleted = True;
            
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
}
