<?php

namespace App\Services;

use App\Events\CompanyCrudEvent;
use App\Models\Company;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CompanyService
{
    use RoleVerificationTrait;

    /**
     * Get all companies with pagination and role-based filtering
     */
    public function getAllCompanies(array $paginationParams)
    {
        $query = Company::where('is_deleted', false);

        if (!$this->userHasAdminAccess()) {
            $query->where('id', Auth::user()->company_id);
        }

        return $query->paginate($paginationParams['per_page']);
    }

    /**
     * Get a company by ID
     */
    public function getCompanyById(int $id)
    {
        $company = Company::where('is_deleted', false)->find($id);
        
        if (!$company) {
            throw new ModelNotFoundException('Company not found');
        }
        
        // Check if user has access to this company
        if (!$this->userHasAdminAccess() && $company->id !== Auth::user()->company_id) {
            throw new ModelNotFoundException('Company not found');
        }
        
        return $company;
    }

    /**
     * Create a new company
     */
    public function createCompany(array $data)
    {
        return DB::transaction(function () use ($data) {
            $company = Company::create([
                'companyname' => $data['companyname'],
                'uid' => Hash::make($data['companyname'] . time()),
                'countryoforigin' => $data['countryoforigin'],
                'address' => $data['address'],
                'registeringcode' => $data['registeringcode'],
                'codecreationdate' => $data['codecreationdate'] ?? null,
                'expirydate' => $data['expirydate'] ?? null,
                'createdby' => Auth::id(),
                'lastupdatedby' => Auth::id(),
            ]);

            // Broadcast event
            event(new CompanyCrudEvent('created', $company));

            return $company;
        });
    }

    /**
     * Update an existing company
     */
    public function updateCompany(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {
            $company = $this->getCompanyById($id);
            
            $company->update([
                'companyname' => $data['companyname'],
                'countryoforigin' => $data['countryoforigin'],
                'address' => $data['address'],
                'registeringcode' => $data['registeringcode'],
                'codecreationdate' => $data['codecreationdate'] ?? null,
                'expirydate' => $data['expirydate'] ?? null,
                'lastupdatedby' => Auth::id(),
            ]);

            // Broadcast event
            event(new CompanyCrudEvent('updated', $company));

            return $company;
        });
    }

    /**
     * Delete a company (soft delete)
     */
    public function deleteCompany(int $id)
    {
        return DB::transaction(function () use ($id) {
            $company = $this->getCompanyById($id);
            
            $company->update([
                'is_deleted' => true,
                'lastupdatedby' => Auth::id(),
            ]);

            // Broadcast event
            event(new CompanyCrudEvent('deleted', $company));

            return $company;
        });
    }

    /**
     * Check if company name exists
     */
    public function nameExists(string $name, int $excludeId = null): bool
    {
        $query = Company::where('companyname', $name)
            ->where('is_deleted', false);
            
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        return $query->exists();
    }

    /**
     * Get companies by country of origin
     */
    public function getByCountry(string $country)
    {
        $query = Company::where('countryoforigin', $country)
            ->where('is_deleted', false);

        if (!$this->userHasAdminAccess()) {
            $query->where('id', Auth::user()->company_id);
        }
        
        return $query->get();
    }

    /**
     * Search companies by name
     */
    public function searchByName(string $searchTerm)
    {
        $query = Company::where('companyname', 'LIKE', "%{$searchTerm}%")
            ->where('is_deleted', false);
            
        if (!$this->userHasAdminAccess()) {
            $query->where('id', Auth::user()->company_id);
        }
        
        return $query->get();
    }
} 