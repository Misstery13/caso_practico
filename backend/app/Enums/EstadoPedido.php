<?php

namespace App\Enums;

/**
 * Máquina de estados del pedido:
 *   pendiente -> pagado -> procesando -> enviado
 *   pendiente | pagado | procesando -> cancelado
 */
enum EstadoPedido: string
{
    case Pendiente = 'pendiente';
    case Pagado = 'pagado';
    case Procesando = 'procesando';
    case Enviado = 'enviado';
    case Cancelado = 'cancelado';

    public function puedePasarA(self $nuevo): bool
    {
        return in_array($nuevo, match ($this) {
            self::Pendiente => [self::Pagado, self::Cancelado],
            self::Pagado => [self::Procesando, self::Cancelado],
            self::Procesando => [self::Enviado, self::Cancelado],
            self::Enviado, self::Cancelado => [],
        }, true);
    }
}
