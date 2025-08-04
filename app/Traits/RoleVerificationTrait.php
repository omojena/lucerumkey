<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait RoleVerificationTrait
{
    /**
     * Apply company filter based on user role
     *
     * @param Builder $query
     * @return Builder
     * @throws \Exception
     */
    protected function applyCompanyFilter(Builder $query): Builder
    {
        // Verifica que el usuario esté autenticado
        if (!Auth::check()) {
            throw new \Exception('User not authenticated.');
        }

        $user = Auth::user();
        
        // Verifica el rol del usuario
        if ($user->role == 1 || $user->role == 2 || $user->role == 3) {
            // Si el usuario es un usuario normal, se aplica filtro de empresa
            return $query->where('ownercompany', $user->company_id);
        } elseif ($user->role == 4) {
            // Si el usuario es administrador, no se aplica filtro de empresa
            // Los administradores pueden ver todos los datos
            return $query;
        } else {
            // Usuario no autorizado
            throw new \Exception('Unauthorized role: ' . $user->role);
        }
    }

    /**
     * Check if user has access to all companies (admin role)
     *
     * @return bool
     */
    protected function userHasAdminAccess(): bool
    {
        return Auth::user()->role == 4;
    }

    /**
     * Check if user has restricted access (normal user roles)
     *
     * @return bool
     */
    protected function userHasRestrictedAccess(): bool
    {
        return Auth::user()->role == 1 || Auth::user()->role == 2 || Auth::user()->role == 3;
    }

    /**
     * Get user's company ID
     *
     * @return int
     */
    protected function getUserCompanyId(): int
    {
        return Auth::user()->company_id;
    }
} 