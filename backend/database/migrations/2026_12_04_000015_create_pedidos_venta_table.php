<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pedidos_venta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('comprador_id')->constrained('compradores')->restrictOnDelete();
            $table->foreignId('nodo_origen_id')->constrained('nodos')->restrictOnDelete();
            $table->date('fecha_entrega');
            $table->string('numero_factura')->nullable();
            $table->enum('estado', ['Pendiente', 'Pagado', 'Procesando', 'Enviado', 'Cancelado'])
                ->default('Pendiente');
            $table->decimal('total', 12, 2)->default(0);
            $table->decimal('cantidad_recibida', 10, 2)->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
            $table->index(['tenant_id', 'estado']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos_venta');
    }
};
