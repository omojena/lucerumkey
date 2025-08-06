<?php

namespace App\Services;

use App\Events\GenInfCrudEvent;
use App\Models\CompoundSubclass;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class CompoundSubclassService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted compound subclasses for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllCompoundSubclasses(int $perPage = 15): LengthAwarePaginator
    {
        $query = CompoundSubclass::where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get a specific compound subclass by ID
     *
     * @param int $id
     * @return CompoundSubclass|null
     */
    public function getCompoundSubclassById(int $id): ?CompoundSubclass
    {
        $query = CompoundSubclass::where('is_deleted', false)
            ->where('id', $id);
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new compound subclass
     *
     * @param array $data
     * @param User $user
     * @return CompoundSubclass
     * @throws Exception
     */
    public function createCompoundSubclass(array $data, User $user): CompoundSubclass
    {
        return DB::transaction(function () use ($data, $user) {
            // Verify user has access to the company
            if (!$this->userHasAdminAccess() && !$this->userHasRestrictedAccess()) {
                throw new Exception('Unauthorized access to create compound subclass');
            }

            $compoundSubclass = CompoundSubclass::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'compoundclass_id' => $data['compoundclass_id'] ?? null,
                'uid' => \Illuminate\Support\Facades\Hash::make($data['name'] . time()),
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('CREATE', $compoundSubclass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $compoundSubclass;
        });
    }

    /**
     * Update an existing compound subclass
     *
     * @param CompoundSubclass $compoundSubclass
     * @param array $data
     * @param User $user
     * @return CompoundSubclass
     * @throws Exception
     */
    public function updateCompoundSubclass(CompoundSubclass $compoundSubclass, array $data, User $user): CompoundSubclass
    {
        return DB::transaction(function () use ($compoundSubclass, $data, $user) {
            // Verify user has access to the compound subclass's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($compoundSubclass->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to update compound subclass from different company');
                }
            }

            $compoundSubclass->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'compoundclass_id' => $data['compoundclass_id'] ?? null,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('UPDATE', $compoundSubclass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $compoundSubclass->fresh();
        });
    }

    /**
     * Delete a compound subclass (soft delete)
     *
     * @param CompoundSubclass $compoundSubclass
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteCompoundSubclass(CompoundSubclass $compoundSubclass, User $user): bool
    {
        return DB::transaction(function () use ($compoundSubclass, $user) {
            // Verify user has access to the compound subclass's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($compoundSubclass->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to delete compound subclass from different company');
                }
            }

            $compoundSubclass->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('DELETE', $compoundSubclass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return true;
        });
    }

    /**
     * Check if a compound subclass name exists
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $query = CompoundSubclass::where('name', $name)
            ->where('is_deleted', false);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $this->applyCompanyFilter($query);

        return $query->exists();
    }

    /**
     * Get compound subclasses by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = CompoundSubclass::where('ownercompany', $companyId);

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }

    /**
     * Get compound subclasses by compound class
     *
     * @param int $compoundClassId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getByCompoundClass(int $compoundClassId, int $perPage = 15): LengthAwarePaginator
    {
        $query = CompoundSubclass::where('is_deleted', false)
            ->where('compoundclass_id', $compoundClassId);

        $this->applyCompanyFilter($query);

        return $query->paginate($perPage);
    }

    /**
     * Search compound subclasses by name
     *
     * @param string $searchTerm
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function searchByName(string $searchTerm, int $perPage = 15): LengthAwarePaginator
    {
        $query = CompoundSubclass::where('is_deleted', false)
            ->where('name', 'like', '%' . $searchTerm . '%');

        $this->applyCompanyFilter($query);

        return $query->paginate($perPage);
    }
} 