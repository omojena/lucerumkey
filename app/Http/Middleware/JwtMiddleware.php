<?php

namespace App\Http\Middleware;

use App\Models\UserToken;
use Closure;
use JWTAuth;
use Exception;
use Tymon\JWTAuth\Http\Middleware\BaseMiddleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tymon\JWTAuth\Facades\JWTAuth as FacadesJWTAuth;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class JwtMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Obtén el token de la solicitud
        $token = $request->bearerToken();

        // Verifica si el token es válido
        $userToken = UserToken::where('token', $token)->first();
        if (!$token || !UserToken::where('token', $token)->exists() || !$userToken->is_active) {
            return response()->json(['error' => 'Token no válido o ha expirado'], 401);
        }

        // Verifica el token JWT
        try {
            $user = JWTAuth::setToken($token)->authenticate();
        } catch (\Exception $e) {
            return response()->json(['error' => 'Token no válido'], 401);
        }

        // Si el usuario es autenticado, puedes agregarlo al request
        $request->auth = $user;

        return $next($request);
    }

        
}

