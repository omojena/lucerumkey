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

class TargetClassController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $targetClass = TargetClass::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
        if ($targetClass->isEmpty()) {
            // El registro está vacío, muestra un mensaje
            return response()->json([
                "success" => false,
                'message' => 'This model is associated with a company'
            ], Response::HTTP_BAD_REQUEST);
        } else {
            // El registro no está vacío, devolver los recursos
            return TargetClassResource::collection($targetClass);
        }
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
                    "msg"   => "Created successfully"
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
            $targetClass = TargetClass::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$targetclass->id)->first();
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
            $targetClass = TargetClass::findorfail($request->targetclass);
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
