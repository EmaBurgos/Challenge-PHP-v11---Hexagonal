<?php

declare(strict_types=1);

namespace Infrastructure\Http\Giphy;

use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Throwable;

/**
 * Adapter: implementa el catálogo de GIFs consumiendo la API REST de GIPHY.
 *
 * Buenas prácticas de integración aplicadas:
 *  - timeout de conexión y de respuesta (nunca esperar indefinidamente),
 *  - reintentos solo ante errores transitorios (sin conexión o 5xx),
 *  - cualquier falla se traduce a una excepción de dominio
 *    (GifProviderUnavailableException), así los detalles HTTP no se filtran
 *    hacia la aplicación.
 *
 * @see https://developers.giphy.com/docs/api/endpoint#search
 */
final readonly class GiphyHttpGifRepository implements GifRepositoryInterface
{
    private const RETRY_SLEEP_MS = 200;

    private const CONNECT_TIMEOUT_SECONDS = 3;

    public function __construct(
        private HttpFactory $http,
        private GiphyResponseMapper $mapper,
        private string $apiKey,
        private string $baseUrl,
        private int $timeout = 10,
        private int $attempts = 2,
    ) {}

    public function search(string $query, Pagination $pagination): GifSearchResult
    {
        $payload = $this->get('/gifs/search', [
            'q' => $query,
            'limit' => $pagination->limit,
            'offset' => $pagination->offset,
        ]);

        $data = $payload['data'] ?? [];

        return new GifSearchResult(
            gifs: $this->mapper->mapList(is_array($data) ? $data : []),
            totalCount: (int) ($payload['pagination']['total_count'] ?? 0),
            pagination: $pagination,
        );
    }

    /**
     * @param  array<string, scalar>  $query
     * @return array<string, mixed>
     *
     * @throws GifProviderUnavailableException
     */
    private function get(string $path, array $query): array
    {
        try {
            $response = $this->client()->get($path, ['api_key' => $this->apiKey] + $query);
        } catch (ConnectionException $e) {
            throw GifProviderUnavailableException::connectionFailed($e);
        }

        if ($response->failed()) {
            throw GifProviderUnavailableException::unexpectedStatus($response->status());
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw GifProviderUnavailableException::invalidResponse();
        }

        return $payload;
    }

    private function client(): PendingRequest
    {
        return $this->http
            ->baseUrl($this->baseUrl)
            ->acceptJson()
            ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
            ->timeout($this->timeout)
            ->retry(
                $this->attempts,
                self::RETRY_SLEEP_MS,
                fn (Throwable $e): bool => $this->isTransient($e),
                throw: false,
            );
    }

    /**
     * Solo vale la pena reintentar si el error puede resolverse solo:
     * sin conexión / timeout, o un error 5xx de GIPHY.
     * Un 4xx (p. ej. API key inválida) fallaría igual en el reintento.
     */
    private function isTransient(Throwable $e): bool
    {
        return $e instanceof ConnectionException
            || ($e instanceof RequestException && $e->response->serverError());
    }
}
