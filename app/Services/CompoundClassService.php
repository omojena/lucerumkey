<?php

namespace App\Services;

use App\Events\GenInfCrudEvent;
use App\Models\CompoundClass;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class CompoundClassService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted compound classes for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllCompoundClasses(int $perPage = 15): LengthAwarePaginator
    {
        $query = CompoundClass::where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get a specific compound class by ID
     *
     * @param int $id
     * @return CompoundClass|null
     */
    public function getCompoundClassById(int $id): ?CompoundClass
    {
        $query = CompoundClass::where('is_deleted', false)
            ->where('id', $id);
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new compound class
     *
     * @param array $data
     * @param User $user
     * @return CompoundClass
     * @throws Exception
     */
    public function createCompoundClass(array $data, User $user): CompoundClass
    {
        return DB::transaction(function () use ($data, $user) {
            // Verify user has access to the company
            if (!$this->userHasAdminAccess() && !$this->userHasRestrictedAccess()) {
                throw new Exception('Unauthorized access to create compound class');
            }

            $compoundClass = CompoundClass::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'uid' => \Illuminate\Support\Facades\Hash::make($data['name'] . time()),
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('CREATE', $compoundClass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $compoundClass;
        });
    }

    /**
     * Update an existing compound class
     *
     * @param CompoundClass $compoundClass
     * @param array $data
     * @param User $user
     * @return CompoundClass
     * @throws Exception
     */
    public function updateCompoundClass(CompoundClass $compoundClass, array $data, User $user): CompoundClass
    {
        return DB::transaction(function () use ($compoundClass, $data, $user) {
            // Verify user has access to the compound class's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($compoundClass->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to update compound class from different company');
                }
            }

            $compoundClass->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('UPDATE', $compoundClass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $compoundClass->fresh();
        });
    }

    /**
     * Delete a compound class (soft delete)
     *
     * @param CompoundClass $compoundClass
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteCompoundClass(CompoundClass $compoundClass, User $user): bool
    {
        return DB::transaction(function () use ($compoundClass, $user) {
            // Verify user has access to the compound class's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($compoundClass->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to delete compound class from different company');
                }
            }

            $compoundClass->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('DELETE', $compoundClass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return true;
        });
    }

    /**
     * Check if a compound class name exists
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $query = CompoundClass::where('name', $name)
            ->where('is_deleted', false);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $this->applyCompanyFilter($query);

        return $query->exists();
    }

    /**
     * Get compound classes by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = CompoundClass::where('ownercompany', $companyId);

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }

    /**
     * Search compound classes by name
     *
     * @param string $searchTerm
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function searchByName(string $searchTerm, int $perPage = 15): LengthAwarePaginator
    {
        $query = CompoundClass::where('is_deleted', false)
            ->where('name', 'like', '%' . $searchTerm . '%');

        $this->applyCompanyFilter($query);

        return $query->paginate($perPage);
    }
} 