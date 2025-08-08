<?php

namespace App\Services;

use App\Events\CreateApplicationDoseConfigEvent;
use App\Events\CreateStudyConfigEvent;
use App\Events\ModelCrudEvent;
use App\Models\Study;
use App\Models\StudyConfig;
use App\Models\DoseConfig;
use App\Notifications\EmailStudyNotification;
use App\Traits\RoleVerificationTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use BroadcastException;

class StudyService
{
    use RoleVerificationTrait;

    public function getAllStudies(int $perPage = 15): LengthAwarePaginator
    {
        $query = Study::where('is_deleted', false)
            ->with(['StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles']);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        return $query->paginate($perPage);
    }

    public function getStudyById(int $id): Study
    {
        $query = Study::where('is_deleted', false)
            ->where('id', $id)
            ->with(['StudyConfig','Users','UsersLocked','StudySubjectFile','ECGFiles']);

        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }

        $study = $query->first();
        if (!$study) {
            throw new ModelNotFoundException('Study not found');
        }
        return $study;
    }

    public function createStudy(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $study = new Study();
            $study->type_id = $data['typeid'] ?? null;
            $study->design_id = $data['designid'];
            $study->datatype_id = $data['datatype'] ?? null;
            $study->analysis_type_id = $data['analysistypeid'] ?? null;
            $study->brian_sig_data_type_id = $data['brainsigdatatype'] ?? null;
            $study->bio_signal_id = $data['biosignalid'] ?? null;
            $study->uid = $data['uid'] ?? null;
            $study->name = $data['name'];
            $study->studyresultstate = $data['studyresultstate'] ?? null;
            $study->state = $data['state'] ?? 'Draft';
            $study->version = $data['version'] ?? 0;
            $study->datacollectionf = $data['datacollectionf'] ?? null;
            $study->valid = $data['valid'] ?? true;
            $study->createdby = Auth::id();
            $study->lastupdatedby = Auth::id();
            $study->ownercompany = $data['ownercompany'] ?? Auth::user()->company_id;
            $study->save();

            // Create related records via events
            event(new CreateStudyConfigEvent([
                'study_id' => $study->id,
                'createdby' => Auth::id(),
                'lastupdatedby' => Auth::id(),
                'ownercompany' => Auth::user()->company_id,
            ]));

            $studyconfig = StudyConfig::query()->latest('id')->first();
            $study->config_id = $studyconfig?->id;
            $study->save();

            event(new CreateApplicationDoseConfigEvent([
                'study_id' => $study->id,
                'study_config_id' => $studyconfig?->id,
                'createdby' => Auth::id(),
                'lastupdatedby' => Auth::id(),
                'ownercompany' => Auth::user()->company_id,
            ]));

            $applicationdose = DoseConfig::query()->latest('id')->first();

            // Broadcast
            try {
                broadcast(new ModelCrudEvent('CREATE', $study))->toOthers();
            } catch (\Exception $e) {
                Log::warning('Broadcast failed on study create: '.$e->getMessage());
            }

            return [
                'study' => $study,
                'study_config_id' => $studyconfig?->id,
                'application_dose_id' => $applicationdose?->id,
            ];
        });
    }

    public function updateStudy(int $id, array $data): Study
    {
        return DB::transaction(function () use ($id, $data) {
            $study = $this->getStudyById($id);

            if ($study->locked && $study->lockedby !== Auth::id()) {
                abort(403, 'You do not have permission to modify this study.');
            }

            $study->type_id = $data['typeid'] ?? $study->type_id;
            $study->design_id = $data['designid'] ?? $study->design_id;
            $study->datatype_id = $data['datatype'] ?? $study->datatype_id;
            $study->analysis_type_id = $data['analysistypeid'] ?? $study->analysis_type_id;
            $study->brian_sig_data_type_id = $data['brainsigdatatype'] ?? $study->brian_sig_data_type_id;
            $study->bio_signal_id = $data['biosignalid'] ?? $study->bio_signal_id;
            $study->config_id = $data['configid'] ?? $study->config_id;
            $study->uid = $data['uid'] ?? $study->uid;
            $study->name = $data['name'] ?? $study->name;
            $study->datacollectionf = $data['datacollectionf'] ?? $study->datacollectionf;
            $study->state = $data['state'] ?? $study->state;
            $study->studyresultstate = $data['studyresultstate'] ?? $study->studyresultstate;
            $study->version = ($study->version ?? 0) + 1;
            $study->valid = $data['valid'] ?? $study->valid;
            $study->ownercompany = $data['ownercompany'] ?? $study->ownercompany;
            $study->lastupdatedby = Auth::id();
            $study->save();

            if (($data['state'] ?? null) === 'Analysis completed') {
                try {
                    $user = Auth::user();
                    if ($user && method_exists($user, 'notify')) {
                        $user->notify(new EmailStudyNotification());
                    }
                } catch (\Exception $e) {
                    Log::warning('Email notification failed on study update: '.$e->getMessage());
                }
            }

            try {
                broadcast(new ModelCrudEvent('UPDATE', $study))->toOthers();
            } catch (\Exception $e) {
                Log::warning('Broadcast failed on study update: '.$e->getMessage());
            }

            return $study;
        });
    }

    public function deleteStudy(int $id): bool
    {
        return DB::transaction(function () use ($id) {
            $study = $this->getStudyById($id);

            try {
                broadcast(new ModelCrudEvent('DELETE', $study))->toOthers();
            } catch (\Exception $e) {
                Log::warning('Broadcast failed on study delete: '.$e->getMessage());
            }

            // Align with existing behavior: hard delete (no SoftDeletes on model)
            $study->delete();
            return true;
        });
    }

    public function unlockAll(): void
    {
        $now = Carbon::now();
        $studies = Study::all();
        foreach ($studies as $s) {
            if ($s->locked) {
                $s->locked = false;
                $s->save();
            }
        }
    }

    public function unlockById(int $id): array
    {
        $study = Study::findOrFail($id);
        $lockedMoment = $study->lockedmoment ? Carbon::parse($study->lockedmoment) : null;
        $now = Carbon::now();
        $minutes = $lockedMoment ? $now->diffInMinutes($lockedMoment) : null;

        if ($minutes !== null && $minutes < 10) {
            return ['status' => 'blocked_time_window'];
        }

        if ($study->locked && $study->lockedby === Auth::id()) {
            $study->locked = false;
            $study->lockedmoment = null;
            $study->save();
            return ['status' => 'unlocked'];
        }

        if (!$study->locked) {
            return ['status' => 'already_unlocked'];
        }

        return ['status' => 'locked_by_other'];
    }

    public function lockById(int $id): Study
    {
        $study = Study::findOrFail($id);
        if ($study->locked === false || $study->lockedby === Auth::id()) {
            $study->locked = true;
            $study->lockedby = Auth::id();
            $study->lockedmoment = Carbon::now();
            $study->save();
        }
        return $study;
    }
} 