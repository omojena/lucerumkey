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

class InvestigationTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $investigationType = InvestigationType::all();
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
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $investigationType = new InvestigationType();
                $investigationType->name = $request->name;
                $investigationType->createdby             = Auth::user()->id;
                $investigationType->lastupdatedby         = Auth::user()->id;
                $investigationType->save();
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
    public function show(InvestigationType $investigationType)
    {
        try {
            $investigationType = InvestigationType::Where('id',$investigationType->id)->first();
            // El registro no está vacío, devolver los recursos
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
            $investigationType = InvestigationType::findorfail($request->investigationType);
            $validator = Validator::make($request->all(),[
                "name" => "required|string|min:1|max:255",
                
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $investigationType = new InvestigationType();
                $investigationType->name = $request->name;
                $investigationType->createdby             = Auth::user()->id;
                $investigationType->lastupdatedby         = Auth::user()->id;
                $investigationType->save();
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
    public function destroy(InvestigationType $investigationType)
    {
        //
    }
}
