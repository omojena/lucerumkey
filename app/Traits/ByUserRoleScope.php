<?php 

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use App\Scopes\UserRoleScope;
use Illuminate\Support\Facades\Auth;

trait ByUserRoleScope
{
    protected static function bootByUserRoleScope()
    {
        static::addGlobalScope(new UserRoleScope);
    }

    /*public function scopeByUserRole($query)
    {
        $user = Auth::user();

        if (in_array($user->role, [1, 2, 3])) {
            return $query->where('is_deleted', false)
                        ->where('ownercompany', $user->company_id);
        } elseif ($user->role == 4) {
            return $query->where('is_deleted', false);
        }

        return $query->whereRaw('1 = 0');
    }*/
}