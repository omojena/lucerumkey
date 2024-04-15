<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CompanyController extends Controller
{
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
            if(Auth::user()->role == 3 || Auth::user()->role == 4){
                $company = Company::Where('is_deleted',false)->get();
                return CompanyResource::collection($company);            
            }
            $company = Company::Where('is_deleted',false)->where('id',Auth::user()->company_id)->get();
            return CompanyResource::collection($company);        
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
            'error' => 'Error de validación',
            'messages' => $validator->errors(),
        ], 422); // Código de estado 422: Entidad no procesable
    }
    if(true){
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
        
        return response()->json([
            "success" => true,
            'msg' => "Company insert correctly"
        ], 201);

    }else{

    }
        
    }

    /**
     * Display the specified resource.
     */
    public function show(Company $company)
    {
        if(Auth::user()->role == 3 || Auth::user()->role == 4){
            $company = Company::Where('is_deleted',false)->with('Users')->get();
            return CompanyResource::collection($company);            
        }
        $company = Company::Where('is_deleted',false)->Where('id',$company->id)->with('Users')->get();
        return CompanyResource::collection($company); 
    }

    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request)
    {
        $company = Company::findorfail($request->company);
        $validator = Validator::make($request->all(), [
            'companyname'       => 'required|max:255,|string|unique:companies,companyname,'.$company->id,
            'countryoforigin'   => 'required|max:255,|string',
            'address'           => 'required|max:255,|string|unique:companies,address,'.$company->id,
            'registeringcode'   => 'required|unique:companies,registeringcode'.$company->id,
            'codecreationdate'  => 'nullable',
            'expirydate'        => 'nullable',
            'createdby'         => 'nullable',
        ]);

        if ($validator->fails()) {
                return response()->json([
                    'error' => 'Error de validación',
                    'messages' => $validator->errors(),
                ], 422); // Código de estado 422: Entidad no procesable
        }

        if (!$company) {
            return response()->json([
                "res" => "error",
                "msg" => "Company not found",
            ], 404);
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
            'msg' => "Company update correctly"
            ], 200);
        }
        
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $company = Company::findorfail($request->company);
        $company->is_deleted = 'true';
        $company->save();
        
        return response()->json([
            "success" => true,
            "msg" => "Deleted correctly"
        ],200);
    }
}
