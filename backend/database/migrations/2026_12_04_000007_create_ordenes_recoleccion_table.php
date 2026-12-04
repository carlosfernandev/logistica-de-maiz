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
        Schema::create('ordenes_recoleccion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('nodo_id')->constrained()->restrictOnDelete();
            $table->decimal('qq_estimados', 10, 2);
            $table->date('fecha_prevista');
            $table->decimal('precio_pactado', 12, 2)->nullable();
            $table->enum('estado', ['pendiente', 'concretada', 'cancelada'])->default('pendiente');
            $table->string('motivo_cancelacion')->nullable();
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
        Schema::dropIfExists('ordenes_recoleccion');
    }
};
