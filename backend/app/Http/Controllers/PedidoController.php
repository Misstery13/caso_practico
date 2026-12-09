<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Services\PedidoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PedidoController extends Controller
{
    public function __construct(private PedidoService $pedidos) {}

    // GET /api/pedidos
    public function index()
    {
        return Pedido::with('items.producto')->latest('id')->paginate(15);
    }

    // POST /api/pedidos
    public function store(Request $request)
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', Rule::exists('productos', 'id')->where('tenant_id', app('tenant.id'))],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'items.required' => 'El pedido debe tener al menos un ítem.',
            'items.*.producto_id.exists' => 'El producto :input no existe en el catálogo de tu empresa.',
            'items.*.cantidad.min' => 'La cantidad debe ser al menos 1.',
        ]);

        return response()->json($this->pedidos->crear($request->user(), $data['items']), 201);
    }

    // GET /api/pedidos/{id}  (un pedido de otro tenant da 404: el scope lo oculta)
    public function show(Pedido $pedido)
    {
        return $pedido->load('items.producto');
    }

    // PUT /api/pedidos/{id}/estado
    public function cambiarEstado(Request $request, Pedido $pedido)
    {
        $data = $request->validate(['estado' => ['required', Rule::enum(EstadoPedido::class)]]);

        return $this->pedidos->cambiarEstado($pedido, EstadoPedido::from($data['estado']));
    }
}
