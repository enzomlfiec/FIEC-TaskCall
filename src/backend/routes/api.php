<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChamadoController;
use Illuminate\Support\Facades\Route;

// Healthcheck da API
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

// Autenticação pública (aliases /register e /registro mantidos para compatibilidade)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/registro', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rotas protegidas por Sanctum + usuário ativo
Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Chamados
    Route::get('/chamados', [ChamadoController::class, 'index']);
    Route::get('/chamados/{id}', [ChamadoController::class, 'show'])->whereNumber('id');
    Route::post('/chamados', [ChamadoController::class, 'store']);

    // Triagem pela Coordenadora
    Route::patch('/chamados/{id}/triagem', [ChamadoController::class, 'triagem'])
        ->middleware('role:coordenador')
        ->whereNumber('id');

    // Atualização de status oficial (exclusivo TI)
    Route::patch('/chamados/{id}/status', [ChamadoController::class, 'atualizarStatus'])
        ->middleware('role:ti')
        ->whereNumber('id');
});
