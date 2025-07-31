<?php

namespace App\Http\Controllers;

use App\Models\DataCollectionFacility;
use App\Http\Resources\DataCollectionResource;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class DataCollectionFacilityController extends Controller
{
    use PaginationTrait;

    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        		// Verifica el rol del usuario
            if (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
                // Si el usuario es un usuario normal, se aplica filtro de empresa
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($datacollection->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return DataCollectionResource::collection($datacollection);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|min:1|max:255|unique:data_collection_facilities,name',
                'ownercompany'  => ['nullable',Rule::exists('company','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $datacollection = new DataCollectionFacility();
                $datacollection->name            = $request->name;
                $datacollection->createdby       = Auth::user()->id;
                $datacollection->lastupdatedby   = Auth::user()->id;
                $datacollection->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $datacollection->save();
        
                return response()->json([
                    "success" => true,
                    "DataCollection" => $datacollection->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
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
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    findorfail($request->data_collection_facility);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $datacollection = DataCollectionFacility::Where('is_deleted',false)->
                                                    findorfail($request->data_collection_facility);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            }             
            return DataCollectionResource::collection(collect([$datacollection]));           
                
        } catch (ModelNotFoundException $e) {
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Throwable $th) {
            throw $th;
        } 
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request) 
    {
        try {
            $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    where('id',$request->data_collection_facility)->firstOrFail();
            $validator = Validator::make($request->all(), [
                'name'          => 'required|string|min:1|max:255|unique:data_collection_facilities,name,'. $datacollection->id,
                'ownercompany'  => ['nullable',Rule::exists('company','id')]                
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {                
                $datacollection->name            = $request->name;
                $datacollection->createdby       = Auth::user()->id;
                $datacollection->lastupdatedby   = Auth::user()->id;
                $datacollection->ownercompany   = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $datacollection->save();
        
                return response()->json([
                    "success" => true,
                    "DataCollection" => $datacollection->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    where('id',$request->data_collection_facility)->firstOrFail();
            $datacollection->delete();
            

            return response()->json([
                "success" => true,
                "DataCollection" => $datacollection->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    /** Soft Delete */
    public function destroy_soft_delete(Request $request)
    {
        try {
            $datacollection = DataCollectionFacility::Where('is_deleted',false)->where('ownercompany',Auth::user()->company_id)->
                                                    where('id',$request->data_collection_facility)->firstOrFail();
            $datacollection->is_deleted = true;
            $datacollection->deleted_at = Carbon::now();
            $datacollection->save();

            return response()->json([
                "success" => true,
                "DataCollection" => $datacollection->id,
                "message"   => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e) {
            return response()->json([
                "success" => false,
                'error' => 'An error occurred'. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
