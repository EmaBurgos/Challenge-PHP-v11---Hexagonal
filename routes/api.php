<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\GifController;
use Illuminate\Support\Facades\Route;

// Login público: devuelve el token OAuth2 (Passport) que piden las demás rutas.
Route::prefix('auth')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->name('auth.login');
});

// Rutas protegidas: auth:api valida el Bearer token con Passport (si falta o venció, 401).
Route::middleware('auth:api')->group(function (): void {
    Route::get('gifs', [GifController::class, 'search'])->name('gifs.search');
    Route::get('gifs/{id}', [GifController::class, 'show'])->name('gifs.show');
    Route::post('favorites', [FavoriteController::class, 'store'])->name('favorites.store');
});
