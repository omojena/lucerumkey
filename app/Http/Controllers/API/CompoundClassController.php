<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundClassResource;
use App\Models\CompoundClass;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class CompoundClassController extends Controller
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
                $compound = CompoundClass::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $compound = CompoundClass::where('is_deleted', false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 

            if ($compound->isEmpty()) {
                return response()->json([
                        "success" => true,
                        'message' => 'This model is associated with a company'
                    ], Response::HTTP_OK);
            } else {
                return CompoundClassResource::collection($compound);
            }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'ownercompany'      => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'              => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('compound_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        }),
                                    ],
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else {
                $compound = new CompoundClass();
                $compound->name             = $request->name;
                $compound->uid              = Hash::make($request->name);
                $compound->createdby        = Auth::user()->id;
                $compound->lastupdatedby    = Auth::user()->id;
                $compound->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compound->save();
        
                return response()->json([
                    "success" => true,
                    "compound" => $compound->id,
                    "message" => "Created Successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }        
    }

    /**
     * Display the specified resource.
     */
    public function show(CompoundClass $compoundclass)
    {
        try {
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $compound = CompoundClass::where('is_deleted', false)->where('ownercompany', Auth::user()->company_id)
                                            ->where('id', $compoundclass->id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $compound = CompoundClass::where('is_deleted', false)->where('id', $compoundclass->id)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
            if ($compound->isEmpty()) {
                return response()->json([
                        "success" => true,
                        'message' => 'This model is associated with a company'
                    ], Response::HTTP_NO_CONTENT);
            } else {
                return CompoundClassResource::collection(collect($compound));
            }

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e) {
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
            $compound = CompoundClass::findOrFail($request->compoundclass);

            $validator = Validator::make($request->all(), [
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],
                'name'            => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('compound_classes')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        })->ignore($compound->id),
                                    ],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } elseif ($compound->ownercompany == Auth::user()->company_id) {
                $compound->name             = $request->name;
                $compound->uid              = Hash::make($request->name);
                $compound->lastupdatedby    = Auth::user()->id;
                $compound->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compound->save();
    
                return response()->json([
                    "success" => true,
                    "compound" => $compound->id,
                    "message" => "Update Successfully"
                ], Response::HTTP_OK);

            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            } 

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "msg" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
        
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $compound = CompoundClass::Where('is_deleted', false)->findOrFail($request->compoundClass);
            $compound->is_deleted = true;
            $compound->deleted_at = Carbon::now();
            $compound->save();

            //Actualizar registros en cascada relacionados
            //$this->deleteCompoundClassCascade($compound);
            return response()->json([
                "success" => true,
                "compound" => $compound->id,
                "message" => "Deleted Successfully"
            ], Response::HTTP_OK);

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_OK);

        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
