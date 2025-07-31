<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\TargetClassResource;
use App\Models\TargetClass;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class TargetClassController extends Controller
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
                $targetClass = TargetClass::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $targetClass = TargetClass::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($targetClass->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            // El registro no está vacío, devolver los recursos
            return TargetClassResource::collection($targetClass);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'            => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('target_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        }),
                                    ],
                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $targetClass = new TargetClass();
                $targetClass->name            = $request->name;
                $targetClass->createdby       = Auth::user()->id;
                $targetClass->lastupdatedby   = Auth::user()->id;
                $targetClass->ownercompany    = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $targetClass->save();
        
                return response()->json([
                    "success" => true,
                    "targetClass" => $targetClass->id,
                    "message"   => "Created successfully"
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
    public function show(TargetClass $targetclass)
    {
        try{
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $targetClass = TargetClass::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->findorfail($targetclass->id);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $targetClass = TargetClass::Where('is_deleted',false)->findorfail($targetclass->id);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            
            // El registro no está vacío, devolver los recursos
            return TargetClassResource::collection(collect([$targetClass]));
            
        } catch(\Throwable $th){
            return $th;

        } catch(ModelNotFoundException $e){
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
            $targetClass = TargetClass::findorfail($request->targetclass);
            $validator = Validator::make($request->all(), [
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'            => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('target_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        })->ignore($targetClass->id),
                                    ],
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            }

            if($targetClass->ownercompany == Auth::user()->company_id){
                $targetClass->name              = $request->name;
                $targetClass->lastupdatedby     = Auth::user()->id;
                $targetClass->ownercompany      = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $targetClass->save();

                return response()->json([
                    "success" => true,
                    "targetClass" => $targetClass->id,
                    "msg"   => "Update successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "msg" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }    
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $targetClass = TargetClass::Where('is_deleted', false)->findorfail($request->targetclass);
            $targetClass->is_deleted  = true;
            $targetClass->deleted_at = Carbon::now();
            $targetClass->save();

            return response()->json([
                "success" => true,
                "targetClass" => $targetClass->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        }    
        
    }
}
