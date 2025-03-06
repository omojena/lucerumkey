<?php

namespace App\Http\Controllers;

use App\Models\AnalysisApproval;
use App\Http\Requests\StoreAnalysisApprovalRequest;
use App\Http\Requests\UpdateAnalysisApprovalRequest;
use App\Http\Resources\AnalysisApprovalResource;
use App\Models\Company;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AnalysisApprovalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $analysisApproval = AnalysisApproval::Where('is_deleted', false)->where('ownercompany',Auth::user()->company_id)
                                            ->get();
        if($analysisApproval->isEmpty()){
            return response()->json([
                "success" => false,
                "message" => "This model is empty"
            ], Response::HTTP_OK);
        }else{
            return AnalysisApprovalResource::collection($analysisApproval);
        }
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
            $analysisApproval = AnalysisApproval::Where('is_deleted', false)->where('ownercompany',Auth::user()->company_id)
                                            ->findorfail($request->anlysis_approval);                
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
     * Obtener Aprobaciones Pendientes para Paso Final
     */
    public function ApprovalFinal(Request $request){

        try {
            $company = Company::findorfail($request->companyId);
           if ($company->id != Auth::user()->company_id){
                return response()->json([
                    "success" => false,
                    "message" => "You do not have permission to view pending approvals for this company.",
                    "comany" => $company
                ], Response::HTTP_FORBIDDEN);
            }else{
                $analysisApproval = AnalysisApproval::where('ownercompany',$company->id)->where('status','Pending')
                                                ->where('approvalstep','Final')->get();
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
}
