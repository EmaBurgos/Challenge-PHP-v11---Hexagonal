<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Application\Auth\DTO\LoginCommand;
use Application\Auth\UseCase\LoginUseCase;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller delgado: traduce HTTP -> caso de uso -> HTTP.
 * No contiene lógica de negocio ni accede a la base de datos.
 */
class AuthController extends Controller
{
    /**
     * POST /api/auth/login
     */
    public function login(LoginRequest $request, LoginUseCase $loginUseCase): JsonResponse
    {
        $token = $loginUseCase->execute(new LoginCommand(
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
        ));

        return response()->json($token->toArray(), Response::HTTP_OK);
    }
}
