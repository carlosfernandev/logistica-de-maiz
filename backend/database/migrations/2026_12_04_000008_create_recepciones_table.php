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
        Schema::create('recepciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('orden_recoleccion_id')
                ->unique()
                ->constrained('ordenes_recoleccion')
                ->cascadeOnDelete();
            $table->foreignId('nodo_id')->constrained()->restrictOnDelete();
            $table->decimal('qq_reales', 10, 2);
            $table->decimal('humedad', 5, 2);
            $table->decimal('impurezas', 5, 2);
            $table->decimal('precio_final', 12, 2)->nullable();
            $table->decimal('total', 12, 2)->nullable();
            $table->dateTime('fecha_hora_real');
            $table->string('observaciones')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
            $table->index(['tenant_id', 'nodo_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recepciones');
    }
};
