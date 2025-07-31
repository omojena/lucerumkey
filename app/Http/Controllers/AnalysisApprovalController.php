<?php

namespace App\Http\Controllers;

use App\Models\AnalysisApproval;
use App\Http\Requests\StoreAnalysisApprovalRequest;
use App\Http\Requests\UpdateAnalysisApprovalRequest;
use App\Http\Resources\AnalysisApprovalResource;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Traits\PaginationTrait;

class AnalysisApprovalController extends Controller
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
               $analysisApproval = AnalysisApproval::Where('is_deleted', false)->where('ownercompany',Auth::user()->company_id)
                                            ->paginate($paginationParams['per_page']);
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysisApproval = AnalysisApproval::Where('is_deleted', false) ->paginate($paginationParams['per_page']);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            if ($analysisApproval->isEmpty()) 
            {
                return response()->json([
                    "success" => false,
                    'mensaje' => 'This model is empty'
                ], Response::HTTP_NO_CONTENT);
            }
            return AnalysisApprovalResource::collection($analysisApproval);
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(),[
                "analysisid"    => ['required','integer',Rule::exists('analyses', 'id')],
                "approvalstep"  => ['required','in:Internal,Final'],
                "status"        => ['required','in:Pending,Approved,Rejected'],
                "approvaldate"  => 'nullable',
                "notes"         => 'nullable|string',
                "approvedby"    => ['nullable','integer',Rule::exists('users', 'id')],
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                
                $analysisApproval = new AnalysisApproval();
                $analysisApproval->analysisid       = $request->analysisid;
                $analysisApproval->approvalstep     = $request->approvalstep;
                $analysisApproval->status           = $request->status;
                $analysisApproval->approvaldate     = $request->approvaldate;
                $analysisApproval->notes            = $request->notes;
                $analysisApproval->approvedby       = Auth::user()->id;
                $analysisApproval->createdby        = Auth::user()->id;
                $analysisApproval->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisApproval->lastupdatedby    = Auth::user()->id;
                $analysisApproval->save();
    
                return response()->json([
                    "success" => true,
                    "Analysisid" => $analysisApproval->id,
                    "message" => "Analysis Approval created correctly"
                ], Response::HTTP_CREATED);
            } 
        } catch (\Throwable $th) {
            throw $th;
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Approval: " . $e->getMessage(),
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
                $analysisApproval = AnalysisApproval::Where('is_deleted', false)->where('ownercompany',Auth::user()->company_id)
                                            ->findorfail($request->anlysis_approval);                
            } elseif (Auth::user()->role == 4) {
                // Si el usuario es administrador, no se aplica filtro de empresa
                $analysisApproval = AnalysisApproval::Where('is_deleted', false)->findorfail($request->anlysis_approval);                
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized role.'
                ], Response::HTTP_UNAUTHORIZED);
            } 
            return AnalysisApprovalResource::collection(collect([$analysisApproval])); 
                
        } catch (\Throwable $th) {
            throw $th;
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found."
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Approval: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }       
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $analysisApproval = AnalysisApproval::findorfail($request->anlysis_approval);
            $validator = Validator::make($request->all(),[
                "analysisid"    => ['required','integer',Rule::exists('analyses', 'id')],
                "approvalstep"  => ['required','in:Internal,Final'],
                "status"        => ['required','in:Pending,Approved,Rejected'],
                "approvaldate"  => 'nullable',
                "notes"         => 'nullable|string',
                "approvedby"    => ['nullable','integer',Rule::exists('users', 'id')],
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } else {
                $analysisApproval->analysisid       = $request->analysisid;
                $analysisApproval->approvalstep     = $request->approvalstep;
                $analysisApproval->status           = $request->status;
                $analysisApproval->approvaldate     = $request->approvaldate;
                $analysisApproval->notes            = $request->notes;
                $analysisApproval->approvedby       = Auth::user()->id;
                $analysisApproval->createdby        = Auth::user()->id;
                $analysisApproval->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisApproval->lastupdatedby    = Auth::user()->id;
                $analysisApproval->save();
    
                return response()->json([
                    "success" => true,
                    "Analysisid" => $analysisApproval->id,
                    "message" => "Analysis Approval updated correctly"
                ], Response::HTTP_OK);
            } 
        } catch (\Throwable $th) {
            throw $th;
        
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found."
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Approval: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try {
            $analysisApproval = AnalysisApproval::Where('is_deleted', false)->where('ownercompany',Auth::user()->company_id)
                                            ->findorfail($request->anlysis_approval);
                $analysisApproval->is_deleted = true;
                $analysisApproval->save();

                return response()->json([
                    "success" => true,
                    "Analysisid" => $analysisApproval->id,
                    "message" => "Analysis Approval deleted correctly"
                ], Response::HTTP_OK);
        } catch (\Throwable $th) {
            throw $th;
        }catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found."
            ], Response::HTTP_NOT_FOUND);
        }        
    }

    /**
     * Obtener approbation's Pendientes para Paso Final
     */
    public function ApprovalFinal(Request $request){

        try {
            $company = Company::findorfail($request->companyId);
            if ($company->id != Auth::user()->company_id){
                return response()->json([
                    "success" => false,
                    "message" => "You do not have permission to view pending approvals for this company.",
                ], Response::HTTP_FORBIDDEN);
            }else{
                $analysisApproval = AnalysisApproval::where('ownercompany',$company->id)->where('status','Pending')
                                                ->where('approvalstep','Final')->paginate($paginationParams['per_page']);
                return AnalysisApprovalResource::collection($analysisApproval);     
            }            
        } catch (ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "The specified company does not exist"
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Approval: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function Approvals(Request $request){
        
        try {
            $analysisApproval = AnalysisApproval::Where('ownercompany',Auth::user()->company_id)->where('id',$request->approvalId)->first();
            $validator = Validator::make($request->all(),[
                "analysisid"    => ['nullable','integer',Rule::exists('analyses', 'id')],
                "approvalstep"  => ['nullable','in:Internal,Final'],
                "status"        => ['required','in:Pending,Approved,Rejected'],
                "approvaldate"  => 'nullable',
                "notes"         => 'required|string',
                "approvedby"    => ['nullable','integer',Rule::exists('users', 'id')],
            ]);
    
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } elseif ($analysisApproval->status == 'Pending' && $analysisApproval->approvalstep == 'Final') {
                $analysisApproval->analysisid       = $request->has('analysisid') ? $request->analysisid : $analysisApproval->analysisid;
                $analysisApproval->approvalstep     = $request->has('approvalstep') ? $request->approvalstep : $analysisApproval->approvalstep;
                $analysisApproval->status           = $request->status;
                $analysisApproval->notes            = $request->notes;
                $analysisApproval->approvedby       = Auth::user()->id;
                $analysisApproval->approvaldate     = Carbon::now()->toDateTimeString();
                $analysisApproval->createdby        = Auth::user()->id;
                $analysisApproval->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisApproval->lastupdatedby    = Auth::user()->id;
                $analysisApproval->save();

                // Crear una instancia del recurso y obtener los datos de Approval
                $resource = new AnalysisApprovalResource($analysisApproval);
                $approvalData = $resource->Approvals(); // Llamar a la función Approvals

                
                return response()->json([
                    "success" => true,
                    "data" => $approvalData,
                ], Response::HTTP_OK);
            } 
        } catch (\Throwable $th) {
            throw $th;
        
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found."
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Approval: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /** 
     * Create or Update Analysis Approval 
     * */
    public function CreateorUpdateApproval(Request $request){
        try{
            
            $validator = Validator::make($request->all(),[
                "analysisid"    => ['nullable','integer',Rule::exists('analyses', 'id')],
                "approvalstep"  => ['nullable','in:Internal,Final'],
                "status"        => ['required','in:Pending,Approved,Rejected'],
                "approvaldate"  => 'nullable',
                "notes"         => 'required|string',
                "approvedby"    => ['nullable','integer',Rule::exists('users', 'id')],
            ]);

            $analysisApproval = AnalysisApproval::Where('analysisid',$request->analysisid)->orderBy('approvaldate', 'desc')->first();
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
            } elseif($analysisApproval && $analysisApproval->status == "Pending") {
                $analysisApproval->analysisid       = $request->has('analysisid') ? $request->analysisid : $analysisApproval->analysisid;;
                $analysisApproval->approvalstep     = $request->has('approvalstep') ? $request->approvalstep : $analysisApproval->approvalstep;;
                $analysisApproval->status           = $request->status;
                $analysisApproval->approvaldate     = Carbon::now()->toDateTimeString();;
                $analysisApproval->notes            = $request->notes;
                $analysisApproval->approvedby       = Auth::user()->id;
                $analysisApproval->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisApproval->lastupdatedby    = Auth::user()->id;
                $analysisApproval->save();

                $resource = new AnalysisApprovalResource($analysisApproval);
                $approvalData = $resource->CreatedorUpdate(); // Llamar a la función Approvals

                return response()->json([
                    "success" => true,
                    "Analysisid" => $approvalData,
                    "message" => "Analysis Approval updated correctly"
                ], Response::HTTP_OK);
            } elseif ($analysisApproval && $analysisApproval->status == "Approved" && $analysisApproval->approvalstep == "Internal") {
                return response()->json([
                    "success" => false,
                    "message" => "Internal approval already completed. Cannot create a new internal approval."
                ], Response::HTTP_CONFLICT);
            } elseif ($analysisApproval && $analysisApproval->status != "Rejected" && $analysisApproval->approvalstep == "Final") {
                return response()->json([
                    "success" => false,
                    "message" => "Final approval already completed and not rejected. Cannot create a new approval."
                ], Response::HTTP_CONFLICT);
            } elseif ($analysisApproval && ($analysisApproval->status == "Rejected" && $analysisApproval->approvalstep == "Final") || ($analysisApproval->status == "Approved" && $analysisApproval->approvalstep == "Final")) {
                $analysisApproval = new AnalysisApproval();
                $analysisApproval->analysisid       = $request->has('analysisid') ? $request->analysisid : $analysisApproval->analysisid;;
                $analysisApproval->approvalstep     = $request->has('approvalstep') ? $request->approvalstep : $analysisApproval->approvalstep;;
                $analysisApproval->status           = $request->status;
                $analysisApproval->approvaldate     = Carbon::now()->toDateTimeString();;
                $analysisApproval->notes            = $request->notes;
                $analysisApproval->approvedby       = Auth::user()->id;
                $analysisApproval->createdby        = Auth::user()->id;
                $analysisApproval->ownercompany     = $request->has('ownercompany') ? $request->ownercompany : Auth::user()->company_id;
                $analysisApproval->save();

                $resource = new AnalysisApprovalResource($analysisApproval);
                $approvalData = $resource->CreatedorUpdate(); // Llamar a la función Approvals

                return response()->json([
                    "success" => true,
                    "message" => "Analysis Approval created correctly",
                    "Analysisid" => $approvalData                    
                ], Response::HTTP_OK);
            } 
        } catch (\Throwable $th) {
            throw $th;
        
        } catch(ModelNotFoundException $e){
            return response()->json([
                "success" => false,
                "message" => "Model not found."
            ], Response::HTTP_NOT_FOUND);
        } catch (\Exception $e){
            return response()->json([
                "success" => false,
                "message" => "An error occurred while created Analysis Approval: " . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        } 
    }

}
