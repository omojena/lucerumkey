<?php

namespace App\Services;

use App\Events\GenInfCrudEvent;
use App\Models\TargetClass;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class TargetClassService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted target classes for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllTargetClasses(int $perPage = 15): LengthAwarePaginator
    {
        $query = TargetClass::where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get a specific target class by ID
     *
     * @param int $id
     * @return TargetClass|null
     */
    public function getTargetClassById(int $id): ?TargetClass
    {
        $query = TargetClass::where('is_deleted', false)
            ->where('id', $id);
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new target class
     *
     * @param array $data
     * @param User $user
     * @return TargetClass
     * @throws Exception
     */
    public function createTargetClass(array $data, User $user): TargetClass
    {
        return DB::transaction(function () use ($data, $user) {
            // Verify user has access to the company
            if (!$this->userHasAdminAccess() && !$this->userHasRestrictedAccess()) {
                throw new Exception('Unauthorized access to create target class');
            }

            $targetClass = TargetClass::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('CREATE', $targetClass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $targetClass;
        });
    }

    /**
     * Update an existing target class
     *
     * @param TargetClass $targetClass
     * @param array $data
     * @param User $user
     * @return TargetClass
     * @throws Exception
     */
    public function updateTargetClass(TargetClass $targetClass, array $data, User $user): TargetClass
    {
        return DB::transaction(function () use ($targetClass, $data, $user) {
            // Verify user has access to the target class's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($targetClass->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to update target class from different company');
                }
            }

            $targetClass->update([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('UPDATE', $targetClass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $targetClass->fresh();
        });
    }

    /**
     * Soft delete a target class
     *
     * @param TargetClass $targetClass
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteTargetClass(TargetClass $targetClass, User $user): bool
    {
        return DB::transaction(function () use ($targetClass, $user) {
            // Verify user has access to the target class's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($targetClass->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to delete target class from different company');
                }
            }

            $targetClass->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('DELETE', $targetClass));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return true;
        });
    }

    /**
     * Check if target class name exists
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $query = TargetClass::where('name', $name)
            ->where('is_deleted', false);
        
        $this->applyCompanyFilter($query);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Get target classes by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = TargetClass::where('ownercompany', $companyId);

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }

    /**
     * Search target classes by name
     *
     * @param string $searchTerm
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function searchByName(string $searchTerm, int $perPage = 15): LengthAwarePaginator
    {
        $query = TargetClass::where('is_deleted', false)
            ->where('name', 'like', '%' . $searchTerm . '%');
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }
} 