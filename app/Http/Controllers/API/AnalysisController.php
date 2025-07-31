<?php
/**31/12/1960 */
namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;

use App\Models\Analysis;
use App\Http\Requests\StoreAnalysisRequest;
use App\Http\Requests\UpdateAnalysisRequest;
use App\Http\Resources\AnalysisResource;
use App\Models\AnalysisRequest;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;
/**
 * Class AnalysisController
 * @package App\Http\Controllers
 *
 * @OA\PathItem(path="/api/v1/analysis")
 * @OA\SecurityScheme(
 *     securityScheme="Bearer",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Ingrese el token en el formato: `Bearer {token}`"
 * )
 */

class AnalysisController extends Controller
{
    use PaginationTrait;
    /**
     * @OA\Get(
     *     path="/api/v1/analysis",
     *     summary="Obtener todos los análisis",
     *     tags={"Análisis"},
     *     security={{"Bearer": {}}},
     *     @OA\Response(
     *         response=200,
     *         description="Mostrar todos los análisis"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="No autorizado"
     *     )
     * )
     */

    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = Analysis::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = Analysis::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }
        if($analysis->isEmpty()){
            return Response()->json([
                "success" => false,
                "message" => "This model is empty"
            ], Response::HTTP_NO_CONTENT);
        }else{
            return AnalysisResource::collection($analysis);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'requestid'    => ['required','integer','unique:analyses,request_id',Rule::exists('analysis_requests', 'id')],
                'state'        => 'required|in:"Draft","In Progress","Completed","Invalid"',
                'ownercompany' => ['nullable','integer',Rule::exists('companies', 'id')],    
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }        
            $analysis = new Analysis();
            $analysis->request_id       = $request->requestid;
            $analysis->notes            = $request->notes;
            $analysis->state            = $request->has('state') ? $request->state : 'Draft';
            $analysis->createdby        = Auth::user()->id;
            $analysis->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
            $analysis->lastupdatedby    = Auth::user()->id;
            $analysis->save();
    
            return Response()->json([
                "success" => true,
                "Analysisid" => $analysis->id,
                "message" => "Analysis created correctly"
            ], Response::HTTP_CREATED);

        } catch (\Throwable $th) {
            throw $th;

        } catch (\Exception $e){
            return Response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = Analysis::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->findorfail($request->analysi);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = Analysis::Where('is_deleted',false)->findorfail($request->analysi);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }
            if (!$analysis) {
                return Response()->json([
                    "success" => false,
                    "message" => "This model not associated with this user"
                ], Response::HTTP_OK);
            }else{
                return AnalysisResource::collection(collect([$analysis])); 
            }            
        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return Response()->json([
                "success" => false,
                "message" => "Model not found."
            ], Response::HTTP_NOT_FOUND);
        }       
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $analysis = Analysis::findorfail($request->analysi);
            $validator = Validator::make($request->all(), [
                'requestid' => [
                                'required',
                                'integer',
                                'unique:analyses,request_id' . $analysis->id,
                                Rule::exists('analysis_requests', 'id')
                            ],
                'state'         => 'required|in:"Draft","In Progress","Completed","Invalid"',
                'ownercompany'  => ['nullable','integer',Rule::exists('companies', 'id')],
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }else {
                $analysis->request_id       = $request->requestid;
                $analysis->notes            = $request->notes;
                $analysis->state            = $request->has('state') ? $request->state : 'Draft';
                $analysis->createdby        = Auth::user()->id;
                $analysis->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysis->lastupdatedby    = Auth::user()->id;
                $analysis->save();
        
                return Response()->json([
                    "success" => true,
                    "Analysisid" => $analysis->id,
                    "message" => "Analysis updated correctly"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);
            
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while update Analysis: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $analysis = Analysis::Where('is_deleted', false)->findorfail($request->analysi);
            $analysis->is_deleted        = true;
            $analysis->deleted_at = Carbon::now();
            $analysis->save();

            return response()->json([
                "success" => true,
                "Analysisid" => $analysis->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found"
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while update Analysis: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
    /**
     * get analysis by study id 
     */
    public function getBy_StudyId(Request $request){   
        if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $analysis = Analysis::where('is_deleted', false)
                            ->where('ownercompany', Auth::user()->company_id)
                            ->whereIn('request_id', function($query) {
                                    $query->select('id')
                                    ->from('analysis_requests')  // Asegúrate de que el nombre de la tabla sea correcto
                                    ->where('is_deleted', false)
                                    ->where('ownercompany', Auth::user()->company_id)   
                                    ->where('study_id', request()->studyid);  // Usando request() para obtener el valor directamente
                            })->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysis = Analysis::where('is_deleted', false)
                            ->whereIn('request_id', function($query) {
                                    $query->select('id')
                                    ->from('analysis_requests')  // Asegúrate de que el nombre de la tabla sea correcto
                                    ->where('is_deleted', false)
                                    ->where('study_id', request()->studyid);  // Usando request() para obtener el valor directamente
                            })->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }  
        
        
        if ($analysis->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Not found records'
            ], Response::HTTP_NOT_FOUND);
        } else {            
            return AnalysisResource::collection($analysis);
        } 
    }

    /**
     * Get analysis by analysisrequest id
     */
    public function getByAnalysisRequest(Request $request){
        try {
                $analysis = Analysis::Where('is_deleted',false)->where('request_id',$request->requestid)->paginate($paginationParams['per_page']);
                if ($analysis->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Not found records'
                    ], Response::HTTP_NOT_FOUND);
                } else {            
                    return AnalysisResource::collection($analysis);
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
