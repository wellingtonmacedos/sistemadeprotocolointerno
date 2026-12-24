<?php

use App\Http\Controllers\Api\PropositionApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — Integração com o sistema de gabinete
|--------------------------------------------------------------------------
|
| Autenticação: Bearer token (Laravel Sanctum). O token é emitido pelo comando
| `php artisan api:token {email}` e fica preso a um usuário — logo, à sua Câmara
| e ao seu vereador. As rotas são isoladas por instituição (middleware `tenant`).
|
| Fluxo: o gabinete cria a proposição (rascunho) e a envia. A análise e o
| registro oficial continuam sendo feitos no painel web.
|
*/

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('/me', [PropositionApiController::class, 'me'])->name('api.me');

    Route::prefix('propositions')->name('api.propositions.')->group(function () {
        Route::get('/', [PropositionApiController::class, 'index'])
            ->middleware('permission:propositions.view')->name('index');
        Route::post('/', [PropositionApiController::class, 'store'])
            ->middleware('permission:propositions.create')->name('store');
        Route::get('/{proposition}', [PropositionApiController::class, 'show'])
            ->middleware('permission:propositions.view')->name('show');
        Route::put('/{proposition}', [PropositionApiController::class, 'update'])
            ->middleware('permission:propositions.create')->name('update');
        Route::post('/{proposition}/submit', [PropositionApiController::class, 'submit'])
            ->middleware('permission:propositions.create')->name('submit');
        Route::get('/{proposition}/timeline', [PropositionApiController::class, 'timeline'])
            ->middleware('permission:propositions.view')->name('timeline');
    });
});
