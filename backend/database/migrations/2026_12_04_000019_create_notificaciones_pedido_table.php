<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones_pedido', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pedido_venta_id')->constrained('pedidos_venta')->cascadeOnDelete();
            $table->string('evento_clave', 100);
            $table->enum('tipo', ['entrega', 'pago']);
            $table->string('mensaje');
            $table->timestamp('fecha');
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
            $table->unique(['tenant_id', 'pedido_venta_id', 'evento_clave']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones_pedido');
    }
};
