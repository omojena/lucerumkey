<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;

use App\Models\ResultFiles;
use App\Http\Requests\StoreResultFilesRequest;
use App\Http\Requests\UpdateResultFilesRequest;
use App\Http\Resources\ResultFilesResource;
use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\Study;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class ResultFilesController extends Controller
{
    use PaginationTrait;
    
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        	// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $resultFiles = ResultFiles::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                            ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $resultFiles = ResultFiles::where('is_deleted', false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            if ($resultFiles->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This model is associated with a company'
                ]);
            } 
            return ResultFilesResource::collection($resultFiles);
        
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'    => ['required','integer','unique:result_files,analysis_id',Rule::exists('analyses', 'id')],
                'filepath'      => 'nullable',
                'studyversion'  => ['nullable','integer'],
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else {
                
                $resultFiles = new ResultFiles();
                $resultFiles->study_id          = $request->studyid;
                $resultFiles->analysis_id       = $request->analysisid;
                $resultFiles->studyversion       = $request->studyversion;
                $resultFiles->filepath          = $request->filepath;
                $resultFiles->createdby         = Auth::user()->id;
                $resultFiles->lastupdatedby     = Auth::user()->id;
                $resultFiles->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $resultFiles->save();
        
                return response()->json([
                    "success" => true,
                    "resultFiles" => $resultFiles->id,
                    "msg" => "Created successfully"
                ], Response::HTTP_CREATED);    
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    /**
     * Display the specified resource.
     */
    public function show(ResultFiles $resultfile)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $resultFiles = ResultFiles::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                            ->where('id', $resultfile->id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $resultFiles = ResultFiles::where('is_deleted', false)->where('id', $resultfile->id)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($resultFiles->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection(collect($resultFiles));

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){ 
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
            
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
            $resultFiles = ResultFiles::findOrFail($request->resultfile);
            
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'       => ['required','integer',Rule::exists('studies', 'id')],
                'analysisid'    => ['required','integer', Rule::unique('result_files', 'analysis_id')->ignore($resultFiles->id), Rule::exists('analyses', 'id'),],
                'studyversion'  => ['nullable','integer'],
                'filepath'      => 'nullable',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }

            if ($study->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "msg" => "This user does not have an associated company."
                ], Response::HTTP_NOT_FOUND);
            } elseif (!$study->locked || ($study->locked && $study->lockedby == Auth::user()->id)) {
                $resultFiles->study_id          = $request->studyid;
                $resultFiles->analysis_id       = $request->analysisid;
                $resultFiles->studyversion      = $request->studyversion;
                $resultFiles->filepath      = $request->filepath;
                $resultFiles->lastupdatedby = Auth::user()->id;
                $resultFiles->ownercompany  = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $resultFiles->save();

                return response()->json([
                    "success" => true,
                    "resultFiles" => $resultFiles->id,
                    "message" => "Updated successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }    
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }            
    }
    /**
     * Remove the specified resource from storage.
    */
    public function destroy(Request $request)
    {
        try {
            $resultFiles = ResultFiles::Where('is_deleted', false)->findOrFail($request->resultfile);
            //$resultFiles->is_deleted = true;
            //$resultFiles->deleted_at = Carbon::now();
            Storage::delete('public/' . $resultFiles->filepath); 
            
            $resultFiles->delete();

            return response()->json([
                "success" => true,
                "resultFiles" => $resultFiles->id,
                "message" => "Deleted successfully"
            ], 200);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch(\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    public function getBy_StudyId(Request $request){
        $resultFiles = ResultFiles::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)->paginate($paginationParams['per_page']);
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => false,
                'message' => 'Not found records'
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        } 
    }
    public function getAll_StudyId(){
        $resultFiles = ResultFiles::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')->paginate($paginationParams['per_page']);
        if ($resultFiles->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => false,
                'message' => 'Not found records'
            ], Response::HTTP_NOT_FOUND);
        } else {
            // El registro no está vacío, devolver los recursos
            return ResultFilesResource::collection($resultFiles);
        }
    }

    /**
     * Upload file by study associated
     */
    public function upLoad_file_Result(Request $request)
    { 
        try {
            $validator = Validator::make($request->all(), [
                'analysisid'    => ['required','integer',Rule::exists('analyses', 'id')],
                'file'          => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR);
            }           

            $existingFile = ResultFiles::where('analysis_id', $request->analysisid)->first();
            $analysisRequests = AnalysisRequest::whereIn('id', function($query) use ($request) {
                    $query->select('request_id')
                    ->from('analyses')
                    ->where('id', $request->analysisid);
            })->first();
            $analysis = Analysis::find($request->analysisid);        
            
            if ($existingFile) {
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->filepath);
                $existingFile->delete();                
                // Actualiza los datos del registro existente
                $existingFile->analysis_id       = $request->analysisid;    
                $existingFile->study_id         = $analysisRequests->study_id;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('ResultFiles/study'. $analysisRequests->study_id .'/analysis'. $request->analysisid, $existingFile->file, 'public');
                $existingFile->filepath         = $newFilePath;
                $existingFile->filesize         = Storage::disk('public')->size($existingFile->filepath);    	
                $existingFile->createdby        = Auth()->user()->id;
                $existingFile->ownercompany     = Auth()->user()->id;
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();

                /**Changing the status of study */
                $analysis->state = "Completed";
                $analysis->save();
                /**Changing the status of study */
                $study = Study::find($analysisRequests->study_id); 
                $study->state = "Analysis requested";
                $study->save();

                return response()->json([
                    'success'   => true,
                    "idfile"    => $existingFile->id,
                    "message"   => "the existing file has been modified and saved successfully"
                ], Response::HTTP_OK);
            } else {
                // El registro no existe, crea uno nuevo */
                $newFile = new ResultFiles();
                $newFile->analysis_id   = $request->analysisid;
                $newFile->study_id      = $analysisRequests->study_id; 
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFilePath            = $request->file('file')->storeAs('ResultFiles/study'. $analysisRequests->study_id .'/analysis'. $request->analysisid, $newFile->file, 'public');
                $newFile->filepath      = $newFilePath;
                $newFile->filesize     = Storage::disk('public')->size($newFile->filepath);    	
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = Auth()->user()->id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();

                /**Changing the status of study */
                $analysis->state = "Completed";
                $analysis->save();
                /**Changing the status of study */
                $study = Study::find($analysisRequests->study_id);
                $study->state = "Analysis requested";
                $study->save();
                                
                return response()->json([
                    'success'   => true,
                    'path'      => $newFile->file, 
                    "idfile"    => $newFile->id,
                    "message"   => "ResultFiles File uploaded successfully"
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
    public function download_file_Result($id)
    {
        try {
            $tps = ResultFiles::Where('id',$id)->first();
                        
            if($tps)
            {                
                $pathToFile = Storage::path('public/'.$tps->filepath);
                $fileSize = Storage::disk('public')->size($tps->filepath);
                $headers = [
                    'Content-Type'  => 'application/json',
                    'file_name'     => 'attachment; filename="' . $tps->file . '"',
                    'id_file'       => $tps->id,
                    'file_size'     => $fileSize * 8,                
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

    /**
     * Get Result files by analysis id 
     */
    public function getResultFilesbyAnalysis(Request $request){
        try {
            $resultfile = ResultFiles::where('is_deleted',false)->Where('analysis_id',$request->analysis)->paginate($paginationParams['per_page']);
            if ($resultfile->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'This model is empty'
                ]);
            } else {
                return ResultFilesResource::collection($resultfile);
            }
        } catch (\Throwable $th) {
            throw $th;
        }catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found"
            ], Response::HTTP_NOT_FOUND);
        }    
        


    }
}
