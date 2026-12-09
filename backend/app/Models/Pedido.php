<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tenant_id', 'user_id', 'estado', 'total'])]
class Pedido extends Model
{
    use BelongsToTenant;

    protected $attributes = ['estado' => 'pendiente', 'total' => 0];

    protected function casts(): array
    {
        return ['estado' => EstadoPedido::class, 'total' => 'decimal:2'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }
}
