<?php

use App\Http\Controllers\PedidoController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

// Portada de la API: confirma que el servicio está arriba y lista los endpoints.
Route::get('/', fn () => [
    'servicio' => 'API de pedidos multitenant',
    'estado' => 'ok',
    'endpoints' => [
        'POST /api/login' => 'Obtener token (email, password)',
        'GET /api/pedidos' => 'Listar pedidos de tu empresa (requiere token)',
        'POST /api/pedidos' => 'Crear pedido (requiere token)',
        'GET /api/pedidos/{id}' => 'Ver un pedido (requiere token)',
        'PUT /api/pedidos/{id}/estado' => 'Cambiar estado (requiere token)',
    ],
]);

// Login: emite un token Sanctum (stateless, viaja en el header Authorization: Bearer).
Route::post('/login', function (Request $request) {
    $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
    $user = User::where('email', $data['email'])->first();

    if (! $user || ! Hash::check($data['password'], $user->password)) {
        return response()->json(['message' => 'Credenciales inválidas.'], 401);
    }

    return ['token' => $user->createToken('api')->plainTextToken, 'tenant_id' => $user->tenant_id];
})->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
    Route::get('/pedidos', [PedidoController::class, 'index']);
    Route::post('/pedidos', [PedidoController::class, 'store']);
    Route::get('/pedidos/{pedido}', [PedidoController::class, 'show']);
    Route::put('/pedidos/{pedido}/estado', [PedidoController::class, 'cambiarEstado']);
});
