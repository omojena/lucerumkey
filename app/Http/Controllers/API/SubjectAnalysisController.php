<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SubjectAnalysis;
use App\Http\Requests\StoreSubjectAnalysisRequest;
use App\Http\Requests\UpdateSubjectAnalysisRequest;
use App\Http\Resources\SubjectAnalysisResource;
use App\Models\Study;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class SubjectAnalysisController extends Controller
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
               $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $subject = SubjectAnalysis::Where('is_deleted',false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }         
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false, 
                'message' => 'This model is associated with a company'
            ], Response::HTTP_NO_CONTENT);
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        }
    
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'        => ['required','integer',Rule::exists('analyses', 'id')],
                'subjectid'         => ['required','integer',Rule::exists('subjects', 'id')],
                'studyversion'      => 'required|integer',
                'invalid'           => 'required|boolean',
                'filepath'          => 'required|unique:subject_analyses,filepath',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'eegid'             => ['required','integer', 'unique:subject_analyses,eeg_id' ,Rule::exists('e_e_g_s', 'id')]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $subject = new SubjectAnalysis();
                $subject->study_id          = $request->studyid;
                $subject->eeg_id            = $request->eegid;
                $subject->analysis_id       = $request->analysisid;
                $subject->studyversion      = $request->studyversion;
                $subject->subject_id        = $request->subjectid;
                $subject->invalid           = $request->has('invalid') ? $request->invalid : false;
                $subject->filepath          = $request->filepath; 
                $subject->createdby         = Auth::user()->id;
                $subject->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $subject->lastupdatedby     = Auth::user()->id;
                $subject->save();
                
                return response()->json([
                    "success" => true,
                    "SubjectAnalysis" => $subject->id,
                    "message" => "SubjectAnalysis saved successfully"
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
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
               $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                        ->with('Study')->findorfail($request->subjectanalysi);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $subject = SubjectAnalysis::Where('is_deleted',false)->with('Study')->findorfail($request->subjectanalysi);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection(collect([$subject]));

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
            $subject = SubjectAnalysis::findorfail($request->subjectanalysi);
            $study = Study::find($request->studyid);
            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'        => ['required','integer',Rule::exists('analyses', 'id')],
                'subjectid'         => ['required','integer',Rule::exists('subjects', 'id')],
                'studyversion'      => 'required|integer',
                'invalid'           => 'required|boolean',
                'filepath'          => 'required|unique:subject_analyses,filepath,'. $subject->id,
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'eegid'             => ['required','integer', 'unique:subject_analyses,eeg_id,'.$subject->id ,Rule::exists('e_e_g_s', 'id')]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }

            if ($study->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_NOT_FOUND);

            }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){           
                $subject->study_id          = $request->studyid;
                $subject->eeg_id            = $request->eegid;
                $subject->analysis_id       = $request->analysisid;
                $subject->studyversion      = $request->studyversion;
                $subject->subject_id        = $request->subjectid;
                $subject->invalid           = $request->has('invalid') ? $request->invalid : false;
                $subject->filepath          = $request->filepath; 
                $subject->createdby         = Auth::user()->id;
                $subject->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $subject->lastupdatedby     = Auth::user()->id;
                $subject->save();

                return response()->json([
                    "success" => true,
                    "SubjectAnalysis" => $subject->id,
                    "message" => "SubjectAnalysis updated successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "SubjectAnalysis" => $subject->id,
                    "message" => "This study not locked by this user."
                ], Response::HTTP_OK);
            }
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
            $subject = SubjectAnalysis::Where('is_deleted', false)->findorfail($request->subjectanalysi);
            $subject->is_deleted = true;
            $subject->deleted_at = Carbon::now();

            $subject->save();

            return response()->json([
                "success" => true,
                "SubjectAnalysis" => $subject->id,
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
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }         
    }
    
    public function getBy_StudyId(Request $request){
        $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'message' => "This model is empty"
                ], Response::HTTP_NOT_FOUND);            
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        } 
    }

    public function getAll_StudyId(){
        $subject = SubjectAnalysis::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model is empty"
            ], Response::HTTP_NOT_FOUND);            
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        }
    }
}
