<?php

namespace App\Http\Controllers;

use App\Models\TimeofDosageFile;
use App\Http\Requests\StoreTimeofDosageFileRequest;
use App\Http\Requests\UpdateTimeofDosageFileRequest;
use App\Http\Resources\TimeofDosageFileResource;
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

class TimeofDosageFileController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            
            $TimeofDosageFile = TimeofDosageFile::with('Study')->get();
            
            if ($TimeofDosageFile->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "This model is empty"
                ], Response::HTTP_NO_CONTENT);                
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
                $studyConfig = TimeofDosageFile::With('Study')->findorfail($request->time_of_dosage_file);
            
            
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
            
            if (!Storage::disk('s3')->exists($TimeofDosageFile->path)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The file does not exist or is not accessible.'
                    ], 404);
            }
            $TimeofDosageFile->is_deleted = true;
            $TimeofDosageFile->save();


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
    public function upLoad_file_Dosage(Request $request,FileUploadService $fileUploadService)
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
                $fakeRequest = new Request(['time_of_dosage_file' => $existingFile->id]);
                $this->destroy($fakeRequest);
            }
            
            /**Subida de fichero */
            $id_table = TimeofDosageFile::max('id') + 1;
            $result = $fileUploadService->uploadFile($request, 'TimeOfDosageFile', $request->studyid,$id_table);
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], $result['status']);
            }            
            // El registro no existe, crea uno nuevo */
            $newFile = new TimeofDosageFile();
            $newFile->study_id      = $request->studyid;
            $newFile->file          = $result['filename'];
            $newFile->path          = $result['path'];
            $newFile->filesize      = $result['size'];    	
            $newFile->createdby     = Auth()->user()->id;
            $newFile->ownercompany  = Auth()->user()->company_id;
            $newFile->save();
                            
            return response()->json([
                'success'   => true,
                'path'      => $newFile->path, 
                "idfile"    => $newFile->id,
                "message"   => "Time of Dosage File uploaded successfully"
            ], Response::HTTP_OK);
                        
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
    public function download_file_study($studyid, FileDownloadService $s3Service)
    {
        try {
            $tps = TimeofDosageFile::where('study_id', $studyid)->first();

            if(!$tps)
            {
                return response()->json([
                        'success' => false,
                        'message' => 'Time of Dosage found.'
                    ], 404);
            }
             // Llamar al servicio para descargar
            return $s3Service->downloadFile($tps->path,$tps->file);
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

