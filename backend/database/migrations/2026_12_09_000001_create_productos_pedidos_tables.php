<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('nombre');
            $table->decimal('precio', 12, 2);
            $table->integer('stock');
            $table->timestamps();
        });

        // Cabecera transaccional del pedido.
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('estado', 20)->default('pendiente');
            $table->decimal('total', 12, 2)->default(0);
            $table->timestamps();
        });

        // Detalle: tabla puente pedido <-> producto (N:M) con cantidad y precio congelado.
        Schema::create('pedido_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained()->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained()->restrictOnDelete();
            $table->integer('cantidad');
            $table->decimal('precio_unitario', 12, 2);
            $table->timestamps();
            $table->unique(['pedido_id', 'producto_id']);
        });

        // Integridad delegada a PostgreSQL: la BD rechaza datos inválidos aunque falle la app.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE productos ADD CONSTRAINT productos_stock_no_negativo CHECK (stock >= 0)');
            DB::statement('ALTER TABLE productos ADD CONSTRAINT productos_precio_positivo CHECK (precio >= 0)');
            DB::statement('ALTER TABLE pedido_items ADD CONSTRAINT pedido_items_cantidad_positiva CHECK (cantidad > 0)');
            DB::statement("ALTER TABLE pedidos ADD CONSTRAINT pedidos_estado_valido CHECK (estado IN ('pendiente','pagado','procesando','enviado','cancelado'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pedido_items');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('productos');
    }
};
