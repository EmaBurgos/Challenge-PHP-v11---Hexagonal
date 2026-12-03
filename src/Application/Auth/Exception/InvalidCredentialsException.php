<?php

declare(strict_types=1);

namespace Application\Auth\Exception;

use RuntimeException;

/**
 * Credenciales inválidas (se traduce a HTTP 401).
 *
 * Se usa el mismo mensaje para "usuario inexistente" y "contraseña
 * incorrecta" para no revelar qué emails están registrados.
 */
final class InvalidCredentialsException extends RuntimeException
{
    public static function create(): self
    {
        return new self('The provided credentials are incorrect.');
    }
}
