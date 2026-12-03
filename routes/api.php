<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\GifController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (prefijo /api)
|--------------------------------------------------------------------------
*/

// Público: autenticación
Route::prefix('auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');
});

// Protegido: requiere token OAuth2 (Bearer) emitido por Passport
Route::middleware('auth:api')->group(function (): void {
    Route::get('gifs', [GifController::class, 'search'])->name('gifs.search');
    Route::get('gifs/{id}', [GifController::class, 'show'])->name('gifs.show');
    Route::post('favorites', [FavoriteController::class, 'store'])->name('favorites.store');
});
