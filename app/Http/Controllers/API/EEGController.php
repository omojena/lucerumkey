<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Controllers\MarkerFilesController;
use App\Http\Resources\EEGResource;
use App\Models\EEG;
use App\Models\MarkerFiles;
use App\Models\Study;
use App\Models\TimeofDosageFile;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class EEGController extends Controller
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
                $eeg = EEG::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                            ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = EEG::where('is_deleted', false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            if ($eeg->isEmpty()) {
                return response()->json([
                    "success" => true,
                    'message' => 'This model is associated with a company'
                ], Response::HTTP_NO_CONTENT);
            } 
            return EEGResource::collection($eeg);
        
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
                $eeg = new EEG();
                $eeg->subject_id                = $request->subjectid;
                $eeg->study_id                  = $request->studyid;
                $eeg->experimentalcondition_id  = $request->experimentalconditionid;
                /*Generate uid automatic*/
                $eeg->name                      = EEG::generateUID($request->subjectid, $request->experimentalconditionid);
                $eeg->filepath                  = $request->filepath;
                $eeg->createdby                 = Auth::user()->id;
                $eeg->lastupdatedby             = Auth::user()->id;
                $eeg->ownercompany              = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;       
                $eeg->save();
        
                return response()->json([
                    "success"   => true,
                    "eeg"       => $eeg->id,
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
                $eeg = EEG::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                            ->where('id', $request->eeg)->with('Study')->paginate($paginationParams['per_page']);      
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = EEG::where('is_deleted', false)->where('id', $request->eeg)->with('Study')->paginate($paginationParams['per_page']);      
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($eeg->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
    
            // El registro no está vacío, devolver los recursos
            return EEGResource::collection(collect($eeg));
            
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
            $eeg = EEG::findOrFail($request->eeg);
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
                    "eeg" => $eeg->id,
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
            $eeg = EEG::Where('is_deleted', false)->findOrFail($request->eeg);
                    Storage::delete('public/' . $eeg->filepath);
                    $eeg->is_deleted = true;
                    $eeg->deleted_at = Carbon::now();
                    $eeg->save();

            $markerfiles = MarkerFiles::Where('is_deleted', false)->where('ownercompany',Auth()->user()->company_id)->Where('eeg_id',$request->eeg)->first();
            if ($markerfiles !== null) {
                $markerfiles->delete();
            } 
            

            return response()->json([
                "success" => true,
                "eeg" => $eeg->id,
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
         if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $eeg = EEG::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                            ->where('study_id',$request->studyid)
                            ->paginate($paginationParams['per_page']);
                $timeofdosagefile = TimeofDosageFile::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                                                    ->where('study_id',$request->studyid)
                                                    ->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                    $eeg = EEG::Where('is_deleted',false)->where('study_id',$request->studyid)->paginate($paginationParams['per_page']);
                    $timeofdosagefile = TimeofDosageFile::Where('is_deleted',false)->where('study_id',$request->studyid)->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            } 
        if ($eeg->isEmpty()) {
            return response()->json([
                'success' => true,
                'message' => 'No records found'
            ], Response::HTTP_OK);
        }
        
        // El registro no está vacío, preparar la respuesta
        $responseData = [
            "eeg" => EEGResource::collection($eeg),
        ];
        
        if ($timeofdosagefile !== null) {
            $responseData["timeOfDosageFile"] = [
                "id" => $timeofdosagefile->id,
                "path" => $timeofdosagefile->path,
            ];
        }
        return response()->json($responseData, Response::HTTP_OK);
    }

    public function getAll_StudyId(){
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $eeg = EEG::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eeg = EEG::Where('is_deleted',false)->whereNotNull('study_id')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED); 
            }        

        if ($eeg->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                'success' => true,
                'message' => 'Not found records'
            ], Response::HTTP_OK);
        } else {
            // El registro no está vacío, devolver los recursos
            return EEGResource::collection($eeg);
        }
    }

    public function Deleted_by_list(Request $request){
        $data = $request->json()->all();
        $list = [];

        foreach ($data['eeg'] as $key){
            $eegs = EEG::Where('is_deleted',false)->Where('id',$key)->paginate($paginationParams['per_page']);
            foreach($eegs as $keys){
                $keys->is_deleted = true;    
                $keys->save();
            }
        }
        return response()->json([
            "success" => true,
            "message" => "Listing successfully deleted"
        ], Response::HTTP_OK);
    }

    /**
     * Dado un Subject ID obtener todos los egg vinculados en el
     */
    public function get_all_egg_by_subject(Request $request){

        $id = $request->subject;
        $eeg = EEG::where('is_deleted', false)->where('subject_id',$id)
                    ->where('ownercompany', Auth::user()->company_id)
                    ->paginate($paginationParams['per_page']);
            
        if ($eeg->isEmpty()) {            
            return response()->json([
                "success" => true,
                'message' => 'Not have record'
            ], Response::HTTP_OK);
        } else {
            return EEGResource::collection($eeg);
        }        
    }
    /** Subida de ficheros asociados a los study para los eeg */

    public function upLoad_file_eegId(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'eegid'   => ['required','integer',Rule::exists('e_e_g_s', 'id')],
            'file'      => 'required|file', 
        ]);
        $fileName = $request->file('file')->getClientOriginalName();
        $existingFile = EEG::where('id', $request->eegid)->first();
        $eeg = EEG::findOrFail($request->eegid);
        
        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error:',
                'messages' => $validator->errors(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }    
        if ($existingFile) {
            // Si existe un archivo, lo eliminamos
            Storage::delete('public/' . $existingFile->filepath);
            $marker = MarkerFiles::where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->where('eeg_id',$request->eegid)->first();
            if($marker){
                Storage::delete('public/' . $marker->filepath);
                $marker->delete();
            }
            $eeg->file = $fileName;
            $eeg->filepath = $request->file('file')->storeAs('FilesEEG/study'.$eeg->study_id .'/eeg'. $eeg->id, $fileName, 'public');    
            $eeg->filesize = Storage::disk('public')->size($eeg->filepath);    
            $eeg->save();

            return response()->json([
                "success"   => true,
                'path'      => $eeg->filepath,
                "message"   => "file upload successfully"
            ]);
        }else{
            $eeg->file = $fileName;
            $eeg->filepath = $request->file('file')->storeAs('FilesEEG/study'.$eeg->study_id .'/eeg'. $eeg->id, $fileName, 'public');
            $eeg->filesize = Storage::disk('public')->size($eeg->filepath);        
            $eeg->save();
                
            return response()->json([
                "success"   => true,
                'path'      => $eeg->filepath,
                "message"   => "file upload successfully"
            ]);
        }  
    }
    /**
     * Download eegId
     */
    public function download_file_eegId($eegid)
    {
        $tps = EEG::where('id', $eegid)->first();

        if($tps)
        {
            //$pathToFile = Storage::path('public/FilesEEG/study'.$tps->study_id . $tps->file);
            $pathToFile = Storage::path('public/'.$tps->filepath);
            $fileSize = Storage::disk('public')->size($tps->filepath);
            $headers = [
                'Content-Type' => 'application/json',
                'file_name' => 'attachment; filename="' . $tps->file . '"',
                'file_size' => $fileSize,                
            ];   
            return response()->download($pathToFile, $tps->file,$headers);
        }
    } 
    
}
