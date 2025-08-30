<?php
/**14/9/1993 */
namespace App\Http\Controllers;

use App\Http\Resources\MarkerFilesResource;
use App\Models\EEG;
use App\Models\MarkerFiles;
use App\Services\FileDownloadService;
use App\Services\FileUploadService;
use App\Services\RenameFileService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class MarkerFilesController extends Controller
{
    public function GetMarkerFileById(Request $request){
        try {
                $markerfile = MarkerFiles::Where('id',$request->id)->firstOrFail();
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
                $markerfile = MarkerFiles::Where('eeg_id',$request->eegId)->firstOrFail();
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
            if (!Storage::disk('s3')->exists($markerfile->filepath)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The file does not exist or is not accessible.'
                    ], 404);
            }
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
            if (!Storage::disk('s3')->exists($markerfile->filepath)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The file does not exist or is not accessible.'
                    ], 404);
            }
            $markerfile->is_deleted = True;
            $markerfile->save();
            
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
    public function UploadMarkerFile(Request $request, FileUploadService $fileUploadService)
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
                        'message' => 'No study_id was found for the provided EEG.'
                    ], 404);
                }
            $existingFile = MarkerFiles::where('eeg_id', $request->eegid)->where('file', $request->file('file')->getClientOriginalName())->first();            
            $id_table = MarkerFiles::max('id') + 1;
            //Subida de fichero y guardar registro */                
            $result = $fileUploadService->uploadFile($request, 'MarkerFiles', $request->eegid, $id_table);
            
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], $result['status']);
            }
            // El registro no existe, crea uno nuevo */
            $newFile = new MarkerFiles();
            $newFile->eeg_id        = $request->eegid;
            $newFile->study_id      = $studyid;
            $newFile->file          = $result['filename'];
            $newFile->filetype      = $result['extension'];
            $newFile->filesize      = $result['size'];
            $newFile->filepath      = $result['path'];
            $newFile->createdby     = Auth()->user()->id;
            $newFile->ownercompany  = Auth()->user()->company_id;
            $newFile->save();
                            
            return response()->json([
                "success"   => true,
                'data'      => MarkerFilesResource::collection(collect([$newFile])), 
                'url'       => $result['url'],
                "message"   => "File uploaded successfully"
            ], Response::HTTP_CREATED);    
            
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
    public function DownloadFileMarker($id, FileDownloadService $s3Service)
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
                return response()->json([
                    'success' => false,
                    'message' => 'MarkerFiles not found.'
                ], 404);
            }
            return $s3Service->downloadFile($tps->filepath,$tps->file);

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
                                Where('study_id',$request->studyId)->get();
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
