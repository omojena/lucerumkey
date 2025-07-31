<?php

namespace App\Http\Controllers;

use App\Models\TimeofDosageFile;
use App\Http\Requests\StoreTimeofDosageFileRequest;
use App\Http\Requests\UpdateTimeofDosageFileRequest;
use App\Http\Resources\TimeofDosageFileResource;
use App\Models\Study;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class TimeofDosageFileController extends Controller
{
    use PaginationTrait;
    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $TimeofDosageFile = TimeofDosageFile::Where('is_deleted',false)->Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $TimeofDosageFile = TimeofDosageFile::Where('is_deleted',false)->Where('is_deleted',false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            if ($TimeofDosageFile->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "This model is empty"
                ], Response::HTTP_OK);                
            }
            return TimeofDosageFileResource::collection($TimeofDosageFile);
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
                'studyid' => ['required','integer',Rule::exists('studies', 'id')],
                'file'    => "required|file",
                'path'    => "required"
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); 
            } else {
                $TimeofDosageFile = new TimeofDosageFile();
                $TimeofDosageFile->study_id         = $request->studyid;
                $TimeofDosageFile->file             = $request->file;
                $TimeofDosageFile->path             = $request->path;
                $TimeofDosageFile->createdby        = Auth()->user()->id;
                $TimeofDosageFile->lastupdatedby    = Auth()->user()->id;
                $TimeofDosageFile->ownercompany     = Auth()->user()->company_id;
                $TimeofDosageFile->save();

                return response()->json([
                    "success" => true,
                    "TimeOfDosageFile" => $TimeofDosageFile->id,
                    "message" => "Time of Dosage file created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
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
                $studyConfig = TimeofDosageFile::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('Study')->findorfail($request->time_of_dosage_file);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyConfig = TimeofDosageFile::Where('is_deleted',false)->with('Study')->findorfail($request->time_of_dosage_file);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            // El registro no está vacío, devolver los recursos
            return TimeofDosageFileResource::collection(collect([$studyConfig]));
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        }
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $TimeofDosageFile = TimeofDosageFile::findorfail($request->time_of_dosage_file);
            $validator = Validator::make($request->all(),[
                'study'     => ['required','integer',Rule::exists('studies', 'id')],
                'file'      => "nullable",
                'path'      => "required"
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }else{
                $TimeofDosageFile->study_id         = $request->study;
                $TimeofDosageFile->file             = $request->file;
                $TimeofDosageFile->path             = $request->path;
                $TimeofDosageFile->lastupdatedby    = Auth()->user()->id;
                $TimeofDosageFile->ownercompany     = Auth()->user()->company_id;
                $TimeofDosageFile->save();

                return response()->json([
                    "success" => true,
                    "TimeOfDosageFile" => $TimeofDosageFile->id,
                    "message" => "Time of Dosage file updated successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); 
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $TimeofDosageFile = TimeofDosageFile::findorfail($request->time_of_dosage_file);
            Storage::delete('public/' . $TimeofDosageFile->path); 
            $TimeofDosageFile->delete();

            return response()->json([
                "success" => true,
                "TimeofDosageFileid" => $TimeofDosageFile->id,
                "message" => "Time of Dosage file deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }
    }
    /**
     * Upload file by study associated
     */
    public function upLoad_file_Dosage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'   => ['required','integer',Rule::exists('studies', 'id')],
                'file'      => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }           

            $existingFile = TimeofDosageFile::where('study_id', $request->studyid)->first();
            
            if ($existingFile) {
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->path);
                $existingFile->delete();                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->studyid;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('TimeofDosage/'. $request->studyid, $existingFile->file, 'public');
                $existingFile->path             = $newFilePath;
                $existingFile->filesize         = Storage::disk('public')->size($existingFile->path);    	
                $existingFile->createdby        = Auth()->user()->id;
                $existingFile->ownercompany     = Auth()->user()->company_id;
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();

                return response()->json([
                    'success'   => true,
                    "idfile"    => $existingFile->id,
                    "message"   => "the existing file has been modified and saved successfully"
                ], Response::HTTP_OK);
            } else {
                // El registro no existe, crea uno nuevo */
                $newFile = new TimeofDosageFile();
                $newFile->study_id      = $request->studyid;
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('TimeofDosage/'. $request->studyid, $newFile->file, 'public');
                $newFile->path          = $newFilePath;
                $newFile->filesize      = Storage::disk('public')->size($newFile->path);    	
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = Auth()->user()->company_id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();
                                
                return response()->json([
                    'success'   => true,
                    'path'      => $newFile->file, 
                    "idfile"    => $newFile->id,
                    "message"   => "Time of Dosage File uploaded successfully"
                ], Response::HTTP_OK);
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
     * Download Dicoms by study associated
     */
    public function download_file_study($studyid)
    {
        try {
            $tps = TimeofDosageFile::where('study_id', $studyid)->first();
                        
            if($tps)
            {
                
            $pathToFile = Storage::path('public/'.$tps->path);
            $fileSize = Storage::disk('public')->size($tps->path);
                $headers = [
                    'Content-Type' => 'application/json',
                    'file_name' => 'attachment; filename="' . $tps->file . '"',
                    'id_file' => $tps->id,
                    'file_size' => $fileSize * 8,                
                ];                
                return response()->download($pathToFile, $tps->file,$headers);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }   
}

