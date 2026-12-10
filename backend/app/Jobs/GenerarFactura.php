<?php

namespace App\Jobs;

use App\Models\Pedido;
use Dompdf\Dompdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Genera la factura PDF en segundo plano cuando el pedido pasa a "pagado".
 * Se encadena antes de NotificarPedido, que la adjunta al correo.
 */
class GenerarFactura implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Pedido $pedido) {}

    public static function ruta(Pedido $pedido): string
    {
        return "facturas/pedido-{$pedido->id}.pdf";
    }

    public function handle(): void
    {
        $pdf = new Dompdf;
        $pdf->loadHtml(view('factura', ['pedido' => $this->pedido->load('user.tenant', 'items.producto')])->render());
        $pdf->render();

        Storage::put(self::ruta($this->pedido), $pdf->output());
    }
}
