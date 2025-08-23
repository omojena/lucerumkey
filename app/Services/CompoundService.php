<?php

namespace App\Services;

use App\Events\GenInfCrudEvent;
use App\Models\Compound;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class CompoundService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted compounds for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllCompounds(int $perPage = 15): LengthAwarePaginator
    {
        $query = Compound::where('is_deleted', false)
            ->with(['CompoundClass', 'CompoundSubClass']);
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get a specific compound by ID
     *
     * @param int $id
     * @return Compound|null
     */
    public function getCompoundById(int $id): ?Compound
    {
        $query = Compound::where('is_deleted', false)
            ->where('id', $id)
            ->with(['CompoundClass', 'CompoundSubClass']);
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new compound
     *
     * @param array $data
     * @param User $user
     * @return Compound
     * @throws Exception
     */
    public function createCompound(array $data, User $user): Compound
    {
        return DB::transaction(function () use ($data, $user) {
            $compound = Compound::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'compoundclass_id' => $data['compound_class_id'],
                'compoundsubclass_id' => $data['compound_subclass_id'] ?? null,
                'casregistrynumber' => $data['cas_number'] ?? null,
                'abusepotential' => $data['abusepotential'] ?? false,
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('CREATE', $compound));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $compound->load(['CompoundClass', 'CompoundSubClass']);
        });
    }

    /**
     * Update an existing compound
     *
     * @param Compound $compound
     * @param array $data
     * @param User $user
     * @return Compound
     * @throws Exception
     */
    public function updateCompound(Compound $compound, array $data, User $user): Compound
    {
        return DB::transaction(function () use ($compound, $data, $user) {
            $compound->update([
                'name' => $data['name'],
                'description' => $data['description'],
                'compoundclass_id' => $data['compound_class_id'],
                'compoundsubclass_id' => $data['compound_subclass_id'] ?? null,
                'casregistrynumber' => $data['cas_number'] ?? null,
                'abusepotential' => $data['abusepotential'] ?? false,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('UPDATE', $compound));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $compound->fresh(['CompoundClass', 'CompoundSubClass']);
        });
    }

    /**
     * Soft delete a compound
     *
     * @param Compound $compound
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteCompound(Compound $compound, User $user): bool
    {
        return DB::transaction(function () use ($compound, $user) {
            $compound->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new GenInfCrudEvent('DELETE', $compound));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return true;
        });
    }

    /**
     * Check if compound name exists
     *
     * @param string $name
     * @param int|null $excludeId
     * @return bool
     */
    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $query = Compound::where('name', $name)
            ->where('is_deleted', false);
        
        $this->applyCompanyFilter($query);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Get compounds by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = Compound::where('ownercompany', $companyId)
            ->with(['CompoundClass', 'CompoundSubclass']);

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }

    /**
     * Search compounds by name or description
     *
     * @param string $searchTerm
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function searchCompounds(string $searchTerm, int $perPage = 15): LengthAwarePaginator
    {
        $query = Compound::where('is_deleted', false)
            ->where(function ($query) use ($searchTerm) {
                $query->where('name', 'like', "%{$searchTerm}%")
                      ->orWhere('description', 'like', "%{$searchTerm}%")
                      ->orWhere('casregistrynumber', 'like', "%{$searchTerm}%");
            })
            ->with(['CompoundClass', 'CompoundSubclass']);
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get compounds by experimental condition study
     *
     * @param int $studyId
     * @return Collection
     */
    public function getCompoundsByExperimental(int $studyId): Collection
    {
        $query = Compound::where('is_deleted', false)
            ->whereHas('Dosage', function ($query) use ($studyId) {
                $query->where('study_id', $studyId);
            })
            ->with(['CompoundClass', 'CompoundSubclass']);
        
        $this->applyCompanyFilter($query);
        
        return $query->get();
    }

    /**
     * Get compounds by dosage
     *
     * @param int $dosageId
     * @param int $studyId
     * @return Collection
     */
    public function getCompoundsByDosage(int $dosageId, int $studyId): Collection
    {
        $query = Compound::where('is_deleted', false)
            ->whereHas('Dosage', function ($query) use ($dosageId, $studyId) {
                $query->where('id', $dosageId)
                      ->where('study_id', $studyId);
            })
            ->with(['CompoundClass', 'CompoundSubclass']);
        
        $this->applyCompanyFilter($query);
        
        return $query->get();
    }
}
