<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\EfectonSleepResource;
use App\Models\EffectonSleep;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Traits\PaginationTrait;

class EffectonSleepController extends Controller
{
    use PaginationTrait;
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request) {
        $paginationParams = $this->validatePaginationParams($request);
        
        $effectonSleep = EffectonSleep::Where('is_deleted',false)->paginate($paginationParams['per_page']);
        
        return EfectonSleepResource::collection($effectonSleep);
    } 
        
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name'  => 'required|unique:effecton_sleeps,name'
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {        
                $effectonSleep = new EffectonSleep();
                $effectonSleep->name            = $request->name;
                $effectonSleep->createdby       = Auth::user()->id;
                $effectonSleep->lastupdatedby   = Auth::user()->id;
                $effectonSleep->save();
        
                return response()->json([
                    "success" => true,
                    "effectonSleep" => $effectonSleep->id,
                    "msg" => "Created successfully"
                ] , Response::HTTP_CREATED);
            }
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);            
        }        
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        try{
            $effectonSleep = EffectonSleep::Where('is_deleted',false)->Where('id',$request->effectionsleep)->first();
            return EfectonSleepResource::collection(collect([$effectonSleep]));
        } catch (\Throwable $th){
            throw $th;
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                'message' => "This model not found "
            ], 404);
        }
    }
    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $effectonSleep = EffectonSleep::findorfail($request->effectionsleep);
            $validator = Validator::make($request->all(), [
                'name'  => 'required|unique:effecton_sleeps,name'. $effectonSleep->id,
            ]);
        
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $effectonSleep->name            = $request->name;
                $effectonSleep->lastupdatedby   = Auth::user()->id;
                $effectonSleep->save();

                return response()->json([
                    "success" => true,
                    "effectonSleep" => $effectonSleep->id,
                    "message" => "Update successfully"
                ] , Response::HTTP_OK);
            }        
        } catch (\Throwable $th) {
            throw $th;
        } catch(\Exception $e){
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        } catch(ModelNotFoundException $e){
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
            $effectonSleep = EffectonSleep::Where('is_deleted', false)->findorfail($request->effectionsleep);
            $effectonSleep->is_deleted = true;
            $effectonSleep->deleted_at = Carbon::now();
            $effectonSleep->save();

            return response()->json([
                "success" => true,
                "effectonSleep" => $effectonSleep,
                "message" => "Delete successfully"
            ] , Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e) {
            return response()->json([
                "success"       => false,
                "message" => "An error occurred: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);

        }
        catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "This model not found."
            ], Response::HTTP_NOT_FOUND);
        }
        
    }
}
