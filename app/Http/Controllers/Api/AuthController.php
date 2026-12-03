<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Application\Auth\DTO\LoginCommand;
use Application\Auth\UseCase\LoginUseCase;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function login(LoginRequest $request, LoginUseCase $loginUseCase): JsonResponse
    {
        $token = $loginUseCase->execute(new LoginCommand(
            email: (string) $request->validated('email'),
            password: (string) $request->validated('password'),
        ));

        return response()->json($token->toArray(), Response::HTTP_OK);
    }
}
