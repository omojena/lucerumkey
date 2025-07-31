<?php

namespace App\Http\Controllers\API;

use App\Events\CreateAnalysisEvent;
use App\Events\CreateResultFilesEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\AnalysisequestResource;
use App\Models\Analysis;
use App\Models\AnalysisRequest;
use App\Models\CustomNotifiable;
use App\Models\Email;
use App\Models\Study;
use App\Notifications\EmailAnalysisRequestNotification;
use App\Notifications\EmailStudyNotification;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class AnalysisRequestController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    /**
     * This PHP function retrieves analysis requests associated with the authenticated user's company
     * and returns them as a JSON response, or a message if no associated company is found.
     * 
     * @return If the `` collection is empty, the function will return a JSON response with
     * the message 'This user does not have an associated company.' If the `` collection is
     * not empty, it will return a collection of `AnalysisRequest` resources.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
         
        // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = AnalysisRequest::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                            ->with('Study')->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::where('is_deleted', false)->with('Study')->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($analysis->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return AnalysisequestResource::collection($analysis);      
    }

    /** 
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'studyversion'      => 'nullable|integer',
                'configuration'     => 'nullable|string',
                'invalid'           => 'nullable|boolean',
                'notes'             => 'nullable|string',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else{            
                $analysis = new AnalysisRequest();
                $study = Study::find($request->studyid);
                $analysis->study_id             = $request->studyid;
                $analysis->studyversion         = $request->has('studyversion') ? $request->studyversion : $study->version;
                $analysis->configuration        = $request->configuration;
                $analysis->invalid              = $request->has('invalid') ? $request->invalid : false;
                $analysis->notes                = $request->notes;
                $analysis->createdby            = Auth::user()->id;
                $analysis->ownercompany         = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysis->lastupdatedby        = Auth::user()->id;
                $analysis->save();

                $data = [
                    'request_id'     => $analysis->id,
                    'createdby'      => Auth::user()->id,
                    'ownercompany'   => Auth::user()->company_id,
                    'lastupdatedby'  => Auth::user()->id,  
                ];
                /**Create new Analysis */
                event(new CreateAnalysisEvent($data));

                /**Create new Result Files */
                $analysisid = Analysis::Where('is_deleted',false)->latest('id')->first();
                $data_result = [
                    'studyid'       => $request->studyid,
                    'analysisid'    => $analysisid->id,
                    'createdby'     => Auth::user()->id,
                    'ownercompany'  => Auth::user()->company_id,
                    'lastupdatedby'  => Auth::user()->id,
                ];
                event(new CreateResultFilesEvent($data_result));

                $email = [
                    'analysisid' => $analysis->id,
                ];
                // Crear una instancia del objeto notifiable con el correo fijo
                //$email = Email::where('user_id', 3)->first();

                
                //$email->notify(new EmailStudyNotification());               
        
                return response()->json([
                    "success"           => true,
                    "AnalysisRequestid" => $analysis->id,
                    "emial" => $email,
                    "message"           => "AnalysisRequest created correctly"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Request: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
    }

    /**
     * Display the specified resource.
     */
    
    public function show(AnalysisRequest $analysisrequest)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = AnalysisRequest::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                    ->where('id', $analysisrequest->id)->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::where('is_deleted', false)->where('id', $analysisrequest->id)->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($analysis->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }else{
                return AnalysisequestResource::collection(collect([$analysis]));
            }            
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);
        } 
    }

    /**
     * Update the specified resource in storage.
     */
    /**
     * The function updates an analysis request with validation checks and permission verification.
     * 
     * @param Request request The `update` function you provided is responsible for updating an
     * `AnalysisRequest` based on the data provided in the request. Let's break down the parameters
     * used in this function:
     * 
     * @return The `update` function returns a JSON response with either a success message or an error
     * message. If the validation fails, it returns an error message with validation messages. If the
     * user does not have an associated company or if the study is not locked by the user, it returns
     * an error message. If the update is successful, it returns a success message with the updated
     * AnalysisRequest ID and a message indicating
     */
    public function update(Request $request)
    {
        try {
            $analysis = AnalysisRequest::findOrFail($request->analysisrequest);
            $study = Study::find($request->studyid);

            $validator = Validator::make($request->all(), [
                'studyid'           => ['required','integer',Rule::exists('studies', 'id')],
                'studyversion'      => 'nullable|integer',
                'configuration'     => 'nullable|string',
                'invalid'           => 'nullable|boolean',
                'notes'             => 'nullable|string',
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }
            if ($analysis->ownercompany != Auth::user()->company_id) {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
                
            } elseif ($study->locked == false || ($study->locked == true && $study->lockedby == Auth::user()->id)) {
                $analysis->study_id         = $request->studyid;
                $analysis->studyversion     = $request->studyversion;
                $analysis->configuration    = $request->configuration;
                $analysis->invalid          = $request->has('invalid') ? $request->invalid : false;
                $analysis->notes            = $request->notes;
                $analysis->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysis->lastupdatedby    = Auth::user()->id;
                $analysis->save();

                return response()->json([
                    "success" => true,
                    "AnalysisRequest" => $analysis->id,
                    "message" => "AnalysisRequest updated correctly"
                ], Response::HTTP_OK);
            } else{
                return response()->json([
                    "success" => false,
                    "message" => "This study is not locked by this user."
                ], Response::HTTP_BAD_REQUEST);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while update Analysis Request: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * Remove the specified resource from storage.
     */ 
    /**
     * The function destroys an AnalysisRequest by setting its is_deleted attribute to true.
     * 
     * @param Request request The `destroy` function in the code snippet is used to soft delete an
     * `AnalysisRequest` record based on the provided request parameter.
     * 
     * @return The `destroy` function is returning a JSON response with the following data:
     * - "success": true
     * - "AnalysisRequest": the ID of the analysis request that was deleted
     * - "message": "Deleted successfully"
     */
    public function destroy(Request $request)
    {
        try {
            $analysis = AnalysisRequest::Where('is_deleted', false)->findOrFail($request->analysisrequest);
            $analysis->is_deleted = true;
            $analysis->deleted_at = Carbon::now();
            $analysis->save();

            return response()->json([
                "success" => true,
                "AnalysisRequest" => $analysis->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred while update Analysis Request: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }               
    }

    /**
     * The function retrieves analysis requests by study ID, filtering by owner company and non-deleted
     * status, and returns a JSON response with the results or a message if no records are found.
     * 
     * @param Request request The `getBy_StudyId` function is a Laravel controller method that
     * retrieves analysis requests based on the provided study ID. Here's a breakdown of the function:
     * 
     * @return The function `getBy_StudyId` returns a JSON response. If the analysis records are found
     * based on the study ID provided in the request, it returns a collection of `AnalysisRequest`
     * resources using the `AnalysisequestResource` collection. If no records are found, it returns a
     * JSON response with a message 'not found records'.
     */
    public function getBy_StudyId(Request $request){

        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->where('study_id',$request->studyid)
                    ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }        

        if ($analysis->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'mensaje' => 'Not found records',
            ], Response::HTTP_NO_CONTENT);
        } else {
            // El registro no está vacío, devolver los recursos
            return AnalysisequestResource::collection($analysis);
        } 
    }

    /**
     * The function getAll_StudyId retrieves analysis requests with a study ID belonging to the
     * authenticated user's company, returning a JSON response with the data or a message if no records
     * are found.
     * 
     * @return If the `` collection is not empty, the function will return a collection of
     * resources using the `AnalysisequestResource::collection()` method. This means that it
     * will return a JSON response containing the data from the analysis requests that meet the
     * specified conditions.
     */
    public function getAll_StudyId(){
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->Where('ownercompany', Auth::user()->company_id)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = AnalysisRequest::Where('is_deleted',false)
                    ->whereNotNull('study_id')
                    ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }  
        
        if ($analysis->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'mensaje' => 'This model is Empty',
            ], Response::HTTP_OK);
        } else {
            // El registro no está vacío, devolver los recursos
            return AnalysisequestResource::collection($analysis);
        }
    }
}
