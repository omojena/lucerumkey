<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\Subject;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\StudyIDSubjectResource;
use App\Http\Resources\SubjectResources;
use App\Models\Dosage;
use App\Models\EEG;
use App\Models\ExperimentalCondition;
use App\Models\Group;
use App\Models\Study;
use App\Models\TimePoint;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        
        $subject = Subject::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->with('Study', 'Specie', 'Strain')->get();
        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectResources::collection($subject);
        }        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'uid'               => 'required|string|unique:subjects,uid',
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'speciesid'         => ['required','integer',Rule::exists('species', 'id')],
            'strainid'          => ['required','integer',Rule::exists('strains', 'id')],
            'groupid'           => ['required','integer',Rule::exists('groups', 'id')],
            'geneticmodtype'    => 'required|integer',
            'sex'               => 'required|in:M,F,O',
            'age'               => 'required|integer|min:1',
            'ageunit'           => 'nullable|in:Y,M,W,D',
            'acclimationlengthUnit'  => 'nullable|in:W,D',
            'acclimationlength' => 'nullable|integer',
            'clinicalstatus'    => 'nullable|string|min:4',
            'createdby'         => 'nullable',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }
        
        $subject = new Subject();
        $subject->study_id          = $request->studyid;
        $subject->uid               = $request->uid;
        $subject->species_id        = $request->speciesid;
        $subject->strain_id         = $request->strainid;
        $subject->geneticmodtype    = $request->geneticmodtype;
        $subject->group_id          = $request->groupid;
        $subject->sex               = $request->sex;
        $subject->age               = $request->age;
        $subject->ageunit           = $request->ageunit;
        $subject->dob               = $request->dob;
        $subject->acclimationlength   = $request->acclimationlength;
        $subject->acclimationlengthUnit = $request->acclimationlengthUnit;
        $subject->clinicalstatus        = $request->clinicalstatus;
        $subject->active                = $request->has('active') ? $request->active : true;
        $subject->createdby             = Auth::user()->id;
        $subject->lastupdatedby         = Auth::user()->id;
        $subject->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $subject->save();

        return response()->json([
            "success" => true,
            "subject" => $subject->id,
            "msg" => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Subject $subject)
    {
        $subject = Subject::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->Where('id',$subject->id)->with('Study', 'Specie', 'Strain')->get();
        if (!$subject) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        } else {
            // El registro no está vacío, devolver los recursos
            return SubjectResources::collection(collect([$subject]));
        } 
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $subject = Subject::findorfail($request->subject);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'uid'               => 'required|string',
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'speciesid'         => ['required','integer',Rule::exists('species', 'id')],
            'strainid'          => ['required','integer',Rule::exists('strains', 'id')],
            'groupid'           => ['required','integer',Rule::exists('groups', 'id')],
            'geneticmodtype'    => 'required|integer',
            'sex'               => 'required|in:M,F,O',
            'age'               => 'required|integer|min:1',
            'ageunit'           => 'nullable|in:Y,M,W,D',
            'acclimationlengthUnit'  => 'nullable|in:W,D', 
            'acclimationlength' => 'nullable|integer',
            'clinicalstatus'    => 'nullable|string|min:4',
            'lastupdatedby'     => 'nullable',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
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
            $study->version++; 
            $subject->uid               = $request->uid;           
            $subject->species_id        = $request->speciesid;
            $subject->strain_id         = $request->strainid;
            $subject->geneticmodtype    = $request->geneticmodtype;
            $subject->group_id          = $request->groupid;
            $subject->sex               = $request->sex;
            $subject->age               = $request->age;
            $subject->ageunit           = $request->ageunit;
            $subject->dob               = $request->dob;
            $subject->acclimationlength   = $request->acclimationlength;
            $subject->acclimationlengthUnit = $request->acclimationlengthUnit;
            $subject->clinicalstatus        = $request->clinicalstatus;
            $subject->active                = $request->has('active') ? $request->active : true;
            $subject->lastupdatedby         = Auth::user()->id;
            $subject->ownercompany          = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $subject->save();
            $study->save();

            return response()->json([
                "success" => true,
                "subject" => $subject->id,
                "msg" => "Update successfully"
            ], 200);
        }else{
            return response()->json([
                "success" => false,
                "msg" => "This study not locked by this user."
            ], 400);
        }
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $subject = Subject::findorfail($request->subject);
        $subject->is_deleted = true;
        $subject->save();

        /**Delete all EEG by Subject */
        $eegs = EEG::Where('subject_id',$request->subject)->get();
        foreach($eegs as $eeg){
            $eeg->is_deleted = true;
            $eeg->save();
        }

        return response()->json([
            "success" => true,
            "subject" => $subject->id,
            "msg" => "Deleted successfully"
        ], 201);
    }

    public function getBy_StudyId(Request $request){
        $subject = Subject::Where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->get();

        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['mensaje' => 'This user does not have an associated company.']);
        } else {
            // El registro no está vacío, devolver los recursos
            return StudyIDSubjectResource::collection($subject);
        }   
    }

    public function getAll_StudyId(){
        $subject = Subject::Where('is_deleted',false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->get();

        if ($subject->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json(['mensaje' => 'This user does not have an associated company.']);
        } else {
            // El registro no está vacío, devolver los recursos
            return StudyIDSubjectResource::collection($subject);
        }   
    }

    
    /**
     * Obtener el Subject por id de studio siempre que sea falso el manual subject 
     */
    public function GetallStudyId(Request $request){
        $study = Study::Where('is_deleted',false)->find($request->study);
        if (!$study) {
            return response()->json(['mensaje' => 'Not Found']);
        }
                
        $subjects = Subject::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $study->id)
                    ->get();
        $dosages = Dosage::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $study->id)
                    ->get();
        $groups = Group::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $study->id)
                    ->get();
        $experimentals = ExperimentalCondition::where('is_deleted', false)
                        ->where('study_id', $study->id)
                        ->get();
        $timepoints = TimePoint::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $study->id)
                    ->get();

        /*if ($subjects->isEmpty()) {
            return response()->json(['mensaje' => 'This user does not have an associated company.']);
        }*/

        return response()->json([
            "subject"                   => $subjects,
            "dosages"                   => $dosages,
            "timepoint"                 => $timepoints,
            "group"                     => $groups,
            "experimental condition"    => $experimentals
        ]);
        
    }

    public function SubjectByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json(['mensaje' => 'Not Found']);
        }

        if ($study->manualsubjects) {
            return response()->json(['mensaje' => 'This studio has the subjects manual in true']);
        }

        $subjects = Subject::where('is_deleted', false)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->where('study_id', $request->studyid)
                    ->get();

        if ($subjects->isEmpty()) {
            return response()->json(['mensaje' => 'This user does not have an associated company.']);
        }

        return StudyIDSubjectResource::collection($subjects);
    }

    public function Deleted_by_list(Request $request){
        $data = $request->json()->all();
        $list = [];
        foreach ($data['subject'] as $key){
            $subjects = Subject::Where('is_deleted',false)->Where('id',$key)->get();
            foreach($subjects as $keys){
                $keys->is_deleted = true;    
                $keys->save();
            }
        }
        return response()->json(["msg" => "Listado eliminado con exito"], 200);
    }
}
