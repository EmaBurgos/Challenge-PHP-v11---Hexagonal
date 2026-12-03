<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveFavoriteRequest;
use Application\Gif\DTO\SaveFavoriteCommand;
use Application\Gif\UseCase\SaveFavoriteGifUseCase;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller delgado de favoritos: traduce HTTP -> caso de uso -> HTTP.
 */
class FavoriteController extends Controller
{
    /**
     * POST /api/favorites
     */
    public function store(SaveFavoriteRequest $request, SaveFavoriteGifUseCase $saveFavorite): JsonResponse
    {
        $favorite = $saveFavorite->execute(new SaveFavoriteCommand(
            requestedBy: (int) $request->user()->getKey(),
            userId: (int) $request->validated('user_id'),
            gifId: (string) $request->validated('gif_id'),
            alias: (string) $request->validated('alias'),
        ));

        return response()->json(['data' => $favorite->toArray()], Response::HTTP_CREATED);
    }
}
