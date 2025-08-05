<?php

namespace App\Services;

use App\Models\Reports;
use App\Models\User;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

class ReportsService
{
    use RoleVerificationTrait;

    /**
     * Get all non-deleted reports for the current user's company
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getAllReports(int $perPage = 15): LengthAwarePaginator
    {
        $query = Reports::where('is_deleted', false)
            ->with('Study');
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Get a specific report by ID
     *
     * @param int $id
     * @return Reports|null
     */
    public function getReportById(int $id): ?Reports
    {
        $query = Reports::where('is_deleted', false)
            ->where('id', $id)
            ->with('Study');
        
        $this->applyCompanyFilter($query);
        
        return $query->first();
    }

    /**
     * Create a new report
     *
     * @param array $data
     * @param User $user
     * @return Reports
     * @throws Exception
     */
    public function createReport(array $data, User $user): Reports
    {
        return DB::transaction(function () use ($data, $user) {
            $report = Reports::create([
                'study_id' => $data['study_id'],
                'file' => $data['file'] ?? 'default.pdf',
                'filepath' => $data['filepath'] ?? '/storage/reports/default.pdf',
                'filesize' => $data['filesize'] ?? 0.0,
                'createdby' => $user->id,
                'lastupdatedby' => $user->id,
                'ownercompany' => $user->company_id
            ]);

            return $report->load('Study');
        });
    }

    /**
     * Update an existing report
     *
     * @param Reports $report
     * @param array $data
     * @param User $user
     * @return Reports
     * @throws Exception
     */
    public function updateReport(Reports $report, array $data, User $user): Reports
    {
        return DB::transaction(function () use ($report, $data, $user) {
            $report->update([
                'study_id' => $data['study_id'] ?? $report->study_id,
                'file' => $data['file'] ?? $report->file,
                'filepath' => $data['filepath'] ?? $report->filepath,
                'filesize' => $data['filesize'] ?? $report->filesize,
                'lastupdatedby' => $user->id
            ]);

            return $report->fresh(['Study']);
        });
    }

    /**
     * Soft delete a report
     *
     * @param Reports $report
     * @param User $user
     * @return bool
     * @throws Exception
     */
    public function deleteReport(Reports $report, User $user): bool
    {
        return DB::transaction(function () use ($report, $user) {
            $report->update([
                'is_deleted' => true,
                'lastupdatedby' => $user->id
            ]);

            return true;
        });
    }

    /**
     * Hard delete a report
     *
     * @param Reports $report
     * @return bool
     * @throws Exception
     */
    public function hardDeleteReport(Reports $report): bool
    {
        return DB::transaction(function () use ($report) {
            // Delete file if exists
            if ($report->file_path && Storage::exists($report->file_path)) {
                Storage::delete($report->file_path);
            }
            
            $report->delete();
            return true;
        });
    }

    /**
     * Get reports by study ID
     *
     * @param int $studyId
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getByStudyId(int $studyId, int $perPage = 15): LengthAwarePaginator
    {
        $query = Reports::where('is_deleted', false)
            ->where('study_id', $studyId)
            ->with('Study');
        
        $this->applyCompanyFilter($query);
        
        return $query->paginate($perPage);
    }

    /**
     * Filter reports by various criteria
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function filterReports(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = Reports::where('is_deleted', false)
            ->with('Study');
        
        $this->applyCompanyFilter($query);
        
        if (isset($filters['study_id'])) {
            $query->where('study_id', $filters['study_id']);
        }
        
        if (isset($filters['file'])) {
            $query->where('file', 'like', '%' . $filters['file'] . '%');
        }
        
        if (isset($filters['filepath'])) {
            $query->where('filepath', 'like', '%' . $filters['filepath'] . '%');
        }
        
        if (isset($filters['createdby'])) {
            $query->where('createdby', $filters['createdby']);
        }
        
        if (isset($filters['lastupdatedby'])) {
            $query->where('lastupdatedby', $filters['lastupdatedby']);
        }
        
        if (isset($filters['ownercompany'])) {
            $query->where('ownercompany', $filters['ownercompany']);
        }
        
        return $query->paginate($perPage);
    }

    /**
     * Check if report exists
     *
     * @param int $id
     * @return bool
     */
    public function exists(int $id): bool
    {
        $query = Reports::where('id', $id)
            ->where('is_deleted', false);
        
        $this->applyCompanyFilter($query);
        
        return $query->exists();
    }

    /**
     * Get reports by company
     *
     * @param int $companyId
     * @param bool $includeDeleted
     * @return Collection
     */
    public function getByCompany(int $companyId, bool $includeDeleted = false): Collection
    {
        $query = Reports::where('ownercompany', $companyId)
            ->with('Study');

        if (!$includeDeleted) {
            $query->where('is_deleted', false);
        }

        return $query->get();
    }

    /**
     * Upload file for a report
     *
     * @param Reports $report
     * @param $file
     * @param User $user
     * @return Reports
     * @throws Exception
     */
    public function uploadFile(Reports $report, $file, User $user): Reports
    {
        return DB::transaction(function () use ($report, $file, $user) {
            // Delete old file if exists
            if ($report->filepath && Storage::exists($report->filepath)) {
                Storage::delete($report->filepath);
            }
            
            // Store new file
            $path = $file->store('reports', 'public');
            
            $report->update([
                'file' => $file->getClientOriginalName(),
                'filepath' => $path,
                'filesize' => $file->getSize() / 1024, // Convert to KB
                'lastupdatedby' => $user->id
            ]);
            
            return $report->fresh(['Study']);
        });
    }
} 