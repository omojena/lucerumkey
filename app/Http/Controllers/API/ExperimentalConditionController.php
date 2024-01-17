<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ExperimentalCondition;
use App\Http\Requests\StoreExperimentalConditionRequest;
use App\Http\Requests\UpdateExperimentalConditionRequest;
use App\Http\Resources\ExperimentalConditionResource;
use App\Models\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExperimentalConditionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $experimental = ExperimentalCondition::all();
        return ExperimentalConditionResource::collection($experimental);
    }

    
    /**
     * Store a newly created resource in storage.
     */ 
    public function store(Request $request)
    {
        $experimental  = new ExperimentalCondition();
        $experimental->dosage_id    = $request->dosageid;
        $experimental->study_id     = $request->studyid;
        $experimental->timepoint_id = $request->timepointid;
        $experimental->group_id     = $request->groupid; 
        $experimental->lastupdatedby    = Auth::user()->id;
        $experimental->save();

        return response()->json([
            "success"       => true,
            "experimental" => $experimental->id,
            "msg"           => "Created successfully"
        ], 201);

    }

    /**
     * Display the specified resource.
     */
    public function show(ExperimentalCondition $experimental)
    {
        $experimental = ExperimentalCondition::Where('id',$experimental->id)->get();
        return ExperimentalConditionResource::collection($experimental);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $experimental  = ExperimentalCondition::findorfail($request->experimental);
        $study = Study::find($request->studyid);

        if( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){
        $experimental->dosage_id        = $request->dosageid;        
        $experimental->study_id    = $request->studyid;
        $study->version++;
        $experimental->timepoint_id     = $request->timepointid;
        $experimental->group_id         = $request->groupid;
        $experimental->lastupdatedby    = Auth::user()->id;
        $study->save();
        $experimental->save();

        return response()->json([
            "success"       => true,
            "experimental" => $experimental->id,
            "msg"           => "Update successfully"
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
        $experimental  = ExperimentalCondition::findorfail($request->experimental);
        $experimental->is_deleted = true;
        $experimental->save();

        return response()->json([
            "success"       => true,
            "experimental" => $experimental->id,
            "msg"           => "Deleted successfully"
        ], 200);
    }
}
