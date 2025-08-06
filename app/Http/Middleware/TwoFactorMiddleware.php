<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TwoFactorMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated'
            ], 401);
        }

        // If user has 2FA enabled but not verified
        if ($user->needsTwoFactorSetup()) {
            return response()->json([
                'success' => false,
                'message' => 'Two-factor authentication verification required',
                'requires_2fa' => true,
                'user_id' => $user->id,
                'method' => $user->getTwoFactorMethod(),
            ], 403);
        }

        return $next($request);
    }
}
