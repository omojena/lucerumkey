<?php

namespace App\Http\Controllers;

use App\Models\PetitionFiles;
use App\Http\Resources\PetitionFilesResource;
use App\Services\FileDownloadService;
use App\Services\FileUploadService;
use App\Services\RenameFileService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PetitionFilesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'study_petition_id'     => 'nullable|integer',
            'createdBy'     => 'nullable|integer',
            'ownerCompany'  => 'nullable|integer',
            'createdAfter'  => 'nullable|date|after_or_equal:createdBefore',
            'createdBefore' => 'nullable|date',
            'id'            => 'nullable',
            'valid'         => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->stream(function () use ($validator) {
                echo json_encode([
                    'error' => 'Error de validación',
                    'messages' => $validator->errors(),
                ]);
            }, 422, [
                'Content-Type' => 'application/json',
                'Content-Disposition' => 'attachment; filename="error.json"',
            ]);
        }

        try {
            $query = PetitionFiles::query();
            $createdBefore = $request->filled('createdBefore') ? Carbon::parse($request->createdBefore)->startOfDay() : null;
            $createdAfter = $request->filled('createdAfter') ? Carbon::parse($request->createdAfter)->endOfDay() : null;

            // Aplica los filtros
            if ($request->filled('study_petition_id')) {
                $query->where('study_petition_id', $request->study_petition_id);
            }            
            if ($createdBefore) {
                $query->where('created_at', '<=', $createdBefore);
            }
            if ($createdAfter) {
                $query->where('created_at', '>=', $createdAfter);
            }
            if ($request->filled('filetype')) {
                $query->where('filetype', $request->filetype);
            }
            if ($request->filled('valid')) {
                $query->where('valid', $request->valid);
            }
            if ($request->filled('name')) {
                $query->where('file', $request->name);
            }
            if ($request->filled('createdBy')) {
                $query->where('createdby', $request->createdBy);
            }
            if ($request->filled('ownerCompany')) {
                $query->where('ownercompany', $request->ownerCompany);
            }
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $query->where('is_deleted', false);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }
            // Verifica si hay resultados
            $petitionFiles = $query->get();
            // Si no hay resultados, retorna un mensaje de error
            if ($petitionFiles->isEmpty()) {
                return response()->json([
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT);
            }
            // Retorna los resultados
            return PetitionFilesResource::collection($petitionFiles);

        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'petitionFiles not found.'
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while fetching petition files: ' . $e->getMessage()
            ], 500);
        }

    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try{
            if (Auth::user()->role == 4) {
                $petitionFiles = PetitionFiles::where('is_deleted',false)->where('id',$request->study_petitions_file)->get();
                if($petitionFiles->isEmpty()){
                    return response()->json([ 
                        "success" => false,
                        'message' => 'This model is Empty'
                    ], Response::HTTP_NO_CONTENT );
                } else {
                    return PetitionFilesResource::collection($petitionFiles);
                }
        }
            $petitionFiles = PetitionFiles::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                            where('id',$request->study_petitions_file)->get();
            if($petitionFiles->isEmpty()){
                return response()->json([ 
                    "success" => false,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT );
            } else {
                return PetitionFilesResource::collection($petitionFiles);
            }
        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'petitionFiles not found.'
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
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try{
            $petitionFiles = PetitionFiles::byUserRole()
                                    ->where('id',$request->study_petitions_file)
                                    ->firstOrFail();             
            
            if (!Storage::disk('s3')->exists($petitionFiles->filepath)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The file does not exist or is not accessible.'
                    ], 404);
            }
            $petitionFiles->is_deleted = true;
            $petitionFiles->save();
            
            return response()->json([
                "success" => true,
                "message" => "petitionFiles deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'petitionFiles not found.'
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

    public function upLoad_file_petition(Request $request, FileUploadService $fileUploadService)
    { 
        try {
            $validator = Validator::make($request->all(), [
                'studypetitionid' => ['required','integer',Rule::exists('study_petitions','id')],
                'file'            => 'required|file|mimes:zip,rar,7z', 
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error:',
                    'messages' => $validator->errors(),
                ], 422);
            }           
            $existingFile = PetitionFiles::where('study_petition_id', $request->studypetitionid)->first();
            $id_table = PetitionFiles::max('id') + 1;
            //Subida de fichero y guardar registro */                
            $result = $fileUploadService->uploadFile($request, 'PetitionFiles', $request->studypetitionid,$id_table);
            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message']
                ], $result['status']);
            }
            // Guardar en base de datos
            $newFile = new PetitionFiles();
            $newFile->study_petition_id = $request->studypetitionid;
            $newFile->file              = $result['filename'];
            $newFile->filetype          = $result['extension'];
            $newFile->filepath          = $result['path'];
            $newFile->filesize          = $result['size'];    	
            $newFile->createdby         = Auth()->user()->id;
            $newFile->lastupdatedby     = Auth()->user()->id;
            $newFile->ownercompany      = Auth()->user()->company_id;
            $newFile->save();

            return response()->json([
                "success" => true,
                "id"      => $newFile->id,
                "path"    => $newFile->filepath, 
                "url"     => $result['url'],
                "message" => "File uploaded successfully"
            ]);
                    
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while upload the file: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 500
        }  
    }

    public function DownloadFilePetition($study_petitions_file,FileDownloadService $s3Service)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $tps = PetitionFiles::where('is_deleted',false)->where('ownercompany',Auth()->user()->company_id)->
                                Where('id',$study_petitions_file)->firstOrFail();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $tps = PetitionFiles::where('is_deleted',false)->
                                Where('id',$study_petitions_file)->firstOrFail();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }
            
            if (!$tps) {
                return response()->json([
                    'success' => false,
                    'message' => 'Petition Files not found.'
                ], 404);
            }            
            // Llamar al servicio para descargar
            return $s3Service->downloadFile($tps->filepath,$tps->file);
        }
         catch(ModelNotFoundException $e){
            return response()->json([
                'success' => false,
                'message' => 'Petitios Files not found.'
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
}
