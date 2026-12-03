<?php

declare(strict_types=1);

namespace Infrastructure\Http\Giphy;

use Domain\Gif\Entity\Gif;
use Domain\Gif\Exception\GifProviderUnavailableException;
use Domain\Gif\Repository\GifRepositoryInterface;
use Domain\Gif\ValueObject\GifId;
use Domain\Gif\ValueObject\GifSearchResult;
use Domain\Shared\ValueObject\Pagination;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Throwable;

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
        // GET a GIPHY: /v1/gifs/search?q=...&limit=...&offset=...
        $response = $this->send('/gifs/search', [
            'q' => $query,
            'limit' => $pagination->limit,
            'offset' => $pagination->offset,
        ]);

        $payload = $this->successfulPayload($response);
        $data = $payload['data'] ?? [];

        return new GifSearchResult(
            gifs: $this->mapper->mapList(is_array($data) ? $data : []),
            totalCount: (int) ($payload['pagination']['total_count'] ?? 0),
            pagination: $pagination,
        );
    }

    public function findById(GifId $id): ?Gif
    {
        // GET a GIPHY: /v1/gifs/{id}
        $response = $this->send('/gifs/'.rawurlencode($id->value));

        // GIPHY responde 404 si el ID no existe y 400 si tiene un formato que no reconoce.
        if ($response->notFound() || $response->badRequest()) {
            return null;
        }

        $data = $this->successfulPayload($response)['data'] ?? null;

        return is_array($data) && $data !== [] ? $this->mapper->mapItem($data) : null;
    }

    /**
     * @param  array<string, scalar>  $query
     *
     * @throws GifProviderUnavailableException
     */
    private function send(string $path, array $query = []): Response
    {
        try {
            return $this->client()->get($path, ['api_key' => $this->apiKey] + $query);
        } catch (ConnectionException $e) {
            // Sin conexión o timeout, incluso después del reintento: termina en 502.
            throw GifProviderUnavailableException::connectionFailed($e);
        }
    }

    /**
     * @return array<string, mixed>
     *
     * @throws GifProviderUnavailableException
     */
    private function successfulPayload(Response $response): array
    {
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
        // Cliente HTTP de GIPHY: timeout corto y un reintento a los 200 ms si el error es transitorio.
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

    private function isTransient(Throwable $e): bool
    {
        // Solo se reintentan errores de conexión y 5xx: un 4xx no se arregla reintentando.
        return $e instanceof ConnectionException
            || ($e instanceof RequestException && $e->response->serverError());
    }
}
