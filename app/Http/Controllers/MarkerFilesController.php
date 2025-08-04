<?php
/**14/9/1993 */
namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/marker-files")
 */
use App\Http\Resources\MarkerFilesResource;
use App\Models\EEG;
use App\Models\MarkerFiles;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class MarkerFilesController extends Controller
{
    use PaginationTrait;
    public function GetMarkerFileById(Request $request){
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $markerfile = MarkerFiles::Where('is_deleted',false)->where('id',$request->id)
                                        ->where('ownercompany',Auth()->user()->company_id)
                                        ->firstOrFail();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $markerfile = MarkerFiles::Where('is_deleted',false)->where('id',$request->id)                                        
                                        ->firstOrFail();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                return MarkerFilesResource::collection([$markerfile]);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }

    /**
     * Get Marker File Metadata by EEG ID
     */
    public function GetMarkerFileEeg(Request $request)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $markerfile = MarkerFiles::Where('is_deleted',false)->
                                        where('eeg_id',$request->eegId)->where('ownercompany',Auth()->user()->company_id)
                                        ->firstOrFail();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $markerfile = MarkerFiles::Where('is_deleted',false)->
                                        where('eeg_id',$request->eegId)
                                        ->firstOrFail();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            $resource = new MarkerFilesResource($markerfile);
            return $resource->GetMarkertbyEeg();
                    
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    /**
     * Hard Delete Marker File by Marker File ID
     */
    public function destroy(Request $request){
        try{
            $markerfile = MarkerFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)
                                    ->where('id',$request->id)
                                    ->firstOrFail();
            Storage::delete('public/' . $markerfile->filepath);
            $markerfile->delete();

            return response()->json([
                "success" => true,
                "message" => "MarkerFile deleted successfully"
            ], Response::HTTP_NO_CONTENT);

        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'MarkerFile not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while deleted file: ' . $e->getMessage()
            ], 500);
        } catch (\Throwable $th) {
            throw $th;
        }            
    }  
    /**
     * Hard Delete Marker File by EEG ID
     *  */ 
    public function destroyByEEG(Request $request){
        try{
            $markerfile = MarkerFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)
                                    ->where('eeg_id',$request->eegId)
                                    ->firstOrFail();
            Storage::delete('public/' . $markerfile->filepath);
            $markerfile->delete();
            
            return response()->json([
                "success" => true,
                "message" => "MarkerFile deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'MarkerFile not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while deleted file: ' . $e->getMessage()
            ], 500);
        } catch (\Throwable $th) {
            throw $th;
        }            
    }  

    /**
     * UploadMarkerFile
     */
    public function UploadMarkerFile(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'eegid' => ['required','integer',Rule::exists('e_e_g_s','id')],
                'file'  => 'required|file', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            }
            $studyid= EEG::where('is_deleted', false)
                            ->where('id', $request->eegid)
                            ->value('study_id');

                if (is_null($studyid)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No se encontró study_id para el EEG proporcionado.'
                    ], 404);
                }
            $existingFile = MarkerFiles::where('eeg_id', $request->eegid)->where('file', $request->file('file')->getClientOriginalName())->first();            
            if ($existingFile) {
                // El registro existe
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->filepath);
                $existingFile->delete();
                // Actualiza los datos del registro existente
                $existingFile->eeg_id        = $request->eegid;
                $existingFile->study_id        = $studyid;
                $existingFile->file          = $request->file('file')->getClientOriginalName();
                $existingFile->filetype      = $request->file('file')->getClientOriginalExtension();
                $existingFile->filesize      = $request->file('file')->getSize();
                $newFilePath                 = $request->file('file')->storeAs('MarkerFiles/eeg'. $request->eegid, $existingFile->file, 'public');
                $existingFile->filepath      = $newFilePath;
                $existingFile->createdby     = Auth()->user()->id;
                $existingFile->ownercompany  = Auth()->user()->company_id;
                $existingFile->save();
                
                return response()->json([
                    'success' => true,
                    'data'      => MarkerFilesResource::collection(collect([$existingFile])), 
                    "message" => "the existing file has been modified and saved successfully"
                ]);
            } else {
                // El registro no existe, crea uno nuevo */
                $newFile = new MarkerFiles();
                $newFile->eeg_id        = $request->eegid;
                $newFile->study_id        = $studyid;
                $newFile->file          = $request->file('file')->getClientOriginalName();
                $newFile->filetype      = $request->file('file')->getClientOriginalExtension();
                $newFile->filesize      = $request->file('file')->getSize();
                $newFilePath            = $request->file('file')->storeAs('MarkerFiles/eeg'. $request->eegid, $newFile->file, 'public');
                $newFile->filepath      = $newFilePath;
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = Auth()->user()->company_id;
                $newFile->save();
                                
                return response()->json([
                    "success"   => true,
                    'data'      => MarkerFilesResource::collection(collect([$newFile])), 
                    "message"   => "File uploaded successfully"
                ], Response::HTTP_CREATED);    
            }
        } catch (QueryException $e){
            if ($e->getCode() === '23505') { 
                return response()->json([
                    "success" => false,
                    "message" => "marker file already has a file assigned."
                ], Response::HTTP_CONFLICT);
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
     * Download Marker File by Marker File ID
     */
    public function DownloadFileMarker($id)
    {
        try {
            $validator = Validator::make(['id' => $id], [
                'id' => 'required|integer',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            } 
            $tps = MarkerFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)
                                ->Where('id',$id)->firstOrFail();
                        
            if($tps)
            {                
                $pathToFile = Storage::path('public/'.$tps->filepath);
                $fileSize = Storage::disk('public')->size($tps->filepath);
                // Obtener el tipo MIME basado en la extensión
                $mimeType = Storage::mimeType('public/'.$tps->filepath);
                $headers = [
                    'Content-Type'  => $mimeType,
                    'file_name'     => 'attachment; filename="' . $tps->file . '"',
                    'id_file'       => $tps->id,
                    'file_size'     => $fileSize * 8,                
                ];                
                return response()->download($pathToFile, $tps->file,$headers);
                
            }

        } catch(ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'MarkerFile not found.'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], 500);
        } 
    } 

    /**
     * Download Marker File by Marker File EEG
     */
    public function DownloadFileMarkerByEEG($eegId)
    {
        try {
            $validator = Validator::make(['eegId' => $eegId], [
                'eegId' => ['required','integer',Rule::exists('e_e_g_s','id')],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            } 
            $tps = MarkerFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)->
                                Where('eeg_id',$eegId)->firstOrFail();
                        
            if($tps)
            {                
                $pathToFile = Storage::path('public/'.$tps->filepath);
                $fileSize = Storage::disk('public')->size($tps->filepath);
                // Obtener el tipo MIME basado en la extensión
                $mimeType = Storage::mimeType('public/'.$tps->filepath);
                $headers = [
                    'Content-Type'  => $mimeType,
                    'file_name'     => 'attachment; filename="' . $tps->file . '"',
                    'id_file'       => $tps->id,
                    'file_size'     => $fileSize * 8,                
                ];                
                return response()->download($pathToFile, $tps->file,$headers);
                
            }

        } catch(ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'MarkerFile not found.'
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], 500);
        } 
    } 

    public function GetMarkerFileByStudy(Request $request){
            try{
                $markerfile = MarkerFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)->
                                Where('study_id',$request->studyId)->paginate($paginationParams['per_page']);
                $result = $markerfile->map(function ($file) {
                    $resource = new MarkerFilesResource($file);
                    return $resource->GetMarkertbyStudy();
                });

                return response()->json($result);
            } catch (\Throwable $th) {
                throw $th;
            }
    }
}
