<?php

namespace App\Http\Controllers\API;
use App\Http\Controllers\Controller;
use App\Http\Resources\StrainResource;
use App\Models\Strain;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class StrainController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $strain = Strain::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->get();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $strain = Strain::Where('is_deleted',false)->get();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }         
            if($strain->isEmpty()){
                // El registro está vacío, muestra un mensaje
                return response()->json([
                    "success" => false,
                    'messages' => 'This model is empty'
                ]);
            }
            return StrainResource::collection($strain);        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'      => 'required|string|max:255|min:1|unique:strains,name',
                'specieid'  => ['nullable','integer',Rule::exists('species', 'id')],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $strain = new Strain();
                $strain->name           = $request->name;
                $strain->specie_id      = $request->specieid;
                $strain->createdby      = Auth::user()->id;
                $strain->lastupdatedby  = Auth::user()->id;
                $strain->save();
        
                return response()->json([
                    "success" => true,
                    "strain" => $strain->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Strain $strain)
    {
        try {
            		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $strain = Strain::Where('is_deleted',false)->Where('ownercompany', Auth::user()->company_id)->Where('id',$strain->id)->get();    
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $strain = Strain::Where('is_deleted',false)->Where('id',$strain->id)->get();    
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($strain->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            
            return StrainResource::collection(collect($strain));

        } catch (\Throwable $th) {
            throw $th;
            
        } catch (ModelNotFoundException $e){
            DB::rollBack();
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'An error occurred while updating the species'. $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $strain = Strain::findorfail($request->strain);
            $validator = Validator::make($request->all(), [
                'specieid' => ['nullable','integer',Rule::exists('species', 'id')],
                'name'      => 'required|string|max:255|min:1|unique:strains,name' . $strain->id,
                /*'name'     => ['required','string','min:3','max:255',
                                    /*aqui la validacion es para que los nombres sean unicos para un mismo id del studio o sea para un mismo estudio 
                                    no se puede repetir ese nombre*/
                                /*  function ($attribute, $value, $fail) use ($request) {
                                        $existing = Strain::where('name', $value)
                                                        ->where('id', '!=', $request->strain)
                                                        ->where('is_deleted', false)
                                                        ->first();                                        
                                        if ($existing) {
                                            $fail('The name has already been taken.');
                                        }
                                    },
                                ],  */  
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $strain->name           = $request->name;
                $strain->specie_id      = $request->specieid;
                $strain->lastupdatedby  = Auth::user()->id;
                $strain->save();

                return response()->json([
                    "success" => true,
                    "strain" => $strain->id,
                    "message"   => "Update successfully"
                ], Response::HTTP_OK); 
            } 
            
        } catch (\Throwable $th) {
            throw $th;

        }catch (\Exception $e) {
            return response()->json([
                'error' => 'An error occurred while updating the strain',
            ], 500);

        } catch(ModelNotFoundException $e){
            DB::rollBack();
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
            DB::beginTransaction();
            $strain = Strain::Where('is_deleted', false)->findorfail($request->strain);
            $strain->delete();

            DB::commit();
            return response()->json([
                "success" => true,
                "strain" => $strain->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);

        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            return response()->json([
                "success" => false,
                "message" => "Strain not found."
            ], Response::HTTP_NOT_FOUND);
            
        } catch (QueryException $e) {
            DB::rollBack();
            if ($e->getCode() === '23503') { // Código de error SQL para violación de restricción
                return response()->json([
                    "success" => false,
                    "message" => "Cannot delete Strain because it is referenced by other records."
                ], Response::HTTP_CONFLICT);
            }    
            // Manejar otros errores de consulta
            return response()->json([
                "success" => false,
                "message" => "An error occurred:". $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
