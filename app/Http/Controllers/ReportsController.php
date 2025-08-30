<?php

namespace App\Http\Controllers;

use App\Models\Reports;
use App\Http\Requests\StoreReportsRequest;
use App\Http\Requests\UpdateReportsRequest;
use App\Http\Resources\ReportsResource;
use App\Models\Study;
use App\Services\FileDownloadService;
use App\Services\FileUploadService;
use App\Services\RenameFileService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ReportsController extends Controller
{
   
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $reports = Reports::With('Study')->get();
                        
            if ($reports->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "This model is empty"
                ], Response::HTTP_NO_CONTENT);                
            }
                return ReportsResource::collection($reports);

        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreReportsRequest $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                'studyid'   => ['required','integer',Rule::exists('studies', 'id')],
                'file'      => ['required']
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 422: Entidad no procesable
            }else{
                $studysubject = new Reports();
                $studysubject->study_id         = $request->studyid;
                $studysubject->file             = $request->file;
                $studysubject->filepath         = $request->filepath;
                $studysubject->createdby        = Auth()->user()->id;
                $studysubject->lastupdatedby    = Auth()->user()->id;
                $studysubject->ownercompany     = Auth()->user()->company_id;
                $studysubject->save();

                return response()->json([
                    "success" => true,
                    "message" => "Reports file created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try {
            $reports = Reports::Where('id',$request->report)->with('Study')->get();
            if($reports->isEmpty()){
                return response()->json([],Response::HTTP_NO_CONTENT);
            }
            return ReportsResource::collection($reports);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateReportsRequest $request, Reports $reports)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request){
        $reports = Reports::findorfail($request->report);
        if (!Storage::disk('s3')->exists($reports->filepath)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The file does not exist or is not accessible.'
                    ], 404);
            }
        $reports->is_deleted = True;
        $reports->save();

        return response()->json([
            "success" => true,
            "message" => "File deleted successfully"
        ], Response::HTTP_OK);
    }
    public function Hardelete(Request $request)
    {
        $reports = Reports::findorfail($request->report);
        
        $reports->delete();

        return response()->json([
            "success" => true,
            "message" => "File deleted successfully"
        ], Response::HTTP_OK);
    }

    public function upLoad_file_report(Request $request, FileUploadService $fileUploadService)
    {
        try {
            $validator = Validator::make($request->all(), [
                'study' => ['required','integer',Rule::exists('studies','id')],
                'file' => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            }           

            $existingFile = Reports::where('study_id', $request->study)->first();
            if ($existingFile) {
                $fakeRequest = new Request(['report' => $existingFile->id]);
                $this->destroy($fakeRequest);
            }
            $study = Study::find($request->study);
            $id_table = Reports::max('id') + 1;
            //Subida de fichero y guardar registro */                
            $result = $fileUploadService->uploadFile($request, 'Results', $request->study,$id_table);
                if (!$result['success']) {
                    return response()->json([
                        'success' => false,
                        'message' => $result['message']
                    ], $result['status']);
                }
                $newFile = new Reports();
                $newFile->study_id          = $request->study;
                $newFile->file              = $result['filename'];
                $newFile->filepath          = $result['path'];
                $newFile->filesize          = $result['size'];    	
                $newFile->createdby         = Auth()->user()->id;
                $newFile->lastupdatedby     = Auth()->user()->id;
                $newFile->ownercompany      = Auth()->user()->company_id;
                $newFile->save();

                return response()->json([
                    "success" => true,
                    "id"      => $newFile->id,
                    "path"    => $newFile->filepath, 
                    'url'     => $result['url'],
                    "message" => "File uploaded successfully"
                ]);   
                
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }

    /**
     * Download Dicoms
     */
    public function download_file_report($report_id, FileDownloadService $s3Service)
    {
        try {
            $validator = Validator::make(['report_id' => $report_id], [
                'report_id' => ['required','integer'],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422); 
            } 
            $report = Reports::Where('id', $report_id)->first();
             
            if (!$report) {
                return response()->json([
                    'success' => false,
                    'message' => 'Report not found.'
                ], 404);
            }            
            // Llamar al servicio para descargar
            return $s3Service->downloadFile($report->filepath,$report->file);

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], 500);
        } 
    } 

    public function filterReports(Request $request){
        $query = Reports::query();

        if ($request->filled('studyid')) {
            $query->where('study_id', $request->studyid);
        }

        if ($request->filled('file')) {
            $query->where('file', 'like', '%' . $request->file . '%');
        }

        if ($request->filled('filepath')) {
            $query->where('filepath', 'like', '%' . $request->filepath . '%');
        }

        if ($request->filled('createdby')) {
            $query->where('createdby', $request->createdby);
        }

        if ($request->filled('lastupdatedby')) {
            $query->where('lastupdatedby', $request->lastupdatedby);
        }

        if ($request->filled('ownercompany')) {
            $query->where('ownercompany', $request->ownercompany);
        }

        // Finalmente obtener los resultados (puedes paginar si quieres)
        $results = $query->get();

        return ReportsResource::collection($results);
    }

    public function reportbystudy(Request $request){
        try {
            $reports = Reports::where('is_deleted', false)
                            ->where('study_id', $request->studyid)
                            ->get();

            // Verificar si se encontraron informes
            if ($reports->isEmpty()) {
                return response()->json([
                    "success" => false,
                    'message' => "This model is empty."
                ], Response::HTTP_OK);
            }
            // Crear un array con los resultados de studyReport
            $studyReports = $reports->map(function ($report) {
                return (new ReportsResource($report))->studyReport();
            });
            return response()->json($studyReports);
            
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'message' => "An error occurred: " . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }
}
