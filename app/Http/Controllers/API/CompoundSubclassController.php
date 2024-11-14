<?php

namespace App\Http\Controllers\API;


use App\Http\Controllers\Controller;
use App\Http\Resources\CompoundSubClassResource;
use App\Models\CompoundSubclass;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CompoundSubclassController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $compoundSubclass = CompoundSubclass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->get();

        if ($compoundSubclass->isEmpty()) {
            return response()->json([
                "success" => true,
                'message' => 'This model is associated with a company'
            ], Response::HTTP_OK);
        } else {
            return CompoundSubClassResource::collection($compoundSubclass);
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
                                        Rule::unique('compound_subclasses')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        }),
                                    ],
                
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            } else{
                $compoundSubclass = new CompoundSubclass();
                $compoundSubclass->name             = $request->name;
                $compoundSubclass->uid              = Hash::make($request->name);
                $compoundSubclass->createdby        = Auth::user()->id;
                $compoundSubclass->lastupdatedby    = Auth::user()->id;
                $compoundSubclass->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compoundSubclass->save();
        
                return response()->json([
                    "success" => true,
                    "compoundSubclassid" => $compoundSubclass->id,
                    "message" => "Created successfully"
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
    public function show(Request $request)
    {
        try {
            $compoundSubclass = CompoundSubclass::where('is_deleted', false)
            ->where('ownercompany', Auth::user()->company_id)
            ->where('id', $request->compoundsubclass)
            ->first();        
            return CompoundSubClassResource::collection(collect([$compoundSubclass]));

        } catch (\Throwable $th) {
            throw $th;

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $compoundSubclass = CompoundSubclass::findOrFail($request->compoundsubclass);

            $validator = Validator::make($request->all(), [            
                'ownercompany'    => ['nullable','integer',Rule::exists('companies', 'id')],          
                'name'            => ['required','string','min:1','max:255',
                                        /*aqui la validacion es para que los nombres sean unicos para un mismo id de compañia o sea para una misma compañia
                                        no se puede repetir ese nombre*/
                                        Rule::unique('compound_subclasses')->where(function ($query) use ($request) {
                                            return $query->where('ownercompany', Auth::user()->company_id)->where('is_deleted', false);
                                        })->ignore($compoundSubclass->id),
                                    ],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422);
            }

            if ($compoundSubclass->ownercompany == Auth::user()->company_id) {
                $compoundSubclass->name             = $request->name;
                $compoundSubclass->uid              = Hash::make($request->name);
                $compoundSubclass->lastupdatedby    = Auth::user()->id;
                $compoundSubclass->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $compoundSubclass->save();

                return response()->json([
                    "success" => true,
                    "compoundSubclassid" => $compoundSubclass->id,
                    "message" => "Update successfully"
                ], Response::HTTP_OK);
            } else {
                return response()->json([
                    "success" => false,
                    "message" => "This user does not have an associated company."
                ], Response::HTTP_BAD_REQUEST);
            }
            
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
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
            $compoundSubclass = CompoundSubclass::findOrFail($request->compoundsubclass);
            $compoundSubclass->is_deleted = true;
            $compoundSubclass->deleted_at = Carbon::now();
            $compoundSubclass->save();

            //Actualizar registros en cascada relacionados
            $this->deleteCompoundSubClassCascade($compoundSubclass);

            return response()->json([
                "success" => true,
                "compound" => $compoundSubclass->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);    

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                "message" => "An error occurred: "  . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
}
