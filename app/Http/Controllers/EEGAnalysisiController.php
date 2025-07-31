<?php

namespace App\Http\Controllers;

use App\Models\EEGAnalysisi;
use App\Http\Requests\StoreEEGAnalysisiRequest;
use App\Http\Requests\UpdateEEGAnalysisiRequest;
use App\Http\Resources\EEGAnalysisResource;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

/**14/9/1993 */
class EEGAnalysisiController extends Controller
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
                $eEGAnalysisi = EEGAnalysisi::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eEGAnalysisi = EEGAnalysisi::Where('is_deleted',false)->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            
        if ($eEGAnalysisi->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This model is empty.',
            ], Response::HTTP_NO_CONTENT);
        }
            return EEGAnalysisResource::collection($eEGAnalysisi);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                'analysisid'        => ['required','integer',Rule::exists('analyses', 'id')],
                'eegid'             => ['required','integer',Rule::exists('e_e_g_s', 'id')],
                'lastanalysiserror' => ['nullable','string'],
                'analysisstate'     => ['nullable','in:"Available","Error","Not","Computed","Not Computed"']
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 422: Entidad no procesable
            } else {
            $eEGAnalysisi = new EEGAnalysisi();
            $eEGAnalysisi->analysis_id        = $request->analysisid;
            $eEGAnalysisi->eeg_id             = $request->eegid;
            $eEGAnalysisi->lastanalysiserror  = $request->lastanalysiserror;
            $eEGAnalysisi->analysisstate      = $request->analysisstate;
            $eEGAnalysisi->createdby          = Auth()->user()->id;
            $eEGAnalysisi->lastupdatedby      = Auth()->user()->id;
            $eEGAnalysisi->save();

            return response()->json([
                "success" => true,
                "EEGAnalysisid" => $eEGAnalysisi->analysis_id, 
                "message" => "EEG Analysis created successfully"
            ], Response::HTTP_CREATED);
        }

        } catch (\Throwable $th) {
            throw $th;

        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_BAD_REQUEST);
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
                $eEGAnalysisi = EEGAnalysisi::Where('is_deleted',false)->where('ownercompany', Auth::user()->company_id)->Where('id',$request->eeg_analysi)->first();
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $eEGAnalysisi = EEGAnalysisi::Where('is_deleted',false)->Where('id',$request->eeg_analysi)->first();
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($eEGAnalysisi->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }

            
            return EEGAnalysisResource::collection(collect([$eEGAnalysisi]));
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
            $eEGAnalysisi = EEGAnalysisi::findorfail($request->eeg_analysi);
            $validator = Validator::make($request->all(),[
                'analysisid'        => ['required','integer',Rule::exists('analyses', 'id')],
                'eegid'             => ['required','integer',Rule::exists('e_e_g_s', 'id')],
                'lastanalysiserror' => ['nullable','string'],
                'analysisstate'     => ['nullable','in:"Available","Error","Not","Computed","Not Computed"']
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], Response::HTTP_INTERNAL_SERVER_ERROR); // Código de estado 422: Entidad no procesable
            } else {
            
            $eEGAnalysisi->analysis_id        = $request->analysisid;
            $eEGAnalysisi->eeg_id             = $request->eegid;
            $eEGAnalysisi->lastanalysiserror  = $request->lastanalysiserror;
            $eEGAnalysisi->analysisstate      = $request->analysisstate;
            $eEGAnalysisi->createdby          = Auth()->user()->id;
            $eEGAnalysisi->lastupdatedby      = Auth()->user()->id;
            $eEGAnalysisi->save();

            return response()->json([
                "success"       => true,
                "EEGAnalysisid" => $eEGAnalysisi->analysis_id, 
                "message"       => "EEG Analysis updated successfully"
            ], Response::HTTP_OK);
        }

        } catch (\Throwable $th) {
            throw $th;

        } catch (Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred" . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $eEGAnalysisi = EEGAnalysisi::Where('is_deleted', false)->findorfail($request->eeg_analysi);
            $eEGAnalysisi->delete();              
            
            return response()->json([
                "success" => true,
                "eEGAnalysisi" => $eEGAnalysisi->id,
                "message" => "Deleted successfully"
            ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'TimePoint not found.'
            ], Response::HTTP_NOT_FOUND);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
