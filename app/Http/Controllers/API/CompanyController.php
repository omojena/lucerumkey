<?php

namespace App\Http\Controllers\API;

use App\Events\CompanyCrudEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Models\Log;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
//use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CompanyController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if(Auth::user()->role == 3 || Auth::user()->role == 4)
        {
            $company = Company::Where('is_deleted',false)->get();
            //Log::info('Este es un mensaje de información');
            if($company->isEmpty()){
                return response()->json([
                    "success" => false,
                    'message' => 'This user does not have an associated company.'
                ], Response::HTTP_OK);
            }else{
                return CompanyResource::collection($company);
            }            
        }
        $company = Company::Where('is_deleted',false)->where('id',Auth::user()->company_id)->get();
        //Log::info('Este es un mensaje de información');
        if($company->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This user does not have an associated company.'
            ], Response::HTTP_BAD_REQUEST);
        }else{            
            return CompanyResource::collection($company); 
        }                   
    }

    /**
     * Store a newly created resource in storage.
     */ 
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
        'companyname'       => 'required|max:255,|string|unique:companies,companyname',
        'countryoforigin'   => 'required|max:255,|string',
        'address'           => 'required|max:255,|string|unique:companies,address',
        'registeringcode'   => 'required|unique:companies,registeringcode',
        'codecreationdate'  => 'nullable',
        'expirydate'        => 'nullable',
        'createdby'         => 'nullable',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'error' => 'Validation error',
            'messages' => $validator->errors(),
        ], 422); // Código de estado 422: Entidad no procesable
    }
    
        $company = new Company();
        $company->companyname       = $request->get('companyname');
        $company->uid               = Hash::make($request->get('companyname'));
        $company->countryoforigin   = $request->get('countryoforigin');
        $company->address           = $request->get('address');
        $company->registeringcode   = Hash::make($request->get('registeringcode'));
        $company->codecreationdate  = Carbon::now();
        $company->expirydate        = $request->get('expirydate');
        $company->createdby         = Auth::user()->id;
        $company->lastupdatedby     = Auth::user()->id;
        $company->save();

        $message = "Company insert correctly";
        //event(new CompanyCrudEvent($message));       

        return response()->json([
            "success" => true,
            'message' => "Company insert correctly",
            'id' => $company->id
        ], Response::HTTP_CREATED);
        
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request)
    {
        if(Auth::user()->role == 3 || Auth::user()->role == 4){
            $company = Company::Where('is_deleted',false)->where('id',$request->company)->get();
            if($company->isEmpty()){
                return response()->json([
                    "success" => false,
                    'message' => 'This user does not have an associated company.'
                ], Response::HTTP_OK);
            }else{
                return CompanyResource::collection($company);
            }            
        }
            $company = Company::Where('is_deleted',false)->where('id',$request->company)->get();
            if($company->isEmpty()){
                return response()->json([
                    "success" => false,
                    'message' => 'This user does not have an associated company.'
                ], Response::HTTP_BAD_REQUEST);
            }else{
                return CompanyResource::collection($company); 
            }
    }
    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        try {
            $company = Company::findorfail($request->company);
            $validator = Validator::make($request->all(), [
                'companyname'       => 'required|max:255,|string|unique:companies,companyname,'.$company->id,
                'countryoforigin'   => 'required|max:255,|string',
                'address'           => 'required|max:255,|string|unique:companies,address,'.$company->id,
                'registeringcode'   => 'required|unique:companies,registeringcode,'.$company->id,
                'codecreationdate'  => 'nullable',
                'expirydate'        => 'nullable',
                'createdby'         => 'nullable',
            ]);

        if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
        }else{
            $company->companyname       = $request->get('companyname');
            $company->uid               = Hash::make($request->get('companyname'));
            $company->countryoforigin   = $request->get('countryoforigin');
            $company->address           = $request->get('address');
            $company->registeringcode   = Hash::make($request->get('registeringcode'));
            $company->codecreationdate  = Carbon::now();
            $company->expirydate        = $request->get('expirydate');
            $company->lastupdatedby     = Auth::user()->id;
            $company->save();

                return response()->json([
                "success" => true,
                'message' => "Company update correctly",
                'id' => $company->id
                ], Response::HTTP_OK);
        }
        } catch (\Throwable $th) {
            throw $th;
        }        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        try{
            DB::beginTransaction();
            $company = Company::findorfail($request->company);
            $company->delete();
            
            DB::commit();
            return response()->json([
                "success" => true,
                "message" => "Deleted correctly"
            ], Response::HTTP_OK);
        } catch (\Throwable $th)
        {
            DB::rollBack();
            throw $th;
        }        
    }

    public function filterCompany(Request $request){
        $company = Company::query();

        if ($request->filled('companyname')) {
            $company->where('companyname',$request->companyname);
        }
        if ($request->filled('country')) {
            $company->where('countryoforigin',$request->country);
        }
        if ($request->filled('address')) {
            $company->where('address',$request->address);
        }
        if ($request->filled('registeringcode')) {
            $company->where('registeringcode',$request->registeringcode);
        }
        if ($request->filled('codecreationdate')) {
            $company->where('codecreationdate',$request->codecreationdate);
        }
        
        $resuls = $company->get();

        return  CompanyResource::collection($resuls);
    }
}
