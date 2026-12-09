<?php

use App\Http\Controllers\PedidoController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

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
