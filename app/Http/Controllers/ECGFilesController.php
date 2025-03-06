<?php

namespace App\Http\Controllers;

use App\Models\ECGFiles;
use App\Http\Requests\StoreECGFilesRequest;
use App\Http\Requests\UpdateECGFilesRequest;
use App\Http\Resources\ECGFilesResource;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ECGFilesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        try{
            $ecg = ECGFiles::Where('is_deleted',false)->get();
            if ($ecg->isEmpty()) {
                return response()->json([
                    "success" => false,
                    "message" => "This model is empty"
                ], Response::HTTP_OK);                
            }
            return ECGFilesResource::collection($ecg);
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
                $ecg = new ECGFiles();
                $ecg->study_id         = $request->studyid;
                $ecg->file             = $request->file;
                $ecg->path             = $request->path;
                $ecg->createdby        = Auth()->user()->id;
                $ecg->lastupdatedby    = Auth()->user()->id;
                $ecg->ownercompany     = Auth()->user()->id;
                $ecg->save();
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
            $ecg = ECGFiles::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)
                            ->where('id',$request->ecg)->get();
            return ECGFilesResource::collection($ecg);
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
            $validator = Validator::make($request->all(),[
                'studyid' => ['required','integer',Rule::exists('studies', 'id')],
                'file'    => "required|file",
                'path'    => "required"
            ]);

            $ecg = ECGFiles::findorfail($request->ecg);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); 
            } else {
                $ecg->study_id         = $request->studyid;
                $ecg->file             = $request->file;
                $ecg->path             = $request->path;
                $ecg->createdby        = Auth()->user()->id;
                $ecg->lastupdatedby    = Auth()->user()->id;
                $ecg->ownercompany     = Auth()->user()->id;
                $ecg->save();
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
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                'studyid' => ['required','integer',Rule::exists('studies', 'id')],
            ]);

            $ecg = ECGFiles::findorfail($request->ecg);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); 
            } else {
                Storage::delete('public/' . $ecg->path); 
                $ecg->delete();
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
     * Upload file 
     */
    public function upLoad_file_ECG(Request $request)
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

            $existingFile = ECGFiles::where('study_id', $request->studyid)->first();
            
            if ($existingFile) {
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->filepath);
                $existingFile->delete();                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->studyid;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('ECGFiles/study'. $request->studyid.'/analysis'. $existingFile->analysis_id, $existingFile->file, 'public');
                $existingFile->filepath         = $newFilePath;
                $existingFile->createdby        = Auth()->user()->id;
                $existingFile->ownercompany     = Auth()->user()->id;
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();

                return response()->json([
                    'success'   => true,
                    "idfile"    => $existingFile->id,
                    "message"   => "the existing file has been modified and saved successfully"
                ], Response::HTTP_OK);
            } else {
                // El registro no existe, crea uno nuevo */
                $newFile = new ECGFiles();
                $newFile->study_id      = $request->studyid;
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('ECGFiles/study'. $request->studyid.'/analysis'. $newFile->analysis_id, $newFile->file, 'public');
                $newFile->filepath      = $newFilePath;
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = Auth()->user()->id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();
                                
                return response()->json([
                    'success'   => true,
                    'path'      => $newFile->file, 
                    "idfile"    => $newFile->id,
                    "message"   => "ECG File uploaded successfully"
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
     * Download
     */
    public function download_file_ECG($studyid)
    {
        try {
            $tps = ECGFiles::where('study_id', $studyid)->first();
                        
            if($tps)
            {
                
            $pathToFile = Storage::path('public/'.$tps->filepath);
            $fileSize = Storage::disk('public')->size($tps->filepath);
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
