<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The viaje_id column is added without a foreign key because the viajes
     * table is created in BE-05. BE-05 will add the constraint.
     */
    public function up(): void
    {
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('nodo_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('viaje_id')->nullable();
            $table->enum('tipo', ['entrada', 'salida', 'ajuste', 'reversa']);
            $table->decimal('qq', 10, 2);
            $table->string('motivo')->nullable();
            $table->string('referencia_type')->nullable();
            $table->unsignedBigInteger('referencia_id')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
            $table->index(['tenant_id', 'nodo_id']);
            $table->index(['referencia_type', 'referencia_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
