<?php

namespace App\Services;

use App\Enums\EstadoPedido;
use App\Jobs\GenerarFactura;
use App\Jobs\NotificarPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lógica de negocio fuera del controlador; Laravel la inyecta vía Service Container.
 * Cada operación es una transacción ACID: o se aplica todo o nada (rollback).
 */
class PedidoService
{
    /** @param array<int, array{producto_id:int, cantidad:int}> $items */
    public function crear(User $user, array $items): Pedido
    {
        // Agrupa líneas repetidas del mismo producto.
        $cantidades = collect($items)->groupBy('producto_id')->map->sum('cantidad');

        $pedido = DB::transaction(function () use ($user, $cantidades) {
            // SELECT ... FOR UPDATE: bloquea las filas de inventario para que dos
            // pedidos concurrentes no vendan el mismo stock. Orden por id = sin deadlocks.
            $productos = Producto::whereIn('id', $cantidades->keys())
                ->orderBy('id')->lockForUpdate()->get();

            $pedido = Pedido::create(['user_id' => $user->id]);

            foreach ($productos as $producto) {
                $cantidad = $cantidades[$producto->id];

                if ($producto->stock < $cantidad) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuficiente para {$producto->nombre} (disponible: {$producto->stock}).",
                    ]);
                }

                $producto->decrement('stock', $cantidad);
                $pedido->items()->create([
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $producto->precio,
                ]);
            }

            // El total lo calcula PostgreSQL con NUMERIC exacto (sin errores de float).
            $pedido->update(['total' => $pedido->items()->sum(DB::raw('cantidad * precio_unitario'))]);

            return $pedido;
        });

        NotificarPedido::dispatch($pedido, $pedido->estado->value);

        return $pedido->load('items.producto');
    }

    public function cambiarEstado(Pedido $pedido, EstadoPedido $nuevo): Pedido
    {
        $pedido = DB::transaction(function () use ($pedido, $nuevo) {
            $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            // Idempotente: repetir la misma petición no cambia nada.
            if ($pedido->estado === $nuevo) {
                return $pedido;
            }

            if (! $pedido->estado->puedePasarA($nuevo)) {
                throw ValidationException::withMessages([
                    'estado' => "No se puede pasar de {$pedido->estado->value} a {$nuevo->value}.",
                ]);
            }

            // Cancelación controlada: devuelve el stock reservado.
            if ($nuevo === EstadoPedido::Cancelado) {
                foreach ($pedido->items as $item) {
                    Producto::whereKey($item->producto_id)->increment('stock', $item->cantidad);
                }
            }

            $pedido->update(['estado' => $nuevo]);

            return $pedido;
        });

        if ($pedido->wasChanged('estado')) {
            // Al pagar: primero se genera la factura PDF y luego se notifica con ella adjunta.
            $nuevo === EstadoPedido::Pagado
                ? Bus::chain([new GenerarFactura($pedido), new NotificarPedido($pedido, $nuevo->value)])->dispatch()
                : NotificarPedido::dispatch($pedido, $nuevo->value);
        }

        return $pedido->load('items.producto');
    }
}
