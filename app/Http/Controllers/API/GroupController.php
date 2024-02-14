<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Models\ExperimentalCondition;
use App\Models\Group;
use App\Models\Study;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $group = Group::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
        if ($group->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return GroupResource::collection($group);
        }
        
    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'              => 'required|min:3|max:255,|string|unique:groups,name,',
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'index'             => ['required','integer'],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422); // Código de estado 422: Entidad no procesable
        }else{    
            $group = new Group();
            $group->name            = $request->name;
            $group->index           = $request->index;
            $group->study_id        = $request->studyid;
            $group->ownercompany    = $request->ownercompany;
            $group->createdby       = Auth::user()->id;
            $group->lastupdatedby   = Auth::user()->id;
            $group->save();

            return response()->json([
                "success" => true,
                "group" => $group->id,
                "msg"  => "Created successfully"
            ], 201);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Group $group)
    {
        $group = Group::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$group->id)->get();
        
        if ($group->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return GroupResource::collection($group);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $group = Group::findorfail($request->group);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'name'              => 'required|min:3|max:255,|string|unique:groups,name,'.$group->id,
            'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
            'index'             => ['required','integer'],
            'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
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
            $group->name        = $request->name;
            $group->index       = $request->index;            
            $group->study_id    = $request->studyid;
            $study->version++;            
            $group->ownercompany  = $request->ownercompany;
            $group->lastupdatedby = Auth::user()->id;
            $group->save();
            $study->save();

        return response()->json([
            "success" => true,
            "group" => $group->id,
            "msg"  => "Update successfully"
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
        $group = Group::findorfail($request->group);
        $group->is_deleted = true;
        $group->save(); 
        
        /**Delete all experimentals by group */
        $experimentals = ExperimentalCondition::where('group_id',$request->group)->get();
        foreach($experimentals as $experimental){
            $experimental->is_deleted = true;
            $experimental->save();
        }

        /**Delete all subjects by group */
        $subjects = Subject::where('group_id',$request->group)->get();
        foreach($subjects as $subject){
            $subject->is_deleted = true;
            $subject->save();
        }
        
        return response()->json([
            "success" => true,
            "group" => $group->id,
            "msg"  => "Deleted successfully"
        ], 200);
    }

    public function getBy_StudyId(Request $request){
        $group = Group::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->get();
        if ($group->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return GroupResource::collection($group);
        } 
    }

    public function getAll_StudyId(){
        $group = Group::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->get();
        if ($group->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return GroupResource::collection($group);
        }
    }

    /**
     * Obtener el Group por id de studio siempre que sea falso el manual subject 
     */
    public function GroupByStudyId(Request $request){
        $study = Study::Where('is_deleted', false)->find($request->studyid);

        if (!$study) {
            return response()->json(['mensaje' => 'Not Found']);
        }

        if ($study->manualsubjects) {
            return response()->json(['mensaje' => 'This studio has the subjects manual in true']);
        }

        $groups = Group::where('is_deleted', false)
                    ->where('study_id', $request->studyid)
                    ->get();

        if ($groups->isEmpty()) {
            return response()->json(['mensaje' => 'Not Found']);
        }

        return GroupResource::collection($groups);
    }
}
