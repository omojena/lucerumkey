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

class TimeofDosageFileController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try {
            $TimeofDosageFile = TimeofDosageFile::all();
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
                'studyid' => "required|integer",
                'file'    => "required|file",
                'path'    => "required"
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); // Código de estado 422
            } else {
                $TimeofDosageFile = new TimeofDosageFile();
                $TimeofDosageFile->study_id         = $request->studyid;
                $TimeofDosageFile->file             = $request->file;
                $TimeofDosageFile->path             = $request->path;
                $TimeofDosageFile->createdby        = Auth()->user()->id;
                $TimeofDosageFile->lastupdatedby    = Auth()->user()->id;
                $TimeofDosageFile->ownercompany     = Auth()->user()->id;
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
            $studyConfig = TimeofDosageFile::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$request->time_of_dosage_file)->first();
            // El registro no está vacío, devolver los recursos
            return TimeofDosageFileResource::collection(collect([$studyConfig]));
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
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
                'study' => "required|integer",
                'file'    => "nullable",
                'path'    => "required"
            ]);

            $TimeofDosageFile->study_id         = $request->study;
            $TimeofDosageFile->file             = $request->file;
            $TimeofDosageFile->path             = $request->path;
            $TimeofDosageFile->lastupdatedby    = Auth()->user()->id;
            $TimeofDosageFile->ownercompany     = Auth()->user()->id;
            $TimeofDosageFile->save();

            return response()->json([
                "success" => true,
                "TimeOfDosageFile" => $TimeofDosageFile->id,
                "message" => "Time of Dosage file updated successfully"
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
                'studyid'   => 'required|integer',
                'file'      => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            }           

            $existingFile = TimeofDosageFile::where('study_id', $request->studyid)->where('file', $request->file('file')->getClientOriginalName())->first();
            
            if ($existingFile) {
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->path);                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->studyid;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('TimeofDosage/'. $request->studyid, $existingFile->file, 'public');
                $existingFile->path             = $newFilePath;
                $existingFile->createdby        = Auth()->user()->id;
                $existingFile->ownercompany     = Auth()->user()->id;
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();

                return response()->json([
                    'success' => true,
                    "message" => "the existing file has been modified and saved successfully"
                ], Response::HTTP_OK);
            } else {
                // El registro no existe, crea uno nuevo */
                $newFile = new TimeofDosageFile();
                $newFile->study_id      = $request->studyid;
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('TimeofDosage'. $request->studyid, $newFile->file, 'public');
                $newFile->path          = $newFilePath;
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = Auth()->user()->id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();
                                
                return response()->json([
                    'path'      => $newFile->file, 
                    "message"   => "Time of Dosage File uploaded successfully"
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
     * Download Dicoms by study associated
     */
    public function download_file_study(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'   => 'required|integer',
                'file'      => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            } 
            $tps = TimeofDosageFile::where('study_id', $request->studyid)->where('file',$request->file)->first();
                        
            if($tps)
            {
                $pathToFile = Storage::path('public/TimeofDosage/' . $tps->file);
                $fileSize = Storage::disk('public')->size('TimeofDosage/'.$request->studyid . $tps->file);
                $headers = [
                    'Content-Type' => 'application/json',
                    'file_name' => 'attachment; filename="' . $tps->file . '"',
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

