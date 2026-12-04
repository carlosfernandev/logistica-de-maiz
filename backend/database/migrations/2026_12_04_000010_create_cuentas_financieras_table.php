<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * BE-04 only writes the payable generated when a reception price is
     * confirmed. BE-08 will extend this table with financial movements,
     * immutability and the remaining endpoints.
     */
    public function up(): void
    {
        Schema::create('cuentas_financieras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->enum('tipo', ['por_pagar', 'por_cobrar']);
            $table->string('entidad_type');
            $table->unsignedBigInteger('entidad_id');
            $table->string('origen_type');
            $table->unsignedBigInteger('origen_id');
            $table->decimal('monto_total', 12, 2);
            $table->decimal('saldo_pendiente', 12, 2);
            $table->enum('estado', ['pendiente', 'parcial', 'pagada', 'anulada'])->default('pendiente');
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
            $table->index(['entidad_type', 'entidad_id']);
            $table->index(['origen_type', 'origen_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cuentas_financieras');
    }
};
