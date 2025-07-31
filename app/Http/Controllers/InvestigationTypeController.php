<?php

namespace App\Http\Controllers;

use App\Models\InvestigationType;
use App\Http\Requests\StoreInvestigationTypeRequest;
use App\Http\Requests\UpdateInvestigationTypeRequest;
use App\Http\Resources\InvestigationTypeResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class InvestigationTypeController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $investigationType = InvestigationType::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        if ($investigationType->isEmpty()) {
            return response()->json([
                "success" => false,
                'message' => 'This model is empty.',
            ], Response::HTTP_BAD_REQUEST);
        } else {
            return InvestigationTypeResource::collection($investigationType);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                "name" => "required|string|min:1|max:255",
                
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); 
            } else {
                $investigationType = new InvestigationType();
                $investigationType->name                  = $request->name;
                $investigationType->createdby             = Auth::user()->id;
                $investigationType->lastupdatedby         = Auth::user()->id;
                $investigationType->save();
                return response()->json([
                    "success" => true,
                    "investigationType" => $investigationType->id,
                    "message"   => "Created successfully"
                ], Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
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
            $investigationType = InvestigationType::Where('id',$request->investigation_type)->first();
            
            return InvestigationTypeResource ::collection(collect([$investigationType]));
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
            $investigationType = InvestigationType::findorfail($request->investigation_type);
            $validator = Validator::make($request->all(),[
                "name" => "required|string|min:1|max:255",
                
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $investigationType->name            = $request->name;
                $investigationType->createdby       = Auth::user()->id;
                $investigationType->lastupdatedby   = Auth::user()->id;
                $investigationType->save();

                return response()->json([
                    "success" => true,
                    "investigationType" => $investigationType->id,
                    "message"   => "Updated successfully"
                ], Response::HTTP_OK);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found ". $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $investigationType = InvestigationType::Where('is_deleted', false)->findorfail($request->investigation_type);
            $investigationType->is_deleted = true;
            $investigationType->save();

            return response()->json([
                "success" => true,
                "investigationType" => $investigationType->id,
                "message"   => "deleted successfully"
            ], Response::HTTP_OK);

        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                'error' => 'An error occurred: '. $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found ". $e->getMessage()
            ], Response::HTTP_NOT_FOUND);
        }
    }
}
