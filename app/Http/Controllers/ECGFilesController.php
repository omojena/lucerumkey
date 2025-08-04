<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/ecg-files")
 */
use App\Models\ECGFiles;
use App\Http\Requests\StoreECGFilesRequest;
use App\Http\Requests\UpdateECGFilesRequest;
use App\Http\Resources\ECGFilesResource;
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

class ECGFilesController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/ecg-files",
     *     summary="Get all ECG files",
     *     description="Returns a paginated list of all non-deleted ECG files. Admin users see all files, regular users see only files from their company.",
     *     tags={"ECG Files"},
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
     *         description="ECG files retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ECGFiles")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        try{
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $ecg = ECGFiles::Where('is_deleted',false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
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
            $study = Study::find($request->studyid);
            
            if ($existingFile) {
                // Borra el archivo existente
                Storage::delete('public/' . $existingFile->filepath);
                $existingFile->delete();                
                // Actualiza los datos del registro existente
                $existingFile->study_id         = $request->studyid;    
                $existingFile->file             = $request->file('file')->getClientOriginalName();
                $newFilePath                    = $request->file('file')->storeAs('ECGFiles/study'. $request->studyid, $existingFile->file, 'public');
                $existingFile->filepath         = $newFilePath;
                $existingFile->filesize         = Storage::disk('public')->size($existingFile->filepath);
                $existingFile->createdby        = Auth()->user()->id;
                $existingFile->ownercompany     = Auth()->user()->company_id;
                $existingFile->lastupdatedby    = Auth()->user()->id;
                $existingFile->save();

                 // Se le pasa aqui la url completa donde se guarda el fichero subido */
                $study->study_ecg_file        = $request->get('studyid');
                $study->save();      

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
                $newFilePath            = $request->file('file')->storeAs('ECGFiles/study'. $request->studyid , $newFile->file, 'public');
                $newFile->filepath      = $newFilePath;
                $newFile->filesize      = Storage::disk('public')->size($newFile->filepath);
                $newFile->createdby     = Auth()->user()->id;
                $newFile->ownercompany  = Auth()->user()->company_id;
                $fullFilePath           = storage_path('app/public/' . $newFilePath);
                $newFile->save();

                $study->study_ecg_file        = $request->get('studyid');
                $study->save();  
                                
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
            
            if ($tps) {
                // Construir la ruta completa del archivo
                $pathToFile = Storage::path('public/' . $tps->filepath);
        
                // Verificar si el archivo existe
                if (!Storage::disk('public')->exists($tps->filepath)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'El archivo no existe.'
                    ], Response::HTTP_NOT_FOUND);
                }
        
                // Obtener el tamaño del archivo
                $fileSize = Storage::disk('public')->size($tps->filepath);
        
                // Preparar los encabezados para la respuesta
                $headers = [
                    'Content-Type' => 'application/json',
                    'Content-Disposition' => 'attachment; filename="' . $tps->file . '"',
                    'id_file' => $tps->id,
                    'file_size' => $fileSize , // Tamaño en bits
                ];
        
                // Retornar la descarga del archivo
                return response()->download($pathToFile, $tps->file, $headers);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'No se encontró el archivo asociado a este estudio.'
                ], Response::HTTP_NOT_FOUND);
            }
            
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'error' => 'Ocurrió un error inesperado: ' . $th->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Ocurrió un error: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }  

    

    
}
