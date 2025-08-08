<?php

namespace App\Services;

use App\Models\Analysis;
use App\Traits\RoleVerificationTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AnalysisService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted analyses with pagination and role-based filtering.
     */
    public function getAllAnalyses(int $perPage = 15): LengthAwarePaginator
    {
        $query = Analysis::where('is_deleted', false);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        return $query->paginate($perPage);
    }

    /**
     * Get a specific analysis by ID with role-based filtering.
     *
     * @throws ModelNotFoundException
     */
    public function getAnalysisById(int $id): Analysis
    {
        $query = Analysis::where('is_deleted', false)
            ->where('id', $id);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        $analysis = $query->first();

        if (!$analysis) {
            throw new ModelNotFoundException('Analysis not found');
        }

        return $analysis;
    }

    /**
     * Create a new analysis.
     */
    public function createAnalysis(array $data): Analysis
    {
        return DB::transaction(function () use ($data) {
            $analysis = Analysis::create([
                'request_id'    => $data['requestid'],
                'notes'         => $data['notes'] ?? null,
                'state'         => $data['state'] ?? 'Draft',
                'createdby'     => Auth::id(),
                'ownercompany'  => $data['ownercompany'] ?? Auth::user()->company_id,
                'lastupdatedby' => Auth::id(),
            ]);

            return $analysis;
        });
    }

    /**
     * Update an existing analysis.
     */
    public function updateAnalysis(int $id, array $data): Analysis
    {
        return DB::transaction(function () use ($id, $data) {
            $analysis = $this->getAnalysisById($id);

            $analysis->update([
                'request_id'    => $data['requestid'],
                'notes'         => $data['notes'] ?? $analysis->notes,
                'state'         => $data['state'] ?? $analysis->state,
                'ownercompany'  => $data['ownercompany'] ?? $analysis->ownercompany,
                'lastupdatedby' => Auth::id(),
            ]);

            return $analysis;
        });
    }

    /**
     * Soft delete an analysis.
     */
    public function deleteAnalysis(int $id): void
    {
        DB::transaction(function () use ($id) {
            $analysis = $this->getAnalysisById($id);

            $analysis->update([
                'is_deleted'    => true,
                'deleted_at'    => Carbon::now(),
                'lastupdatedby' => Auth::id(),
            ]);
        });
    }

    /**
     * Get analyses by study ID with pagination and role-based filtering.
     */
    public function getByStudyId(int $studyId, int $perPage = 15): LengthAwarePaginator
    {
        $query = Analysis::where('is_deleted', false)
            ->whereIn('request_id', function ($subQuery) use ($studyId) {
                $subQuery->select('id')
                    ->from('analysis_requests')
                    ->where('is_deleted', false)
                    ->where('study_id', $studyId);

                if (!$this->userHasAdminAccess()) {
                    $subQuery->where('ownercompany', Auth::user()->company_id);
                }
            });

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        return $query->paginate($perPage);
    }

    /**
     * Get analyses by analysis request ID with pagination and role-based filtering.
     */
    public function getByAnalysisRequest(int $requestId, int $perPage = 15): LengthAwarePaginator
    {
        $query = Analysis::where('is_deleted', false)
            ->where('request_id', $requestId);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        return $query->paginate($perPage);
    }
} 