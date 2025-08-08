<?php

namespace App\Http\Controllers\API;

/**
 * @OA\PathItem(path="/api/v1/companies")
 */

use App\Http\Controllers\API\BaseApiController;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Http\Resources\CompanyResource;
use App\Services\CompanyService;
use App\Traits\PaginationTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CompanyController extends BaseApiController
{
    use PaginationTrait;
    
    protected $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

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
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Company")),
     *             @OA\Property(property="links", type="object"),
     *             @OA\Property(property="meta", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=204,
     *         description="No content - User has no associated company"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function index(Request $request)
    {
        $paginationParams = $this->validatePaginationParams($request);
        
        $companies = $this->companyService->getAllCompanies($paginationParams);
        
        if ($companies->isEmpty()) {
            return $this->noContentResponse('This user does not have an associated company.');
        }
        
        return $this->successResponse(CompanyResource::collection($companies));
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
     *                 maxLength=500,
     *                 description="Company address",
     *                 example="123 Business St, City, State 12345"
     *             ),
     *             @OA\Property(
     *                 property="registeringcode",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Registering code (must be unique)",
     *                 example="REG123456"
     *             ),
     *             @OA\Property(
     *                 property="codecreationdate",
     *                 type="string",
     *                 format="date",
     *                 description="Code creation date",
     *                 example="2023-01-01"
     *             ),
     *             @OA\Property(
     *                 property="expirydate",
     *                 type="string",
     *                 format="date",
     *                 description="Expiry date (must be after code creation date)",
     *                 example="2024-01-01"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Company created successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company created successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function store(StoreCompanyRequest $request)
    {
        $company = $this->companyService->createCompany($request->validated());
        
        return $this->createdResponse(
            new CompanyResource($company),
            'Company created successfully'
        );
    }

    /**
     * @OA\Get(
     *     path="/api/v1/companies/{id}",
     *     summary="Get a specific company",
     *     description="Returns a specific company by ID. Users can only access their associated company unless they are admin.",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function show(int $id)
    {
        $company = $this->companyService->getCompanyById($id);
        
        return $this->successResponse(new CompanyResource($company));
    }

    /**
     * @OA\Put(
     *     path="/api/v1/companies/{id}",
     *     summary="Update a company",
     *     description="Updates an existing company with validation for unique fields",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Company ID",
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
     *                 example="Acme Corporation Updated"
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
     *                 maxLength=500,
     *                 description="Company address",
     *                 example="456 Business Ave, City, State 12345"
     *             ),
     *             @OA\Property(
     *                 property="registeringcode",
     *                 type="string",
     *                 maxLength=255,
     *                 description="Registering code (must be unique)",
     *                 example="REG123456"
     *             ),
     *             @OA\Property(
     *                 property="codecreationdate",
     *                 type="string",
     *                 format="date",
     *                 description="Code creation date",
     *                 example="2023-01-01"
     *             ),
     *             @OA\Property(
     *                 property="expirydate",
     *                 type="string",
     *                 format="date",
     *                 description="Expiry date (must be after code creation date)",
     *                 example="2024-01-01"
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company updated successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company updated successfully"),
     *             @OA\Property(property="data", ref="#/components/schemas/Company")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function update(UpdateCompanyRequest $request, int $id)
    {
        $company = $this->companyService->updateCompany($id, $request->validated());
        
        return $this->successResponse(
            new CompanyResource($company),
            'Company updated successfully'
        );
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/companies/{id}",
     *     summary="Delete a company",
     *     description="Soft deletes a company (marks as deleted but keeps in database)",
     *     tags={"Companies"},
     *     security={{"Bearer": {}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="Company ID",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Company deleted successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Company deleted successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Company not found"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function destroy(int $id)
    {
        $this->companyService->deleteCompany($id);
        
        return $this->successResponse([], 'Company deleted successfully');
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
     *     @OA\Parameter(
     *         name="country",
     *         in="query",
     *         description="Filter by country of origin",
     *         required=false,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Company"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized"
     *     )
     * )
     */
    public function filterCompany(Request $request)
    {
        $companies = collect();
        
        if ($request->has('search')) {
            $companies = $this->companyService->searchByName($request->search);
        } elseif ($request->has('country')) {
            $companies = $this->companyService->getByCountry($request->country);
        }
        
        return $this->successResponse(CompanyResource::collection($companies));
    }
}
