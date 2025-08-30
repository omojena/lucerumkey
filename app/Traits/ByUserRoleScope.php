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
}