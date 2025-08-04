<?php

namespace App\Http\Controllers;

/**
 * @OA\PathItem(path="/api/v1/ecg-files-subjects")
 */
use App\Models\ECGFilesSubject;
use App\Http\Requests\StoreECGFilesSubjectRequest;
use App\Http\Requests\UpdateECGFilesSubjectRequest;
use App\Http\Resources\ECGFilesSubjectResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class ECGFilesSubjectController extends Controller
{
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/ecg-files-subjects",
     *     summary="Get all ECG files subjects",
     *     description="Returns a paginated list of all non-deleted ECG files subjects",
     *     tags={"ECG Files Subjects"},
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
     *         description="ECG files subjects retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/ECGFilesSubject")),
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
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $eeg = ECGFilesSubject::where('is_deleted', false)
                                        ->where('ownercompany', Auth::user()->company_id)->with('Study')
                                        ->paginate($paginationParams['per_page']);

            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = ECGFilesSubject::where('is_deleted', false)
                                        ->with('Study')
                                        ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
                    
            if ($eeg->isEmpty()) {
                return response()->json([
                    "success" => true,
                    'message' => 'This model is Empty'
                ], Response::HTTP_NO_CONTENT);
            } 
            return ECGFilesSubjectResource::collection($eeg);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'                   => ['required','integer',Rule::exists('studies', 'id')],
                'experimentalconditionid'   => ['required','integer',Rule::exists('experimental_conditions', 'id')],
                'subjectid'                 => ['required','integer',Rule::exists('subjects', 'id')],
                'experimentalconditionid'   => 'required',
                'filepath'                  => 'nullable',
                'file'                  => 'nullable',
                'ownercompany'              => ['nullable','integer',Rule::exists('companies', 'id')],
                //'name'                  => ['required','string','min:3','max:255',
                                            /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                            no se puede repetir ese nombre*/
                //                            Rule::unique('e_e_g_s')->where(function ($query) use ($request) {
                //                                return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                //                            }),
                //                        ], 
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else {    
                $eeg = new ECGFilesSubject();
                $eeg->subject_id                = $request->subjectid;
                $eeg->study_id                  = $request->studyid;
                $eeg->experimentalcondition_id  = $request->experimentalconditionid;
                /*Generate uid automatic*/
                $eeg->name                      = ECGFilesSubject::generateUID($request->subjectid, $request->experimentalconditionid);
                $eeg->filepath                  = $request->filepath;
                $eeg->file                      = $request->file;
                $eeg->createdby                 = Auth::user()->id;
                $eeg->ownercompany              = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;       
                $eeg->save();
        
                return response()->json([
                    "success"   => true,
                    "ECGFiles"       => $eeg->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);    
            }
        } catch (\Throwable $th) {
            throw $th;

        } catch (\Exception $e) {
            return response()->json([
                "success"       => false,
                "message"       => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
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
                $eeg = ECGFilesSubject::where('is_deleted', false)
                                        ->where('ownercompany', Auth::user()->company_id)->with('Study')
                                        ->findorfail($request->ecg);                                        
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = ECGFilesSubject::where('is_deleted', false)
                                        ->with('Study')
                                        ->findorfail($request->ecg);                
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            // El registro no está vacío, devolver los recursos
            return ECGFilesSubjectResource::collection(collect([$eeg]));
            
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
            $eeg = ECGFilesSubject::findOrFail($request->eeg_file);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'                   => ['required','integer',Rule::exists('studies', 'id')],
                'experimentalconditionid'   => ['required','integer',Rule::exists('experimental_conditions', 'id')],
                'subjectid'                 => ['required','integer',Rule::exists('subjects', 'id')],
                'filepath'                  => 'nullable',
                'ownercompany'              => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'                      => ['required','string','min:3','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                        no se puede repetir ese nombre*/
                                        Rule::unique('e_e_g_s')->where(function ($query) use ($request) {
                                            return $query->where('study_id', $request->studyid)->where('is_deleted', false);
                                        })->ignore($eeg->id),
                                    ], 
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
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            } elseif (!$study->locked || ($study->locked && $study->lockedby == Auth::user()->id)) {
                $eeg->name                      = $request->name;
                $eeg->study_id                  = $request->studyid;
                $study->version++;
                $eeg->experimentalcondition_id  = $request->experimentalconditionid;
                $eeg->subject_id                = $request->subjectid;
                $eeg->filepath                  = $request->filepath;
                $eeg->lastupdatedby             = Auth::user()->id;
                $eeg->ownercompany              = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $study->save();
                $eeg->save();
    
                return response()->json([
                    "success" => true,
                    "ECGFiles" => $eeg->id,
                    "message" => "Update successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], Response::HTTP_BAD_REQUEST);
            }
            
        } catch (\Throwable $th) {
            throw $th;
        } catch(Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $eeg = ECGFilesSubject::findOrFail($request->ecgid);
            $eeg->is_deleted = true;
            $eeg->save();
    
            return response()->json([
                "success" => true,
                "ECGFiles" => $eeg->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);    
                        
        } catch (\Throwable $th) {
            throw $th;
        } catch(Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
    public function getBy_StudyId(Request $request)
    {
        $eeg = ECGFilesSubject::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
        $timeofdosagefile = TimeofDosageFile::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                            ->where('study_id',$request->studyid)
                                            ->first();

        if ($eeg->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'No records found'
            ], Response::HTTP_OK);
        }
        
        // El registro no está vacío, preparar la respuesta
        $responseData = [
            "eeg" => ECGFilesSubjectResource::collection($eeg),
        ];
        
        if ($timeofdosagefile !== null) {
            $responseData["timeOfDosageFile"] = [
                "id" => $timeofdosagefile->id,
                "path" => $timeofdosagefile->path,
            ];
        }
        return response()->json($responseData, Response::HTTP_OK);
    }

    
    /** Subida de ficheros asociados a los study para los eeg */

    public function upLoad_file_eegId(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ecgid'   => ['required','integer',Rule::exists('e_c_g_files_subjects', 'id')],
            'file'      => 'required|file', 
        ]);
        $fileName       = $request->file('file')->getClientOriginalName();
        $existingFile   = ECGFilesSubject::where('id', $request->ecgid)->first();
        $eeg            = ECGFilesSubject::findOrFail($request->ecgid);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error:',
                'messages' => $validator->errors(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }    
        if ($existingFile) {
            // Si existe un archivo, lo eliminamos
            Storage::delete('public/' . $existingFile->filepath);
            //$existingFile->delete();
            $existingFile->file         = $fileName;
            $existingFile->filepath     = $request->file('file')->storeAs('FilesEEG2/eeg'.$eeg->study_id .'/eeg'. $eeg->id, $fileName, 'public');
            $existingFile->filesize     = Storage::disk('public')->size($existingFile->filepath);    
            $existingFile->save();

            return response()->json([
                "success"   => true,
                'path'      => $existingFile->filepath,
                "message"   => "file upload successfully"
            ]);
        }else{
            $ecgfile = new ECGFilesSubject();
            $ecgfile->name          = "null";
            $ecgfile->subject_id    = $eeg->subject_id;
            $ecgfile->study_id      = $eeg->study_id;
            $ecgfile->filesize      = Storage::disk('public')->size($ecgfile->filepath);
            $ecgfile->file          = $fileName;
            $ecgfile->filepath      = $request->file('file')->storeAs('FilesEEG2/eeg'.$eeg->study_id .'/eeg'. $eeg->id, $fileName, 'public');    
            $ecgfile->save();
    
            return response()->json([
                "success"   => true,
                'path'      => $ecgfile->filepath,
                "message"   => "file Upload successfully"
            ]);
        }  
    }
    /**
     * Download eegId
     */
    public function download_file_eegId($ecgid)
    {
        try {
            $tps = ECGFilesSubject::where('id', $ecgid)->first();

            if ($tps) {
                // Construir la ruta completa del archivo
                $pathToFile = Storage::path('public/' . $tps->filepath);
        
                // Verificar si el archivo existe
                if (!Storage::disk('public')->exists($tps->filepath)) {
                    return response()->json([
                        'success' => false,
                        'error' => 'The file does not exist.'
                    ], Response::HTTP_NOT_FOUND);
                }
        
                // Obtener el tamaño del archivo
                $fileSize = Storage::disk('public')->size($tps->filepath);
        
                // Preparar los encabezados para la respuesta
                $headers = [
                    'Content-Type' => 'application/json',
                    'Content-Disposition' => 'attachment; filename="' . $tps->file . '"',
                    'id_file' => $tps->id,
                    'file_size' => $fileSize, // Tamaño en bits
                ];
        
                // Retornar la descarga del archivo
                return response()->download($pathToFile, $tps->file, $headers);
            } else {
                return response()->json([
                    'success' => false,
                    'error' => 'The file associated with this study was not found.'
                ], Response::HTTP_NOT_FOUND);
            } 
        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'error' => 'An unexpected error occurred: ' . $th->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An unexpected error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }       
    }

    /**
     * get ECG by ID
     */
    public function ECGbyStudy($studyid){
        // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $ecg = ECGFilesSubject::where('is_deleted', false)
                                        ->where('ownercompany', Auth::user()->company_id)->where('study_id',$studyid)
                                        ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                    $ecg = ECGFilesSubject::where('is_deleted', false)->where('study_id',$studyid)
                                        ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            } 
        

        if ($ecg->isEmpty()) {
            return response()->json([
                "success" => true,
                'message' => 'This model is Empty'
            ], Response::HTTP_BAD_REQUEST);
        } else {
            return ECGFilesSubjectResource::collection($ecg);
        }
    }

}
