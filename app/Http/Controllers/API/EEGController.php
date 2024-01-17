<?php


namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\EEGResource;
use App\Models\EEG;
use App\Models\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EEGController extends Controller
{
    private $idusercompany;

    public function __construct()
    {
        $this->idusercompany = Auth::user()->company_id;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $eeg = EEG::Where('ownercompany', $this->idusercompany)->get();
        if ($eeg->isEmpty()) {
            // El registro está vacío, muestra un mensaje 
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return EEGResource::collection($eeg);
        }

    }

    
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $eeg = new EEG();
        $eeg->name                  = $request->name;
        $eeg->subject_id            = $request->subjectid;
        $eeg->study_id              = $request->studyid;
        $eeg->experimentalcondition_id = $request->experimentalconditionid;
        $eeg->analysisstate         = $request->analysisstate;
        $eeg->lastanalysiserror     = $request->lastanalysiserror;
        $eeg->filepath              = $request->filepath;
        $eeg->createdby             = Auth::user()->id;
        $eeg->lastupdatedby         = Auth::user()->id;
        $eeg->ownercompany          = $request->ownercompany;        
        $eeg->save();

        return response()->json([
            "success" => true,
            "eeg" => $eeg->id,
            "msg" => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        $eeg = EEG::Where('ownercompany', $this->idusercompany)->Where('id',$request->eeg)->get();
        if ($eeg->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return EEGResource::collection($eeg);
        }
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $eeg = EEG::findorfail($request->eeg);
        $study = Study::find($request->studyid);

        if ($study->ownercompany != $this->idusercompany) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);

        }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){
            $eeg->name                  = $request->name;            
            $eeg->study_id              = $request->studyid;
            $study->version++;           
            $eeg->experimentalcondition_id = $request->experimentalconditionid;
            $eeg->analysisstate         = $request->analysisstate;
            $eeg->lastanalysiserror     = $request->lastanalysiserror;
            $eeg->filepath              = $request->filepath;
            $eeg->lastupdatedby         = Auth::user()->id;
            $eeg->ownercompany          = $request->ownercompany;
            $study->save();
            $eeg->save();

            return response()->json([
                "success" => true,
                "eeg" => $eeg->id,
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
        $eeg = EEG::findorfail($request->eeg);
        $eeg->is_deleted      = true;
        $eeg->save();

        return response()->json([
            "success" => true,
            "eeg" => $eeg->id,
            "msg" => "Deleted successfully"
        ]);
    }
}
