<?php

namespace App\Services;

use App\Models\TimePoint;
use App\Models\Study;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TimePointService
{
    use RoleVerificationTrait;

    public function getAllTimePoints(int $perPage = 15): LengthAwarePaginator
    {
        $query = TimePoint::where('is_deleted', false);
        
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        
        return $query->paginate($perPage);
    }

    public function getTimePointById(int $id): TimePoint
    {
        $query = TimePoint::where('is_deleted', false)->where('id', $id);
        
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        
        $model = $query->first();
        if (!$model) {
            throw new ModelNotFoundException('TimePoint not found');
        }
        
        return $model;
    }

    public function createTimePoint(array $data): TimePoint
    {
        return DB::transaction(function () use ($data) {
            // Get the last index for the study
            $lastIndex = TimePoint::where('is_deleted', false)
                                ->where('study_id', $data['studyid'])
                                ->latest('index')
                                ->pluck('index')
                                ->first();
            
            $nextIndex = ($lastIndex ?? 0) + 1;
            
            return TimePoint::create([
                'name' => $data['name'],
                'study_id' => $data['studyid'],
                'index' => $data['index'] ?? $nextIndex,
                'ownercompany' => $data['ownercompany'] ?? Auth::user()->company_id,
                'createdby' => Auth::id(),
                'lastupdatedby' => Auth::id(),
            ]);
        });
    }

    public function updateTimePoint(int $id, array $data): TimePoint
    {
        return DB::transaction(function () use ($id, $data) {
            $timePoint = $this->getTimePointById($id);
            
            // Check if study is locked
            $study = Study::findOrFail($data['studyid']);
            if ($study->ownercompany != Auth::user()->company_id) {
                throw new \RuntimeException('This user does not have an associated company.');
            }
            
            $canEdit = ($study->locked == false) || ($study->locked == true && $study->lockedby == Auth::id());
            if (!$canEdit) {
                throw new \DomainException('This study is not locked by this user.');
            }
            
            $timePoint->update([
                'name' => $data['name'],
                'study_id' => $data['studyid'],
                'index' => $data['index'] ?? $timePoint->index,
                'ownercompany' => $data['ownercompany'] ?? $timePoint->ownercompany,
                'lastupdatedby' => Auth::id(),
            ]);
            
            // Increment study version
            $study->version = ($study->version ?? 0) + 1;
            $study->save();
            
            return $timePoint;
        });
    }

    public function deleteTimePoint(int $id): void
    {
        DB::transaction(function () use ($id) {
            $timePoint = $this->getTimePointById($id);
            $timePoint->is_deleted = true;
            $timePoint->save();
        });
    }

    public function getTimePointsByStudyId(int $studyId, int $perPage = 15): LengthAwarePaginator
    {
        $query = TimePoint::where('is_deleted', false)
                        ->where('study_id', $studyId)
                        ->with('Company', 'Users');
        
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        
        return $query->paginate($perPage);
    }

    public function getAllStudyIdsWithTimePoints(int $perPage = 15): LengthAwarePaginator
    {
        $query = TimePoint::where('is_deleted', false)
                        ->whereNotNull('study_id')
                        ->with('Company', 'Users');
        
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        
        return $query->paginate($perPage);
    }

    public function getTimePointsByStudyIdWithManualCheck(int $studyId, int $perPage = 15): LengthAwarePaginator
    {
        $study = Study::where('is_deleted', false)->find($studyId);
        
        if (!$study) {
            throw new \Exception('Study not found');
        }
        
        // Note: manualsubjects field doesn't exist in the current database schema
        // This method is kept for future compatibility
        
        $query = TimePoint::where('is_deleted', false)
                        ->where('study_id', $studyId)
                        ->with('Company', 'Users');
        
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        
        return $query->paginate($perPage);
    }

    public function deleteTimePointsByCompoundAndStudy(int $compoundId, int $studyId, int $perPage = 15): array
    {
        return DB::transaction(function () use ($compoundId, $studyId, $perPage) {
            // Get time points associated with experimental conditions for the given compound and study
            $timePointIds = \App\Models\ExperimentalCondition::where('is_deleted', false)
                            ->where('study_id', $studyId)
                            ->where('compound_id', $compoundId)
                            ->pluck('timepoint_id');
            
            if ($timePointIds->isEmpty()) {
                throw new \Exception('No time points found for the given study and compound.');
            }
            
            $timePoints = TimePoint::whereIn('id', $timePointIds)
                                ->where('is_deleted', false)
                                ->paginate($perPage);
            
            $deletedCount = 0;
            $timePoints->each(function ($timePoint) use (&$deletedCount) {
                $timePoint->is_deleted = true;
                $timePoint->save();
                $deletedCount++;
            });
            
            return [
                'deleted_count' => $deletedCount,
                'study_id' => $studyId,
                'compound_id' => $compoundId
            ];
        });
    }

    public function getTimePointsByExperimentalCondition(int $experimentalConditionId, int $perPage = 15): LengthAwarePaginator
    {
        $query = TimePoint::where('is_deleted', false)
                        ->whereHas('Experimental', function ($q) use ($experimentalConditionId) {
                            $q->where('id', $experimentalConditionId);
                        })
                        ->with('Company', 'Users');
        
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        
        return $query->paginate($perPage);
    }

    public function getTimePointsByStudyAndCompound(int $studyId, int $compoundId, int $perPage = 15): LengthAwarePaginator
    {
        $query = TimePoint::where('is_deleted', false)
                        ->where('study_id', $studyId)
                        ->whereHas('Experimental', function ($q) use ($compoundId) {
                            $q->where('compound_id', $compoundId);
                        })
                        ->with('Company', 'Users');
        
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        
        return $query->paginate($perPage);
    }
} 