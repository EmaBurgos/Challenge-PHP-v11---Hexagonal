<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Application\Audit\DTO\RegisterInteractionCommand;
use Application\Audit\UseCase\RegisterInteractionUseCase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Registra cada interacción con la API: servicio consultado, cuerpo de la
 * petición, código HTTP, cuerpo de la respuesta, IP de origen y usuario.
 *
 * Se aplica a todo el grupo "api" (ver bootstrap/app.php). Corre DESPUÉS de
 * generar la respuesta, por eso también registra los errores (401, 404, 422...).
 */
final class AuditRequestMiddleware
{
    /** Claves cuyo valor nunca se guarda (en la petición ni en la respuesta). */
    private const SENSITIVE_KEYS = ['password', 'password_confirmation', 'token', 'access_token', 'refresh_token'];

    private const REDACTED = '***';

    public function __construct(
        private readonly RegisterInteractionUseCase $registerInteraction,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->register($request, $response);
        } catch (Throwable $e) {
            // La auditoría nunca debe romper la respuesta al cliente;
            // el error queda en el log para poder investigarlo.
            report($e);
        }

        return $response;
    }

    private function register(Request $request, Response $response): void
    {
        $userId = $request->user()?->getAuthIdentifier();

        $this->registerInteraction->execute(new RegisterInteractionCommand(
            userId: $userId !== null ? (int) $userId : null,
            service: $this->service($request),
            method: $request->method(),
            path: '/'.ltrim($request->path(), '/'),
            requestBody: $this->redact($request->all()),
            responseBody: $this->responseBody($response),
            httpStatus: $response->getStatusCode(),
            ip: (string) ($request->ip() ?? 'unknown'),
        ));
    }

    /**
     * Nombre del servicio: el nombre de la ruta (p. ej. "gifs.search").
     */
    private function service(Request $request): string
    {
        $routeName = $request->route()?->getName();

        return is_string($routeName) && $routeName !== ''
            ? $routeName
            : strtolower($request->method()).' '.$request->path();
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function responseBody(Response $response): ?array
    {
        $content = $response->getContent();

        if (! is_string($content) || $content === '') {
            return null;
        }

        $decoded = json_decode($content, true);

        // Si no es un JSON (p. ej. una página de error HTML), se guarda recortado.
        return is_array($decoded)
            ? $this->redact($decoded)
            : ['_raw' => mb_substr($content, 0, 500)];
    }

    /**
     * Reemplaza los valores sensibles por "***", también en arrays anidados.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function redact(array $data): array
    {
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                $data[$key] = self::REDACTED;
            } elseif (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }
}
