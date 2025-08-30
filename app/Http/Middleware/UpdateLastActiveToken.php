<?php

namespace App\Http\Middleware;

use App\Models\UserToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UpdateLastActiveToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        // Actualiza la última actividad del token en la base de datos
        $userToken = UserToken::where('token', $token)->first();
        
        if ($userToken) {
            $userToken->last_active = now();
            $userToken->save();
        }

        return $next($request);
    }
}
