<?php

namespace App\Http\Controllers\API;
use  App\Http\Controllers\Controller;
use App\Models\StudyType;
use App\Http\Requests\UpdateStudyTypeRequest;
use App\Http\Resources\StudyTypeResource;
use App\Models\TargetActivity;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
//use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class StudyTypeController extends Controller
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
               $studyType = StudyType::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyType = StudyType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($studyType->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }        
        if($studyType->isEmpty()) {
            return response()->json([
                "success" => false,
                'messages' => 'This model is empty'
            ]);
        } else {
            return StudyTypeResource::collection($studyType);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'              => 'required|string|max:255|min:3|unique:study_types,name',
                'target_activity'   => ['nullable',
                                function ($attribute, $value, $fail) {
                                    $targetActivities = json_decode($value); // Decodifica el valor JSON en un array
                                    $existingActivities = TargetActivity::whereIn('id', $targetActivities)->pluck('id')->all();// para obtener un array de los IDs existentes en la tabla
                                    $nonExistingActivities = array_diff($targetActivities, $existingActivities);/*array_diff($targetActivities, $existingActivities) para encontrar los IDs 
                                                                                                                    que están en $targetActivities pero no en $existingActivities, lo que nos 
                                                                                                                    da los IDs que no existen.*/
                                    if (!empty($nonExistingActivities)) {
                                        //implode en PHP se utiliza para unir los elementos de un array en una cadena de texto, utilizando un delimitador especificado
                                        $fail('The following IDs provided in target_activity do not exist in the target_activity table: ' . implode(', ', $nonExistingActivities));
                                    }
                                }
                            ]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $studyType = new StudyType();
                $studyType->name                = $request->name;
                $studyType->target_activity     = $request->target_activity;
                $studyType->createdby           = Auth::user()->id;
                $studyType->lastupdatedby       = Auth::user()->id;
                $studyType->save();
        
                return response()->json([
                    "success" => true,
                    "studyType" => $studyType->id,
                    "message" => "Created successfully"
                ], Response::HTTP_CREATED);
        }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }          
    }

    /**
     * Display the specified resource.
     */
    public function show(StudyType $studytype)
    {
        try {
            // Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
               $studyType = StudyType::Where('is_deleted',false)->Where('id',$studytype->id)
                                        ->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $studyType = StudyType::Where('is_deleted',false)->Where('id',$studytype->id)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($studyType->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }            
            // El registro no está vacío, devolver los recursos
            return StudyTypeResource::collection(collect($studyType));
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
            $studyType = StudyType::findorfail($request->studytype);
            $validator = Validator::make($request->all(), [
                'name'              => 'required|string|max:255|min:3|unique:study_types,name'. $studyType->id,
                'target_activity'   => ['nullable',
                                function ($attribute, $value, $fail) {
                                    $targetActivities = json_decode($value); // Decodifica el valor JSON en un array
                                    $existingActivities = TargetActivity::whereIn('id', $targetActivities)->pluck('id')->all();// para obtener un array de los IDs existentes en la tabla
                                    $nonExistingActivities = array_diff($targetActivities, $existingActivities);/*array_diff($targetActivities, $existingActivities) para encontrar los IDs 
                                                                                                                    que están en $targetActivities pero no en $existingActivities, lo que nos 
                                                                                                                    da los IDs que no existen.*/
                                    
                                    if (!empty($nonExistingActivities)) {
                                        //implode en PHP se utiliza para unir los elementos de un array en una cadena de texto, utilizando un delimitador especificado
                                        $fail('The following IDs provided in target_activity do not exist in the target_activity table: ' . implode(', ', $nonExistingActivities));
                                        
                                    }
                                }
                            ]
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $studyType->name            = $request->name;
                $studyType->lastupdatedby   = Auth::user()->id;
                $studyType->save();

                return response()->json([
                    "success" => true,
                    "studyType" => $studyType->id,
                    "message" => "Update successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $studyType = StudyType::Where('is_deleted', false)->findorfail($request->studytype);
            $studyType->is_deleted = true;
            $studyType->deleted_at = Carbon::now();
            $studyType->save();

            // Actualizar los registros Study relacionados
            $this->deleteStudyCascade('type_id', $studyType->id);

            return response()->json([
                "success" => true,
                "studyType" => $studyType->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }
}
