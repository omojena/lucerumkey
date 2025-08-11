<?php

namespace App\Http\Controllers;

use App\Models\StudySubjectFile;
use App\Http\Requests\StoreStudySubjectFileRequest;
use App\Http\Requests\UpdateStudySubjectFileRequest;
use App\Models\Study;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StudySubjectFileController extends Controller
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
                $studysubject = StudySubjectFile::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studysubject = StudySubjectFile::Where('is_deleted',false)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                        
            if ($studysubject->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "This model is empty"
                ], Response::HTTP_NO_CONTENT);                
            }
                return $studysubject;
            
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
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
                $studysubject = new StudySubjectFile();
                $studysubject->study_id         = $request->studyid;
                $studysubject->file             = $request->file;
                $studysubject->path             = $request->path;
                $studysubject->createdby        = Auth()->user()->id;
                $studysubject->lastupdatedby    = Auth()->user()->id;
                $studysubject->ownercompany     = Auth()->user()->company_id;
                $studysubject->save();

                return response()->json([
                    "success" => true,
                    "message" => "Study Subject file created successfully"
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
    public function show(StudySubjectFile $studySubjectFile)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
               $studysubject = StudySubjectFile::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studysubject = StudySubjectFile::Where('is_deleted',false)->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                        
            return $studysubject;
        } catch (\Throwable $th) {
            throw $th;
        }
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /** 
     * deleted file by study id 
     */
    public function deleteFileByStudyid(Request $request){
        try {
            $validator = Validator::make($request->all(), [
                'studyid' => ['required','integer',Rule::exists('studies','id')],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            }  
            
            $studyid = $request->studyid;
            $study = Study::find($request->studyid);
            $study->batchfileaddress  = null;
            $study->save();   
            $file = StudySubjectFile::where('study_id', $studyid)->first();
            Storage::delete('public/' . $file->path);
            $file->delete();

            return response()->json([
                "success" => true,
                "message" => "File deleted successfully"
            ], Response::HTTP_OK);

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while deleted file: ' . $e->getMessage()
            ], 500);
        }        
    }

    public function upLoad_file_studyId(Request $request)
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

            $existingFile = StudySubjectFile::where('study_id', $request->study)->first();
            $study = Study::find($request->study);

            if ($existingFile) {
                // El registro existe
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->path);
                $existingFile->delete();
                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->study;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('FilesStudy', $existingFile->file, 'public');
                $existingFile->path             = $newFilePath;
                $existingFile->filesize         = Storage::disk('public')->size($existingFile->path);    	
                $fullFilePath                   = storage_path('app/public/' . $newFilePath);
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->ownercompany     = $study->ownercompany;
                $existingFile->save();
                
                // Se le pasa aqui la url completa donde se guarda el fichero subido */
                $study->batchfileaddress        = $request->get('study');
                $study->save();           
                
                return response()->json([
                    'success' => true,
                    "message" => "the existing file has been modified and saved successfully"
                ]);
            } else {
                // El registro no existe, crea uno nuevo */
                $newFile = new StudySubjectFile();
                $newFile->study_id      = $request->study;
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('FilesStudy', $newFile->file, 'public');
                $newFile->path          = $newFilePath;
                $newFile->filesize     = Storage::disk('public')->size($newFile->path);    	
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany     = $study->ownercompany;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();
                // Se le pasa aqui la url completa donde se guarda el fichero subido */
                $study->batchfileaddress  = $request->get('study');
                $study->save();
                
                return response()->json([
                    "success" => true,
                    'path' => $newFile->file, 
                    "message" => "File uploaded successfully"
                ]);
            }            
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
    public function download_file_study($studyid)
    {
        try {
            $validator = Validator::make(['studyid' => $studyid], [
                'studyid' => ['required','integer',Rule::exists('studies','id')],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            } 
            $tps = StudySubjectFile::Where('study_id', $studyid)->first();
                        
            if($tps)
            {
                $pathToFile = Storage::path('public/FilesStudy/' . $tps->file);
                if (!Storage::disk('public')->exists('public/FilesStudy/' . $tps->file)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The file does not exist or is not accessible.'
                    ], 404);
                }
                $fileSize = Storage::disk('public')->size('FilesStudy/' . $tps->file);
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
    
    public function StudySubjectFileByStudyid(Request $request){
        try{
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $studysubject = StudySubjectFile::Where('is_deleted',false)->where('study_id',$request->studyid)
                                            ->Where('ownercompany', Auth::user()->company_id)
                                            ->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studysubject = StudySubjectFile::Where('is_deleted',false)->where('study_id',$request->studyid)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            }    
            
            if($studysubject->isEmpty()){
                return response()->json([],Response::HTTP_NO_CONTENT);
            }

            return $studysubject;
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred : ' . $e->getMessage()
            ], 500);
        } 
    }
}
