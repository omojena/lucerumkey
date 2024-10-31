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

class SubjectAnalysisController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    { 
        $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'messages' => 'This model is empty'
            ]);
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
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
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
            "msg" => "SubjectAnalysis saved successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try {
            $subject = SubjectAnalysis::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$request->subjectanalysi)->first();
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection(collect([$subject]));

        } catch (\Throwable $th) {
            throw $th;
            
        } catch(ModelNotFoundException $e){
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
        $subject = SubjectAnalysis::findorfail($request->subjectanalysi);
        $study = Study::find($request->studyid);
        $validator = Validator::make($request->all(), [
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'analysisid'        => ['required','integer',Rule::exists('analyses', 'id')],
            'subjectid'         => ['required','integer',Rule::exists('subjects', 'id')],
            'studyversion'      => 'required|integer',
            'invalid'           => 'required|boolean',
            'filepath'          => 'required|unique:subject_analyses,filepath,'.$subject->id,
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            'eegid'             => ['required','integer', 'unique:subject_analyses,eeg_id,'.$subject->id ,Rule::exists('e_e_g_s', 'id')]
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }

        if ($study->ownercompany != Auth::user()->company_id) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);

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
                "msg" => "SubjectAnalysis updated successfully"
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "SubjectAnalysis" => $subject->id,
                "msg" => "This study not locked by this user."
            ], 200);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $subject = SubjectAnalysis::findorfail($request->subjectanalysi);
        $subject->is_deleted = true;
        $subject->deleted_at = Carbon::now();

        $subject->save();

        return response()->json([
            "success" => true,
            "SubjectAnalysis" => $subject->id,
            "msg"   => "Deleted successfully"
        ], Response::HTTP_OK);
    }
    
    public function getBy_StudyId(Request $request){
        $subject = SubjectAnalysis::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->get();
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        } 
    }

    public function getAll_StudyId(){
        $subject = SubjectAnalysis::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->get();
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectAnalysisResource::collection($subject);
        }
    }
}
