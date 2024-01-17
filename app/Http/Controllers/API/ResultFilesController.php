<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\ResultFiles;
use App\Http\Requests\StoreResultFilesRequest;
use App\Http\Requests\UpdateResultFilesRequest;
use App\Http\Resources\ResultFilesResource;
use App\Models\Study;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResultFilesController extends Controller
{
    private $idusercompany;
    public function __construct(){
        $this->idusercompany = Auth::user()->company_id;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $resultFiles = ResultFiles::Where('ownercompany', $this->idusercompany)->get();
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $resultFiles = new ResultFiles();
        $resultFiles->study_id          = $request->studyid;
        $resultFiles->analysis_id          = $request->analysisid;
        $resultFiles->filePath          = $request->filePath;
        $resultFiles->createdby         = Auth::user()->id;
        $resultFiles->lastupdatedby     = Auth::user()->id;
        $resultFiles->ownercompany      = $request->ownercompany;
        $resultFiles->save();

        return response()->json([
            "success"       => true,
            "resultFiles"   => $resultFiles->id,
            "msg"           => "created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ResultFiles $resultfile)
    {
        $resultFiles = ResultFiles::Where('ownercompany', $this->idusercompany)->Where('id',$resultfile->id)->get();
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        }
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $resultFiles = ResultFiles::findorfail($request->resultfile);
        $study = Study::find($request->studyid);

        if ($study->ownercompany != $this->idusercompany) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);

        }elseif( $study->locked == false || $study->locked == true && $study->lockedby  == Auth::user()->id){            
            $resultFiles->study_id          = $request->studyid;
            $resultFiles->analysis_id       = $request->analysisid;
            $resultFiles->filePath          = $request->filePath;
            $resultFiles->lastupdatedby     = Auth::user()->id;
            $resultFiles->ownercompany      = $request->ownercompany;
            $resultFiles->save();
            
            return response()->json([
                "success" => true,
                "resultFiles" => $resultFiles->id,
                "msg" => "Update successfully"
            ], 200);
        }else {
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
        $resultFiles = ResultFiles::findorfail($request->resultfile); 
        $resultFiles->is_deleted = true;
        $resultFiles->save();

        return response()->json([
            "success" => true,
            "resultFiles" => $resultFiles->id,
            "msg" => "Deleted successfully"
        ], 200);
    }
}
