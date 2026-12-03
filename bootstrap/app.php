<?php

use App\Http\Middleware\AuditRequestMiddleware;
use Application\Auth\Exception\InvalidCredentialsException;
use Application\Gif\Exception\FavoriteOwnershipException;
use Domain\Gif\Exception\FavoriteAlreadyExistsException;
use Domain\Gif\Exception\GifNotFoundException;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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

        // Auditoría: cada request a /api/* queda registrado en interaction_logs.
        $middleware->api(append: [
            AuditRequestMiddleware::class,
        ]);

        // Laravel ordena los middlewares por prioridad y ejecuta "auth:api" primero.
        // Si la auditoría quedara detrás, un request sin token (401) se cortaría
        // antes de registrarse. Con esto la auditoría envuelve a la autenticación.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: AuditRequestMiddleware::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Toda respuesta de /api/* (incluidos los errores) se devuelve en JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        // Errores esperables causados por el cliente: no se registran en el log.
        $exceptions->dontReport([
            InvalidCredentialsException::class,
            GifNotFoundException::class,
            FavoriteOwnershipException::class,
            FavoriteAlreadyExistsException::class,
        ]);

        // Excepciones de la aplicación/dominio -> códigos HTTP
        $exceptions->render(fn (InvalidCredentialsException $e) => response()->json(
            ['message' => $e->getMessage()],
            Response::HTTP_UNAUTHORIZED,
        ));

        $exceptions->render(fn (GifNotFoundException $e) => response()->json(
            ['message' => $e->getMessage()],
            Response::HTTP_NOT_FOUND,
        ));

        $exceptions->render(fn (FavoriteOwnershipException $e) => response()->json(
            ['message' => $e->getMessage()],
            Response::HTTP_FORBIDDEN,
        ));

        $exceptions->render(fn (FavoriteAlreadyExistsException $e) => response()->json(
            ['message' => $e->getMessage()],
            Response::HTTP_CONFLICT,
        ));

        // GIPHY caído o con error: 502 Bad Gateway. El detalle técnico queda
        // en el log (la excepción se sigue reportando); al cliente, un mensaje genérico.
        $exceptions->render(fn (GifProviderUnavailableException $e) => response()->json(
            ['message' => 'The GIF provider is currently unavailable. Please try again later.'],
            Response::HTTP_BAD_GATEWAY,
        ));
    })->create();
