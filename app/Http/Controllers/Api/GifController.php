<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\GetGifByIdRequest;
use App\Http\Requests\SearchGifsRequest;
use Application\Gif\DTO\SearchGifsQuery;
use Application\Gif\UseCase\GetGifByIdUseCase;
use Application\Gif\UseCase\SearchGifsUseCase;
use Domain\Gif\Entity\Gif;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller delgado de GIFs: traduce HTTP -> caso de uso -> HTTP.
 */
class GifController extends Controller
{
    /**
     * GET /api/gifs?query=&limit=&offset=
     */
    public function search(SearchGifsRequest $request, SearchGifsUseCase $searchGifs): JsonResponse
    {
        $result = $searchGifs->execute(new SearchGifsQuery(
            query: (string) $request->validated('query'),
            limit: $this->optionalInt($request->validated('limit')),
            offset: $this->optionalInt($request->validated('offset')),
        ));

        return response()->json([
            'data' => array_map(fn (Gif $gif): array => $gif->toArray(), $result->gifs),
            'meta' => [
                'query' => (string) $request->validated('query'),
                'count' => $result->count(),
                'total_count' => $result->totalCount,
                'limit' => $result->pagination->limit,
                'offset' => $result->pagination->offset,
            ],
        ], Response::HTTP_OK);
    }

    /**
     * GET /api/gifs/{id}
     */
    public function show(GetGifByIdRequest $request, GetGifByIdUseCase $getGifById): JsonResponse
    {
        $gif = $getGifById->execute((string) $request->validated('id'));

        return response()->json(['data' => $gif->toArray()], Response::HTTP_OK);
    }

    private function optionalInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }
}
