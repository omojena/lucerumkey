<?php

namespace App\Services;

use App\Events\GenInfCrudEvent;
use App\Models\Specie;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class SpecieService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted species for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllSpecies(int $perPage = 15): LengthAwarePaginator
    {
        $query = Specie::where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get a specific species by ID
     *
     * @param int $id
     * @return Specie|null
     */
    public function getSpecieById(int $id): ?Specie
    {
        $query = Specie::where('is_deleted', false)
            ->where('id', $id);
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new species
     *
     * @param array $data
     * @param User $user
     * @return Specie
     * @throws Exception
     */
    public function createSpecie(array $data, User $user): Specie
    {
        return DB::transaction(function () use ($data, $user) {
            $specie = Specie::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('CREATE', $specie));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $specie;
        });
    }

    /**
     * Update an existing species
     *
     * @param Specie $specie
     * @param array $data
     * @param User $user
     * @return Specie
     * @throws Exception
     */
    public function updateSpecie(Specie $specie, array $data, User $user): Specie
    {
        return DB::transaction(function () use ($specie, $data, $user) {
            $specie->update([
                'name' => $data['name'],
                'description' => $data['description'],
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('UPDATE', $specie));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $specie->fresh();
        });
    }

    /**
     * Soft delete a species
     *
     * @param Specie $specie
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteSpecie(Specie $specie, User $user): bool
    {
        return DB::transaction(function () use ($specie, $user) {
            $specie->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('DELETE', $specie));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return true;
        });
    }

    /**
     * Check if species name exists
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $query = Specie::where('name', $name)
            ->where('is_deleted', false);
        
        $this->applyCompanyFilter($query);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Get species by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = Specie::where('ownercompany', $companyId);

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }
} 