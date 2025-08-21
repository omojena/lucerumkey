<?php

namespace App\Services;

use App\Models\Dosage;
use App\Models\Study;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DosageService
{
    use RoleVerificationTrait;

    public function getAllDosages(int $perPage = 15): LengthAwarePaginator
    {
        $query = Dosage::where('is_deleted', false)->with('DoseRoute','Study');
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        return $query->paginate($perPage);
    }

    public function getDosageById(int $id): Dosage
    {
        $query = Dosage::where('is_deleted', false)->with('DoseRoute','Study')->where('id', $id);
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        $model = $query->first();
        if (!$model) {
            throw new ModelNotFoundException('Dosage not found');
        }
        return $model;
    }

    public function createDosage(array $data): Dosage
    {
        return DB::transaction(function () use ($data) {
            return Dosage::create([
                'name' => $data['name'],
                'study_id' => $data['studyid'],
                'route_id' => $data['routeid'],
                'compound_id' => $data['compoundid'],
                'level' => $data['level'] ?? null,
                'levelunit_id' => $data['levelunit'] ?? null,
                'createdby' => Auth::id(),
                'lastupdatedby' => Auth::id(),
                'ownercompany' => $data['ownercompany'] ?? Auth::user()->company_id,
            ]);
        });
    }

    public function updateDosage(int $id, array $data): Dosage
    {
        return DB::transaction(function () use ($id, $data) {
            $dosage = $this->getDosageById($id);
            $study = Study::findOrFail($data['studyid']);

            if ($study->ownercompany != Auth::user()->company_id) {
                throw new \RuntimeException('This user does not have an associated company.');
            }

            $canEdit = ($study->locked == false) || ($study->locked == true && $study->lockedby == Auth::id());
            if (!$canEdit) {
                throw new \DomainException('This study not locked by this user.');
            }

            $dosage->update([
                'name' => $data['name'],
                'study_id' => $data['studyid'],
                'route_id' => $data['routeid'],
                'compound_id' => $data['compoundid'],
                'level' => $data['level'] ?? $dosage->level,
                'levelunit_id' => $data['levelunit'] ?? $dosage->levelunit_id,
                'ownercompany' => $data['ownercompany'] ?? $dosage->ownercompany,
                'lastupdatedby' => Auth::id(),
            ]);

            // increment version when study changes via controller originally
            $study->version = ($study->version ?? 0) + 1;
            $study->save();

            return $dosage;
        });
    }

    public function deleteDosage(int $id): void
    {
        DB::transaction(function () use ($id) {
            $dosage = $this->getDosageById($id);
            $dosage->delete();
        });
    }
} 