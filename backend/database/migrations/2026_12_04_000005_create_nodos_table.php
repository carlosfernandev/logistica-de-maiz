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
        Schema::create('nodos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('territorio_id')->constrained()->restrictOnDelete();
            $table->foreignId('finquero_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nombre');
            $table->enum('tipo', ['finca', 'acopio', 'bodega', 'punto_venta']);
            $table->string('coordenadas')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nodos');
    }
};
