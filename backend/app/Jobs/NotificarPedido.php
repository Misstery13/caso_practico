<?php

namespace App\Jobs;

use App\Models\Pedido;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/**
 * Notificación asíncrona al cliente: la respuesta HTTP no espera al correo.
 * El estado se pasa explícito para que cada correo refleje el cambio que lo disparó.
 */
class NotificarPedido implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Pedido $pedido, public string $estado) {}

    public function handle(): void
    {
        $user = $this->pedido->user;
        $factura = GenerarFactura::ruta($this->pedido);
        $adjuntar = $this->estado === 'pagado' && Storage::exists($factura);

        Mail::raw(
            "Hola {$user->name}, tu pedido #{$this->pedido->id} ahora está: {$this->estado}. Total: {$this->pedido->total}"
                .($adjuntar ? "\nAdjuntamos tu factura en PDF." : ''),
            function ($m) use ($user, $factura, $adjuntar) {
                $m->to($user->email)->subject("Pedido #{$this->pedido->id}: {$this->estado}");
                if ($adjuntar) {
                    $m->attach(Storage::path($factura), ['as' => "factura-pedido-{$this->pedido->id}.pdf"]);
                }
            },
        );
    }
}
