<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\Study;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SubjectService
{
    use RoleVerificationTrait;

    public function getAllSubjects(int $perPage = 15): LengthAwarePaginator
    {
        $query = Subject::where('is_deleted', false)
            ->with(['Study','Specie','Strain']);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        return $query->paginate($perPage);
    }

    public function getSubjectById(int $id): Subject
    {
        $query = Subject::where('is_deleted', false)
            ->where('id', $id)
            ->with(['Study','Specie','Strain']);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        $subject = $query->first();
        if (!$subject) {
            throw new ModelNotFoundException('Subject not found');
        }
        return $subject;
    }

    public function createSubject(array $data): Subject
    {
        return DB::transaction(function () use ($data) {
            $subject = new Subject();
            $subject->study_id = $data['studyid'];
            $subject->uid = $data['uid'];
            $subject->species_id = $data['speciesid'];
            $subject->strain_id = $data['strainid'];
            $subject->geneticmodtype = $data['geneticmodtype'];
            $subject->group_id = $data['groupid'];
            $subject->sex = $data['sex'];
            $subject->age = $data['age'];
            $subject->ageunit = $data['ageunit'] ?? null;
            $subject->dob = $data['dob'] ?? null;
            $subject->acclimationlength = $data['acclimationlength'] ?? null;
            $subject->acclimationlengthUnit = $data['acclimationlengthUnit'] ?? null;
            $subject->clinicalstatus = $data['clinicalstatus'] ?? null;
            $subject->active = $data['active'] ?? true;
            $subject->createdby = Auth::id();
            $subject->lastupdatedby = Auth::id();
            $subject->ownercompany = $data['ownercompany'] ?? Auth::user()->company_id;
            $subject->save();

            return $subject;
        });
    }

    public function updateSubject(int $id, array $data): Subject
    {
        return DB::transaction(function () use ($id, $data) {
            $subject = Subject::findOrFail($id);
            $study = Study::findOrFail($data['studyid']);

            if ($study->locked && $study->lockedby !== Auth::id()) {
                abort(403, 'This study not locked by this user.');
            }

            if (!$this->userHasAdminAccess() && $study->ownercompany != Auth::user()->company_id) {
                abort(400, 'This user does not have an associated company.');
            }

            $subject->study_id = $data['studyid'];
            $subject->uid = $data['uid'] ?? $subject->uid;
            $subject->species_id = $data['speciesid'];
            $subject->strain_id = $data['strainid'];
            $subject->geneticmodtype = $data['geneticmodtype'];
            $subject->group_id = $data['groupid'];
            $subject->sex = $data['sex'];
            $subject->age = $data['age'];
            $subject->ageunit = $data['ageunit'] ?? $subject->ageunit;
            $subject->dob = $data['dob'] ?? $subject->dob;
            $subject->acclimationlength = $data['acclimationlength'] ?? $subject->acclimationlength;
            $subject->acclimationlengthUnit = $data['acclimationlengthUnit'] ?? $subject->acclimationlengthUnit;
            $subject->clinicalstatus = $data['clinicalstatus'] ?? $subject->clinicalstatus;
            $subject->active = $data['active'] ?? $subject->active;
            $subject->lastupdatedby = Auth::id();
            $subject->ownercompany = $data['ownercompany'] ?? $subject->ownercompany;
            $subject->save();

            // increment study version to reflect change
            $study->version = ($study->version ?? 0) + 1;
            $study->save();

            return $subject;
        });
    }

    public function deleteSubject(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $subject = Subject::where('is_deleted', false)->findOrFail($id);

            if (!$this->userHasAdminAccess() && $subject->ownercompany != Auth::user()->company_id) {
                abort(403, 'Access denied: Owner company does not match.');
            }

            $subject->is_deleted = true;
            $subject->save();
            return true;
        });
    }
} 