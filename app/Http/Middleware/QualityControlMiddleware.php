<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class QualityControlMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
         // Verifica si la ruta específica debe ser restringida
        if (Auth::user()->role == 5 && ($request->is('api/v1/company') || $request->is('api/v1/user'))) {
            return response()->json([
                "msg" => "Not have permission to access this specific route"
            ], 403);
        }

        if (Auth::user()->role == 5 && ($request->isMethod('post') || $request->isMethod('put'))) {
            return response()->json([
                "msg" => "Not have permission to access this route"
            ],403);
        }
        return $next($request);
    }
}
