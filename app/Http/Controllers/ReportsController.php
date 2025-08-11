<?php

namespace App\Http\Controllers;

use App\Models\Reports;
use App\Http\Requests\StoreReportsRequest;
use App\Http\Requests\UpdateReportsRequest;
use App\Http\Resources\ReportsResource;
use App\Models\Study;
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
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->Where('ownercompany',Auth()->user()->company_id)
                        ->with('Study')->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->with('Study')->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                        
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
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->Where('ownercompany',Auth()->user()->company_id)
                                ->where('id',$request->report)->with('Study')->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $reports = Reports::Where('is_deleted',false)->where('id',$request->report)->with('Study')->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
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
        $reports = Reports::Where('is_deleted', false)->findorfail($request->report);
        Storage::delete('public/' . $reports->filepath);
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
        Storage::delete('public/' . $reports->filepath);
        $reports->delete();

        return response()->json([
            "success" => true,
            "message" => "File deleted successfully"
        ], Response::HTTP_OK);
    }

    public function upLoad_file_report(Request $request)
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
            $study = Study::find($request->study);

            /*if ($existingFile) {
                // El registro existe
                // Borra el archivo existente
                //Storage::delete('public/' . $existingFile->path);
                //$existingFile->delete();
                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->study;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('Reports', $existingFile->file, 'public');
                $existingFile->filepath             = $newFilePath;
                $fullFilePath                   = storage_path('app/public/' . $newFilePath);
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();
                
                return response()->json([
                    'success' => true,
                    "message" => "the existing file has been modified and saved successfully"
                ]);
            } else {*/
                // El registro no existe, crea uno nuevo */
                $newFile = new Reports();
                $newFile->study_id      = $request->study;
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('Reports', $newFile->file, 'public');
                $newFile->filepath      = $newFilePath;
                $newFile->filesize     = Storage::disk('public')->size($newFile->filepath);    	
                $newFile->createdby     = Auth()->user()->id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();
                
                
                return response()->json([
                    "success" => true,
                    "id" => $newFile->id,
                    'path' => $newFile->filepath, 
                    'uploaded_date' => $newFile->created_at,
                    "message" => "File uploaded successfully"
                ]);
            //}            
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
    public function download_file_report($report_id)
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
            $tps = Reports::Where('id', $report_id)->first();
                        
            if($tps)
            {
                $pathToFile = Storage::path('public/Reports/' . $tps->file);
                if (!Storage::disk('public')->exists($tps->pathToFile)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The file does not exist or is not accessible.'
                    ], 404);
                }
                $fileSize = Storage::disk('public')->size('Reports/' . $tps->file);
                $headers = [
                    'Content-Type' => 'application/json',
                    'file_name' => 'attachment; filename="' . $tps->file . '"',
                    'file_size' => $fileSize,                
                ];
                
                return response()->download($pathToFile, $tps->file,$headers);
            }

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
