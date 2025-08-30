<?php

namespace App\Exceptions;

use ErrorException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpFoundation\File\Exception\FileNotFoundException;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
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
            return response()->json([
                "success" => false,
                'error' => 'This rute not found'
            ], Response::HTTP_NOT_FOUND);
        }

        if ($exception instanceof ModelNotFoundException) {
            return response()->json([
                "success" => false,
                'error' => 'This model not found'
            ], Response::HTTP_NOT_FOUND);
        }

        // Manejo del error de token JWT expirado
        if ($exception instanceof TokenExpiredException) {
            return response()->json([
                "success" => false,
                'error' => 'Token JWT expirado'
            ], Response::HTTP_UNAUTHORIZED);
        }

        if($exception instanceof UnauthorizedException){
            return response()->json([
                "success" => false,
                "error" => "This user not have access to this route."
            ], Response::HTTP_FORBIDDEN);
        }
        
        if($exception instanceof FileNotFoundException){
            return response()->json([
                "success" => false,
                "error" => "File not found"
            ], Response::HTTP_NOT_FOUND);
        }

        if($exception instanceof MethodNotAllowedHttpException){
            return response()->json([
                "success" => false,
                "error" => $exception->getMessage()
            ], Response::HTTP_METHOD_NOT_ALLOWED);
        }

        // Manejo del error de token no válido
        if ($exception instanceof UnauthorizedHttpException) {
            return response()->json([
                "success" => false,
                'error' => 'Token no válido'
            ], Response::HTTP_UNAUTHORIZED);
        }

        //
        if ($exception instanceof HttpException && $exception->getStatusCode() === 503){
            return response()->json([
                "success" => false,
                'error' => 'Service Temporarily Unavailable'
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }


        
        return parent::render($request,$exception);
    }
        
}
