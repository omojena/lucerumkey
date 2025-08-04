<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/companies")
 */

use App\Events\CompanyCrudEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Models\Log;
use App\Traits\PaginationTrait;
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
    use PaginationTrait;
    
    /**
     * @OA\Get(
     *     path="/api/v1/companies",
     *     summary="Get all companies",
     *     description="Returns a paginated list of all non-deleted companies. Admin users see all companies, regular users see only their associated company.",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Page number",
     *         required=false,
     *         @OA\Schema(type="integer", default=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Items per page",
     *         required=false,
     *         @OA\Schema(type="integer", default=15)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Companies list retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Company")),
     *             @OA\Property(property="current_page", type="integer"),
     *             @OA\Property(property="per_page", type="integer"),
     *             @OA\Property(property="total", type="integer")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No companies available",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="This user does not have an associated company.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function index(Request $request)
    {
        $paginationParams = $this->validatePaginationParams($request);
        
        if(Auth::user()->role == 4)
        {
            $company = Company::Where('is_deleted',false)
                ->paginate($paginationParams['per_page']);
            //Log::info('Este es un mensaje de información');
        }elseif (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            $company = Company::Where('is_deleted',false)
                ->where('id',Auth::user()->company_id)
                ->paginate($paginationParams['per_page']);
        }
            //Log::info('Este es un mensaje de información');
        if($company->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This user does not have an associated company.'
            ], Response::HTTP_NO_CONTENT);
        }else{            
            return CompanyResource::collection($company); 
        }                   
    }

    /**
     * @OA\Post(
     *     path="/api/v1/companies",
     *     summary="Create a new company",
     *     description="Creates a new company with validation for unique fields",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"companyname", "countryoforigin", "address", "registeringcode"},
     *             @OA\Property(
     *                 property="companyname",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Company name (must be unique)",
     *                 example="Acme Corporation"
     *             ),
     *             @OA\Property(
     *                 property="countryoforigin",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Country of origin",
     *                 example="United States"
     *             ),
     *             @OA\Property(
     *                 property="address",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Company address (must be unique)",
     *                 example="123 Main St, City, State"
     *             ),
     *             @OA\Property(
     *                 property="registeringcode",
     *                 type="string",
     *                 description="Company registration code (must be unique)",
     *                 example="REG123456"
     *             ),
     *             @OA\Property(
     *                 property="expirydate",
     *                 type="string",
     *                 format="date",
     *                 description="Expiry date (optional)",
     *                 example="2025-12-31"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Company created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company insert correctly"),
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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
     * @OA\Get(
     *     path="/api/v1/companies/{company}",
     *     summary="Get a specific company",
     *     description="Returns the details of a specific company by ID",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Company"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(Request $request)
    {
        if(Auth::user()->role == 4)
        {
            $company = Company::Where('is_deleted',false)->where('id',$request->company)->get();
            //Log::info('Este es un mensaje de información');
        }elseif (Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3) {
            $company = Company::Where('is_deleted',false)->where('id',Auth::user()->company_id)->get();
        }
        if($company->isEmpty()){
            return response()->json([
                "success" => false,
                'message' => 'This user does not have an associated company.'
            ], Response::HTTP_OK);
        }else{
            return CompanyResource::collection($company);
        }   
    }
    
    /**
     * @OA\Put(
     *     path="/api/v1/companies/{company}",
     *     summary="Update a company",
     *     description="Updates an existing company with validation for unique fields",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         description="ID of the company to update",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"companyname", "countryoforigin", "address", "registeringcode"},
     *             @OA\Property(
     *                 property="companyname",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Company name (must be unique)",
     *                 example="Acme Corporation"
     *             ),
     *             @OA\Property(
     *                 property="countryoforigin",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Country of origin",
     *                 example="United States"
     *             ),
     *             @OA\Property(
     *                 property="address",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Company address (must be unique)",
     *                 example="123 Main St, City, State"
     *             ),
     *             @OA\Property(
     *                 property="registeringcode",
     *                 type="string",
     *                 description="Company registration code (must be unique)",
     *                 example="REG123456"
     *             ),
     *             @OA\Property(
     *                 property="expirydate",
     *                 type="string",
     *                 format="date",
     *                 description="Expiry date (optional)",
     *                 example="2025-12-31"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company updated successfully"),
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation errors",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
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
     * @OA\Delete(
     *     path="/api/v1/companies/{company}",
     *     summary="Delete a company",
     *     description="Deletes a company (soft delete)",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="company",
     *         in="path",
     *         description="ID of the company to delete",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company deleted successfully"),
     *             @OA\Property(property="id", type="integer", example=1)
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(Request $request)
    {
        try{
            DB::beginTransaction();
            $company = Company::Where('is_deleted', false)->findorfail($request->company);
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

    /**
     * @OA\Get(
     *     path="/api/v1/companies/filter",
     *     summary="Filter companies",
     *     description="Filter companies by various criteria",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search term for company name",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Filtered companies retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Company"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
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
