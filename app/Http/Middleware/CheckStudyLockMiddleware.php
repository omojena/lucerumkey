<?php

namespace App\Http\Middleware;

use App\Models\Study;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckStudyLockMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if($request->isMethod('post') || $request->isMethod('put')){
        // Obtener el ID del estudio desde la ruta
        $studyId = $request->input('studyid'); // Asegúrate de que el ID se pasa correctamente
        $study = Study::find($studyId);

        if ($study->locked && $study->lockedby !== Auth::user()->id) {
            return response()->json([
                "msg" => "This study used is locked by not user"
            ],403);
        }
    }
        return $next($request);
    }
}
