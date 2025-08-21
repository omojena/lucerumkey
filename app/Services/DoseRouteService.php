<?php

namespace App\Services;

use App\Models\DoseRoute;
use App\Traits\RoleVerificationTrait;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DoseRouteService
{
    use RoleVerificationTrait;

    public function getAllDoseRoutes(int $perPage = 15): LengthAwarePaginator
    {
        $query = DoseRoute::where('is_deleted', false);
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        return $query->paginate($perPage);
    }

    public function getDoseRouteById(int $id): DoseRoute
    {
        $query = DoseRoute::where('is_deleted', false)->where('id', $id);
        if (!$this->userHasAdminAccess()) {
            $query->where('ownercompany', Auth::user()->company_id);
        }
        $model = $query->first();
        if (!$model) {
            throw new ModelNotFoundException('Dose route not found');
        }
        return $model;
    }

    public function createDoseRoute(array $data): DoseRoute
    {
        return DB::transaction(function () use ($data) {
            return DoseRoute::create([
                'name' => $data['name'],
                'createdby' => Auth::id(),
                'ownercompany' => $data['ownercompany'] ?? Auth::user()->company_id,
                'lastupdatedby' => Auth::id(),
            ]);
        });
    }

    public function updateDoseRoute(int $id, array $data): DoseRoute
    {
        return DB::transaction(function () use ($id, $data) {
            $doseRoute = $this->getDoseRouteById($id);
            $doseRoute->update([
                'name' => $data['name'] ?? $doseRoute->name,
                'ownercompany' => $data['ownercompany'] ?? $doseRoute->ownercompany,
                'lastupdatedby' => Auth::id(),
            ]);
            return $doseRoute;
        });
    }

    public function softDeleteDoseRoute(int $id): void
    {
        DB::transaction(function () use ($id) {
            $doseRoute = $this->getDoseRouteById($id);
            $doseRoute->is_deleted = true;
            $doseRoute->save();
        });
    }

    public function hardDeleteDoseRoute(int $id): void
    {
        DB::transaction(function () use ($id) {
            $doseRoute = $this->getDoseRouteById($id);
            $doseRoute->delete();
        });
    }
} 