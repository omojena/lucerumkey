<?php

namespace App\Listeners;

use App\Events\UserLoggedInEvent;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;


class AuditUserLogin
{
    public function handle(UserLoggedInEvent $event)
    {
        
        $event->user->audit()->create([
            'event' => 'login',
            'old_values' => null,
            'new_values' => ['last_login' => now(), $event->user ],
            'auditable_type' => "login",
            'auditable_id'  =>  auth()->check() ? auth()->id() : null,
            'company_id'    => auth()->check() ? auth()->user()->company_id : $event->user->company_id ,
            'companyname' => $event->user->Company->companyname ?? 'N/A', // asegúrate de tener esa relación
            'username' => $event->user->username ?? 'N/A',     
        ]);
    }
}
