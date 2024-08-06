<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\ResultFiles;
use App\Http\Requests\StoreResultFilesRequest;
use App\Http\Requests\UpdateResultFilesRequest;
use App\Http\Resources\ResultFilesResource;
use App\Models\Study;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ResultFilesController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $resultFiles = ResultFiles::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->get();

        if ($resultFiles->isEmpty()) {
            $mensaje = 'This user does not have an associated company.';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            return ResultFilesResource::collection($resultFiles);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'studyid'       => 'required',
            'analysisid'    => 'required',
            'filePath'      => 'required',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        $resultFiles = new ResultFiles();
        $resultFiles->study_id          = $request->studyid;
        $resultFiles->analysis_id       = $request->analysisid;
        $resultFiles->filePath          = $request->filePath;
        $resultFiles->createdby         = Auth::user()->id;
        $resultFiles->lastupdatedby     = Auth::user()->id;
        $resultFiles->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
        $resultFiles->save();

        return response()->json([
            "success" => true,
            "resultFiles" => $resultFiles->id,
            "msg" => "Created successfully"
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ResultFiles $resultfile)
    {
        $resultFiles = ResultFiles::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->where('id', $resultfile->id)
            ->first();

            if (!$resultFiles) {
                return response()->json([
                    "success" => false,
                    'message' => "This model not found "
                ], 404);
            } else {
                // El registro no está vacío, devolver los recursos
                return ResultFilesResource::collection(collect([$resultFiles]));
            }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $resultFiles = ResultFiles::findOrFail($request->resultfile);
        $study = Study::find($request->studyid);

        $validator = Validator::make($request->all(), [
            'studyid'       => 'required',
            'analysisid'    => 'required',
            'filePath'      => 'required',
            'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Error de validación',
                'messages' => $validator->errors(),
            ], 422);
        }

        if ($study->ownercompany != Auth::user()->company_id) {
            return response()->json([
                "success" => false,
                "msg" => "This user does not have an associated company."
            ], 400);
        } elseif (!$study->locked || ($study->locked && $study->lockedby == Auth::user()->id)) {
            $resultFiles->study_id      = $request->studyid;
            $resultFiles->analysis_id   = $request->analysisid;
            $resultFiles->filePath      = $request->filePath;
            $resultFiles->lastupdatedby = Auth::user()->id;
            $resultFiles->ownercompany  = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $resultFiles->save();

            return response()->json([
                "success" => true,
                "resultFiles" => $resultFiles->id,
                "msg" => "Updated successfully"
            ], 200);
        } else {
            return response()->json([
                "success" => false,
                "msg" => "This study is not locked by this user."
            ], 400);
        }
    }

    /**
     * Remove the specified resource from storage.
    */
    public function destroy(Request $request)
    {
        $resultFiles = ResultFiles::findOrFail($request->resultfile);
        $resultFiles->is_deleted = true;
        $resultFiles->deleted_at = Carbon::now();
        $resultFiles->save();

        return response()->json([
            "success" => true,
            "resultFiles" => $resultFiles->id,
            "msg" => "Deleted successfully"
        ], 200);
    }

    public function getBy_StudyId(Request $request){
        $resultFiles = ResultFiles::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->get();
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        } 
    }

    public function getAll_StudyId(){
        $resultFiles = ResultFiles::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->get();
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            $mensaje = 'not found records';
            return response()->json(['mensaje' => $mensaje]);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        }
    }
}
