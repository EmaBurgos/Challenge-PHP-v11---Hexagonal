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
        // La API no tiene pantalla de login: un invitado recibe 401, no una redirección.
        $middleware->redirectGuestsTo(fn () => null);

        // Auditoría: cada request a /api/* queda registrado en interaction_logs.
        $middleware->api(append: [
            AuditRequestMiddleware::class,
        ]);

        // La auditoría tiene que correr antes que auth:api; si no, los 401 sin token no se registran.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: AuditRequestMiddleware::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->dontReport([
            InvalidCredentialsException::class,
            GifNotFoundException::class,
            FavoriteOwnershipException::class,
            FavoriteAlreadyExistsException::class,
        ]);

        // Excepciones de dominio → código HTTP.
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

        // GIPHY caído o con timeout: 502 con un mensaje genérico, sin exponer el detalle.
        $exceptions->render(fn (GifProviderUnavailableException $e) => response()->json(
            ['message' => 'The GIF provider is currently unavailable. Please try again later.'],
            Response::HTTP_BAD_GATEWAY,
        ));
    })->create();
