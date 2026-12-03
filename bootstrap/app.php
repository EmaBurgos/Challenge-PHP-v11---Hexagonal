<?php

use Application\Auth\Exception\InvalidCredentialsException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // La API no tiene pantalla de login: un invitado recibe 401 en JSON
        // (por defecto Laravel intentaría redirigir a la ruta "login").
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toda respuesta de /api/* (incluidos los errores) se devuelve en JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Excepciones de la aplicación/dominio -> códigos HTTP
        $exceptions->render(fn (InvalidCredentialsException $e) => response()->json(
            ['message' => $e->getMessage()],
            Response::HTTP_UNAUTHORIZED,
        ));
    })->create();
