<?php

declare(strict_types=1);

namespace Domain\Gif\Exception;

use RuntimeException;
use Throwable;

/**
 * El proveedor de GIFs no está disponible o respondió con error
 * (se traduce a HTTP 502 Bad Gateway).
 *
 * El mensaje es para los logs; al cliente se le devuelve un mensaje genérico.
 */
final class GifProviderUnavailableException extends RuntimeException
{
    public static function connectionFailed(Throwable $previous): self
    {
        return new self('Could not connect to the GIF provider: '.$previous->getMessage(), 0, $previous);
    }

    public static function unexpectedStatus(int $status): self
    {
        return new self(sprintf('The GIF provider responded with HTTP %d.', $status));
    }

    public static function invalidResponse(): self
    {
        return new self('The GIF provider returned an invalid response.');
    }
}
