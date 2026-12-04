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
        Schema::create('viajes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('camion_id')->constrained('camiones')->restrictOnDelete();
            $table->foreignId('conductor_id')->constrained('users')->restrictOnDelete();
            $table->date('fecha');
            $table->enum('estado', ['Abierto', 'Cerrado'])->default('Abierto');
            $table->decimal('peso_entregado', 10, 2)->nullable();
            $table->decimal('merma', 10, 2)->nullable();
            $table->decimal('gastos_total', 12, 2)->default(0);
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
        Schema::dropIfExists('viajes');
    }
};
