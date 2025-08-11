<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class UserRoleScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $user = Auth::user();

        if (!$user) {
            // Si no hay usuario autenticado, no mostrar nada
            $builder->whereRaw('1 = 0');
            return;
        }

        if (in_array($user->role, [1, 2, 3])) {
            $builder->where('is_deleted', false)
                    ->where('ownercompany', $user->company_id);
        } elseif ($user->role == 4) {
            $builder->where('is_deleted', false);
        } else {
            $builder->whereRaw('1 = 0');
        }
    }
}
