<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Application\Audit\DTO\RegisterInteractionCommand;
use Application\Audit\UseCase\RegisterInteractionUseCase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class AuditRequestMiddleware
{
    // Passwords y tokens nunca se guardan en claro: se reemplazan por "***".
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
        // Primero se genera la respuesta y después se registra: así quedan también los errores (401, 422, 502...).
        $response = $next($request);

        try {
            $this->register($request, $response);
        } catch (Throwable $e) {
            // Si falla la auditoría, la respuesta al cliente sale igual.
            report($e);
        }

        return $response;
    }

    private function register(Request $request, Response $response): void
    {
        // null en el login y en los 401: no hay usuario autenticado.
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

        return is_array($decoded)
            ? $this->redact($decoded)
            : ['_raw' => mb_substr($content, 0, 500)];
    }

    /**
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
