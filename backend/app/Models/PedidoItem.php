<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Sin tenant_id propio (normalizado): se aísla a través de su pedido.
#[Fillable(['pedido_id', 'producto_id', 'cantidad', 'precio_unitario'])]
class PedidoItem extends Model
{
    protected function casts(): array
    {
        return ['cantidad' => 'integer', 'precio_unitario' => 'decimal:2'];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
