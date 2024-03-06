<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpFoundation\File\Exception\FileNotFoundException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    public function render($request, Throwable $exception){
         
        //Exceptions para rutas que no existen 
        if ($exception instanceof NotFoundHttpException) {
            return response()->json(['error' => 'This rute not found'], Response::HTTP_NOT_FOUND);
        }

        if ($exception instanceof ModelNotFoundException) {
            return response()->json(['error' => 'This model not found'], Response::HTTP_NOT_FOUND);
        }

        // Manejo del error de token JWT expirado
        if ($exception instanceof TokenExpiredException) {
            return response()->json(['error' => 'Token JWT expirado'], Response::HTTP_UNAUTHORIZED);
        }

        if($exception instanceof UnauthorizedException){
            return response()->json([
                "res" => "false",
                "error" => "This user not have access to this route."
            ], 404);
        }
        
        if($exception instanceof FileNotFoundException){
            return response()->json([
                "res" => "false",
                "error" => "File not found"
            ], 404);
        }

        // Manejo del error de token no válido
        if ($exception instanceof UnauthorizedHttpException) {
            return response()->json(['error' => 'Token no válido'], 401);
        }
        
        return parent::render($request,$exception);
    }
        
}
