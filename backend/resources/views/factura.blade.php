<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    body { font-family: "DejaVu Sans", sans-serif; font-size: 12px; color: #1f2937; }
    h1 { font-size: 22px; margin: 0; color: #1e3a8a; }
    .muted { color: #6b7280; }
    .cabecera { border-bottom: 3px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 18px; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th { background: #1e3a8a; color: #fff; text-align: left; padding: 7px; }
    td { padding: 7px; border-bottom: 1px solid #e5e7eb; }
    .num { text-align: right; }
    .total td { font-weight: bold; font-size: 14px; border-top: 2px solid #1e3a8a; border-bottom: none; }
</style>
</head>
<body>
    <div class="cabecera">
        <h1>{{ $pedido->user->tenant->nombre }}</h1>
        <span class="muted">Factura del pedido #{{ $pedido->id }} · Emitida el {{ now()->format('d/m/Y H:i') }}</span>
    </div>

    <p><strong>Cliente:</strong> {{ $pedido->user->name }} ({{ $pedido->user->email }})<br>
       <strong>Fecha del pedido:</strong> {{ $pedido->created_at->format('d/m/Y H:i') }}<br>
       <strong>Estado:</strong> {{ ucfirst($pedido->estado->value) }}</p>

    <table>
        <thead><tr><th>Producto</th><th class="num">Cantidad</th><th class="num">Precio unit.</th><th class="num">Subtotal</th></tr></thead>
        <tbody>
        @foreach ($pedido->items as $item)
            <tr>
                <td>{{ $item->producto->nombre }}</td>
                <td class="num">{{ $item->cantidad }}</td>
                <td class="num">${{ number_format($item->precio_unitario, 2) }}</td>
                <td class="num">${{ number_format($item->cantidad * $item->precio_unitario, 2) }}</td>
            </tr>
        @endforeach
            <tr class="total"><td colspan="3" class="num">Total</td><td class="num">${{ number_format($pedido->total, 2) }}</td></tr>
        </tbody>
    </table>
</body>
</html>
