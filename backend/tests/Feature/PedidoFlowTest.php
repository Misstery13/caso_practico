<?php

namespace Tests\Feature;

use App\Jobs\GenerarFactura;
use App\Jobs\NotificarPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PedidoFlowTest extends TestCase
{
    use RefreshDatabase;

    private function token(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('t')->plainTextToken];
    }

    public function test_flujo_completo_de_pedido(): void
    {
        Queue::fake();
        Storage::fake();
        $ana = User::factory()->create();
        $laptop = Producto::create(['tenant_id' => $ana->tenant_id, 'nombre' => 'Laptop', 'precio' => 850, 'stock' => 10]);
        $mouse = Producto::create(['tenant_id' => $ana->tenant_id, 'nombre' => 'Mouse', 'precio' => 15.50, 'stock' => 5]);
        $h = $this->token($ana);

        // Sin token => 401
        $this->getJson('/api/pedidos')->assertUnauthorized();

        // Crear: 201, total calculado, stock descontado, notificación en cola
        $id = $this->withHeaders($h)->postJson('/api/pedidos', ['items' => [
            ['producto_id' => $laptop->id, 'cantidad' => 1],
            ['producto_id' => $mouse->id, 'cantidad' => 2],
        ]])->assertCreated()->assertJsonPath('estado', 'pendiente')->assertJsonPath('total', '881.00')->json('id');
        $this->assertSame(3, $mouse->fresh()->stock);
        Queue::assertPushed(NotificarPedido::class);

        // Sin stock => 422 y rollback (no se toca el stock ni se crea pedido)
        $this->withHeaders($h)->postJson('/api/pedidos', ['items' => [['producto_id' => $mouse->id, 'cantidad' => 4]]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(3, $mouse->fresh()->stock);
        $this->withHeaders($h)->getJson('/api/pedidos')->assertJsonCount(1, 'data');

        // Máquina de estados: salto inválido => 422; avance válido; idempotente
        $this->withHeaders($h)->putJson("/api/pedidos/$id/estado", ['estado' => 'enviado'])->assertUnprocessable();
        $this->withHeaders($h)->getJson("/api/pedidos/$id/factura")->assertNotFound();
        $this->withHeaders($h)->putJson("/api/pedidos/$id/estado", ['estado' => 'pagado'])->assertOk()->assertJsonPath('estado', 'pagado');
        $this->withHeaders($h)->putJson("/api/pedidos/$id/estado", ['estado' => 'pagado'])->assertOk();

        // Al pagar se encola la factura PDF (encadenada con la notificación); al ejecutarse, se puede descargar.
        Queue::assertPushed(GenerarFactura::class, 1);
        (new GenerarFactura(Pedido::find($id)))->handle();
        $this->withHeaders($h)->get("/api/pedidos/$id/factura")->assertOk()->assertHeader('content-type', 'application/pdf');

        // Catálogo: solo los productos del tenant
        $this->withHeaders($h)->getJson('/api/productos')->assertJsonCount(2);

        // Cancelar devuelve el stock
        $this->withHeaders($h)->putJson("/api/pedidos/$id/estado", ['estado' => 'cancelado'])->assertOk();
        $this->assertSame(5, $mouse->fresh()->stock);
        $this->assertSame(10, $laptop->fresh()->stock);

        // Aislamiento multitenant: otro tenant no ve ni usa nada de Ana
        $this->app['auth']->forgetGuards();
        $luis = User::factory()->create();
        $hl = $this->token($luis);
        $this->withHeaders($hl)->getJson("/api/pedidos/$id")->assertNotFound();
        $this->withHeaders($hl)->putJson("/api/pedidos/$id/estado", ['estado' => 'cancelado'])->assertNotFound();
        $this->withHeaders($hl)->getJson('/api/pedidos')->assertJsonCount(0, 'data');
        $this->withHeaders($hl)->getJson('/api/productos')->assertJsonCount(0);
        $this->withHeaders($hl)->get("/api/pedidos/$id/factura")->assertNotFound();
        $this->withHeaders($hl)->postJson('/api/pedidos', ['items' => [['producto_id' => $laptop->id, 'cantidad' => 1]]])
            ->assertUnprocessable();
    }
}
