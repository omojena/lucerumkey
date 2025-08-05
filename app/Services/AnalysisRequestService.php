<?php

namespace App\Services;

use App\Events\CreateAnalysisEvent;
use App\Models\AnalysisRequest;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class AnalysisRequestService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted analysis requests for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllAnalysisRequests(int $perPage = 15): LengthAwarePaginator
    {
        $query = AnalysisRequest::where('is_deleted', false)
            ->with('Study');
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get a specific analysis request by ID
     *
     * @param int $id
     * @return AnalysisRequest|null
     */
    public function getAnalysisRequestById(int $id): ?AnalysisRequest
    {
        $query = AnalysisRequest::where('is_deleted', false)
            ->where('id', $id)
            ->with('Study');
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new analysis request
     *
     * @param array $data
     * @param User $user
     * @return AnalysisRequest
     * @throws Exception
     */
    public function createAnalysisRequest(array $data, User $user): AnalysisRequest
    {
        return DB::transaction(function () use ($data, $user) {
            $analysisRequest = AnalysisRequest::create([
                'study_id' => $data['study_id'],
                'studyversion' => $data['studyversion'] ?? 1,
                'configuration' => $data['configuration'] ?? null,
                'invalid' => $data['invalid'] ?? false,
                'notes' => $data['notes'] ?? null,
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new CreateAnalysisEvent($analysisRequest));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $analysisRequest->load('Study');
        });
    }

    /**
     * Update an existing analysis request
     *
     * @param AnalysisRequest $analysisRequest
     * @param array $data
     * @param User $user
     * @return AnalysisRequest
     * @throws Exception
     */
    public function updateAnalysisRequest(AnalysisRequest $analysisRequest, array $data, User $user): AnalysisRequest
    {
        return DB::transaction(function () use ($analysisRequest, $data, $user) {
            $analysisRequest->update([
                'study_id' => $data['study_id'] ?? $analysisRequest->study_id,
                'studyversion' => $data['studyversion'] ?? $analysisRequest->studyversion,
                'configuration' => $data['configuration'] ?? $analysisRequest->configuration,
                'invalid' => $data['invalid'] ?? $analysisRequest->invalid,
                'notes' => $data['notes'] ?? $analysisRequest->notes,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new CreateAnalysisEvent($analysisRequest));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return $analysisRequest->fresh(['Study']);
        });
    }

    /**
     * Soft delete an analysis request
     *
     * @param AnalysisRequest $analysisRequest
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteAnalysisRequest(AnalysisRequest $analysisRequest, User $user): bool
    {
        return DB::transaction(function () use ($analysisRequest, $user) {
            $analysisRequest->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            // Broadcast WebSocket event (don't fail the transaction if broadcast fails)
            try {
                broadcast(new CreateAnalysisEvent($analysisRequest));
            } catch (Exception $e) {
                Log::error('WebSocket broadcasting error: ' . $e->getMessage());
                // Don't re-throw the exception to avoid transaction rollback
            }

            return true;
        });
    }

    /**
     * Get analysis requests by study ID
     *
     * @param int $studyId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getByStudyId(int $studyId, int $perPage = 15): LengthAwarePaginator
    {
        $query = AnalysisRequest::where('is_deleted', false)
            ->where('study_id', $studyId)
            ->with('Study');
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get all study IDs that have analysis requests
     *
     * @return Collection
     */
    public function getAllStudyIds(): Collection
    {
        $query = AnalysisRequest::where('is_deleted', false)
            ->select('study_id')
            ->distinct();
        
        $this->applyCompanyFilter($query);
        
        return $query->get();
    }

    /**
     * Check if analysis request exists
     *
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool
    {
        $query = AnalysisRequest::where('id', $id)
            ->where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->exists();
    }

    /**
     * Get analysis requests by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = AnalysisRequest::where('ownercompany', $companyId)
            ->with('Study');

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }
} 