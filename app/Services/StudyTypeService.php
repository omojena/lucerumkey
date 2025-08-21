<?php

namespace App\Services;

use App\Models\StudyType;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudyTypeService
{
    use RoleVerificationTrait;

    public function getAllStudyTypes(int $perPage = 15): LengthAwarePaginator
    {
        $query = StudyType::where('is_deleted', false);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        return $query->paginate($perPage);
    }

    public function getStudyTypeById(int $id): StudyType
    {
        $query = StudyType::where('is_deleted', false)->where('id', $id);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        $model = $query->first();
        if (!$model) {
            throw new ModelNotFoundException('Study type not found');
        }
        return $model;
    }

    public function createStudyType(array $data): StudyType
    {
        return DB::transaction(function () use ($data) {
            return StudyType::create([
                'name' => $data['name'],
                'target_activity' => $data['target_activity'] ?? json_encode([]),
                'createdby' => Auth::id(),
                'lastupdatedby' => Auth::id(),
                'ownercompany' => Auth::user()->company_id,
            ]);
        });
    }

    public function updateStudyType(int $id, array $data): StudyType
    {
        return DB::transaction(function () use ($id, $data) {
            $studyType = $this->getStudyTypeById($id);

            $studyType->update([
                'name' => $data['name'] ?? $studyType->name,
                'target_activity' => $data['target_activity'] ?? $studyType->target_activity,
                'lastupdatedby' => Auth::id(),
            ]);

            return $studyType;
        });
    }

    public function deleteStudyType(int $id): void
    {
        DB::transaction(function () use ($id) {
            $studyType = $this->getStudyTypeById($id);
            $studyType->is_deleted = true;
            $studyType->deleted_at = now();
            $studyType->save();
        });
    }
} 