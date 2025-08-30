<?php

namespace App\Http\Controllers;

use App\Models\ECGFiles;
use App\Http\Requests\StoreECGFilesRequest;
use App\Http\Requests\UpdateECGFilesRequest;
use App\Http\Resources\ECGFilesResource;
use App\Models\Study;
use App\Services\FileDownloadService;
use App\Services\FileUploadService;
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
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('Study')->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->with('Study')->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if($ecg->isEmpty()){
                return response()->json([],Response::HTTP_NO_CONTENT);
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
                'file'      => "required|file",
                'filepath'    => "required"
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
                $ecg->filepath          = $request->filepath;
                $ecg->createdby        = Auth()->user()->id;
                $ecg->lastupdatedby    = Auth()->user()->id;
                $ecg->ownercompany     = Auth()->user()->company_id;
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
            	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->with('Study')
                            ->findorfail($request->study_ecg_file);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->with('Study')
                            ->findorfail($request->study_ecg_file);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            $ecg = ECGFiles::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->with('Study')
                            ->findorfail($request->study_ecg_file);
            return ECGFilesResource::collection(collect([$ecg]));
            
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
                'filepath'    => "required"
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
                $ecg->filepath             = $request->filepath;
                $ecg->createdby        = Auth()->user()->id;
                $ecg->lastupdatedby    = Auth()->user()->id;
                $ecg->ownercompany     = Auth()->user()->company_id;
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
                'ecg' => ['required','integer']
            ]);
            $ecg = ECGFiles::findorfail($request->ecg);
            $ecg->is_deleted = true;
            $ecg->save();
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_UNPROCESSABLE_ENTITY); 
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
    public function upLoad_file_ECG(Request $request, FileUploadService $fileUploadService)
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
                $fakeRequest = new Request(['ecg' => $existingFile->id]);
                $this->destroy($fakeRequest);
            }
            $study = Study::find($request->studyid);
            $id_table = ECGFiles::max('id') + 1;
            
            $result = $fileUploadService->uploadFile($request, 'ECGFiles', $request->studyid,$id_table);
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], $result['status']);
            }        
                // El registro no existe, crea uno nuevo */
                $newFile = new ECGFiles();
                $newFile->study_id      = $request->studyid;
                $newFile->file          = $result['filename'];
                $newFile->filepath      = $result['path'];
                $newFile->filesize      = $result['size'];
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = $study->ownercompany;
                $newFile->save();
                $study->study_ecg_file  = $request->get('studyid');
                $study->save();  
                                
                return response()->json([
                    'success'   => true,
                    'path'      => $newFile->filepath, 
                    "idfile"    => $newFile->id,
                    "message"   => "ECG File uploaded successfully"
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
     * Download
     */
    public function download_file_ECG($studyid, FileDownloadService $s3Service)
    {
        try {
            $tps = ECGFiles::where('study_id', $studyid)->first();
            
            if(!$tps)
            {
                return response()->json([
                        'success' => false,
                        'message' => 'ECG Files not found.'
                    ], 404);
            }
            // Llamar al servicio para descargar
            return $s3Service->downloadFile($tps->filepath,$tps->file);
            
            } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $th->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    } 
    
    public function ECGFileByStudyid(Request $request){
        try{
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->where('study_id',$request->studyid)
                                            ->Where('ownercompany', Auth::user()->company_id)
                                            ->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->where('study_id',$request->studyid)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            }    
            
            if($ecg->isEmpty()){
                return response()->json([],Response::HTTP_NO_CONTENT);
            }
            return ECGFilesResource::collection($ecg);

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
