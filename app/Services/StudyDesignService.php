<?php

namespace App\Services;

use App\Models\StudyDesign;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StudyDesignService
{
    use RoleVerificationTrait;

    public function getAllStudyDesigns(int $perPage = 15): LengthAwarePaginator
    {
        $query = StudyDesign::where('is_deleted', false);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        return $query->paginate($perPage);
    }

    public function getStudyDesignById(int $id): StudyDesign
    {
        $query = StudyDesign::where('is_deleted', false)->where('id', $id);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        $model = $query->first();
        if (!$model) {
            throw new ModelNotFoundException('Study design not found');
        }
        return $model;
    }

    public function createStudyDesign(array $data): StudyDesign
    {
        return DB::transaction(function () use ($data) {
            return StudyDesign::create([
                'name' => $data['name'],
                'createdby' => Auth::id(),
                'lastupdatedby' => Auth::id(),
                'ownercompany' => $data['ownercompany'] ?? Auth::user()->company_id,
            ]);
        });
    }

    public function updateStudyDesign(int $id, array $data): StudyDesign
    {
        return DB::transaction(function () use ($id, $data) {
            $design = $this->getStudyDesignById($id);
            $design->update([
                'name' => $data['name'] ?? $design->name,
                'lastupdatedby' => Auth::id(),
            ]);
            return $design;
        });
    }

    public function deleteStudyDesign(int $id): void
    {
        DB::transaction(function () use ($id) {
            $design = $this->getStudyDesignById($id);
            $design->is_deleted = true;
            $design->deleted_at = now();
            $design->save();
        });
    }
} 