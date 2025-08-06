<?php

namespace App\Services;

use App\Events\GenInfCrudEvent;
use App\Models\Strain;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class StrainService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted strains for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllStrains(int $perPage = 15): LengthAwarePaginator
    {
        $query = Strain::where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->with('specie')->paginate($perPage);
    }

    /**
     * Get a specific strain by ID
     *
     * @param int $id
     * @return Strain|null
     */
    public function getStrainById(int $id): ?Strain
    {
        $query = Strain::where('is_deleted', false)
            ->where('id', $id)
            ->with('specie');
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new strain
     *
     * @param array $data
     * @param User $user
     * @return Strain
     * @throws Exception
     */
    public function createStrain(array $data, User $user): Strain
    {
        return DB::transaction(function () use ($data, $user) {
            // Verify user has access to the company
            if (!$this->userHasAdminAccess() && !$this->userHasRestrictedAccess()) {
                throw new Exception('Unauthorized access to create strain');
            }

            $strain = Strain::create([
                'name' => $data['name'],
                'specie_id' => $data['specie_id'] ?? null,
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('CREATE', $strain));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $strain->load('specie');
        });
    }

    /**
     * Update an existing strain
     *
     * @param Strain $strain
     * @param array $data
     * @param User $user
     * @return Strain
     * @throws Exception
     */
    public function updateStrain(Strain $strain, array $data, User $user): Strain
    {
        return DB::transaction(function () use ($strain, $data, $user) {
            // Verify user has access to the strain's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($strain->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to update strain from different company');
                }
            }

            $strain->update([
                'name' => $data['name'],
                'specie_id' => $data['specie_id'] ?? null,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('UPDATE', $strain));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $strain->fresh(['specie']);
        });
    }

    /**
     * Soft delete a strain
     *
     * @param Strain $strain
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteStrain(Strain $strain, User $user): bool
    {
        return DB::transaction(function () use ($strain, $user) {
            // Verify user has access to the strain's company
            if (!$this->userHasAdminAccess()) {
                // For restricted users, verify they belong to the same company
                if ($strain->ownercompany !== $user->company_id) {
                    throw new Exception('Unauthorized access to delete strain from different company');
                }
            }

            $strain->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('DELETE', $strain));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return true;
        });
    }

    /**
     * Check if strain name exists
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $query = Strain::where('name', $name)
            ->where('is_deleted', false);
        
        $this->applyCompanyFilter($query);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Get strains by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = Strain::where('ownercompany', $companyId)
            ->with('specie');

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }

    /**
     * Get strains by specie
     *
     * @param int $specieId
     * @return Collection
     */
    public function getBySpecie(int $specieId): Collection
    {
        $query = Strain::where('specie_id', $specieId)
            ->where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->get();
    }
} 