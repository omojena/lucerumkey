<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/study-subject-files")
 */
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
use App\Traits\PaginationTrait;

class StudySubjectFileController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/study-subject-files",
     *     summary="Get all study subject files",
     *     description="Returns a paginated list of study subject files with role-based access control",
     *     tags={"StudySubjectFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study subject files retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/StudySubjectFile")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No study subject files available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This model is empty")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $studysubject = StudySubjectFile::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studysubject = StudySubjectFile::Where('is_deleted',false)->paginate($paginationParams['per_page']);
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
                ], Response::HTTP_OK);                
            }
                return $studysubject;
            
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    
    /**
     * @OA\Post(
     *     path="/api/v1/study-subject-files",
     *     summary="Create a new study subject file",
     *     description="Creates a new study subject file record",
     *     tags={"StudySubjectFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid", "file"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="file",
     *                 type="string",
     *                 format="binary",
     *                 description="File to upload"
     *             ),
     *             @OA\Property(
     *                 property="path",
     *                 type="string",
     *                 description="File path (optional)",
     *                 example="/uploads/study-subject-files/"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Study subject file created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Study Subject file created successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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
     * @OA\Get(
     *     path="/api/v1/study-subject-files/{studySubjectFile}",
     *     summary="Get a specific study subject file",
     *     description="Returns the details of a specific study subject file by ID with role-based access control",
     *     tags={"StudySubjectFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studySubjectFile",
     *         in="path",
     *         description="Study subject file ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study subject file retrieved successfully",
     *         @OA\JsonContent(ref="#/components/schemas/StudySubjectFile")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study subject file not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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
            //throw $th;
        }
    }


    /**
     * @OA\Delete(
     *     path="/api/v1/study-subject-files/{studySubjectFile}",
     *     summary="Delete a study subject file",
     *     description="Permanently deletes a study subject file",
     *     tags={"StudySubjectFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studySubjectFile",
     *         in="path",
     *         description="ID of the study subject file to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Study subject file deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Study subject file not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try {
            
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/study-subject-files/delete-by-study",
     *     summary="Delete file by study ID",
     *     description="Deletes a study subject file associated with a specific study",
     *     tags={"StudySubjectFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"studyid"},
     *             @OA\Property(
     *                 property="studyid",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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

    /**
     * @OA\Post(
     *     path="/api/v1/study-subject-files/upload-by-study",
     *     summary="Upload file by study ID",
     *     description="Uploads a study subject file for a specific study",
     *     tags={"StudySubjectFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"study", "file"},
     *             @OA\Property(
     *                 property="study",
     *                 type="integer",
     *                 description="ID of the study",
     *                 example=1
     *             ),
     *             @OA\Property(
     *                 property="file",
     *                 type="string",
     *                 format="binary",
     *                 description="File to upload"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File uploaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File uploaded successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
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
    /**
     * @OA\Get(
     *     path="/api/v1/study-subject-files/download/{studyid}",
     *     summary="Download file by study ID",
     *     description="Downloads a study subject file associated with a specific study",
     *     tags={"StudySubjectFiles"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="studyid",
     *         in="path",
     *         description="Study ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="File downloaded successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="File downloaded successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="File not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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
}
