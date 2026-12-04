<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_financieros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cuenta_id')->constrained('cuentas_financieras')->restrictOnDelete();
            $table->enum('tipo', ['pago', 'cobro', 'reversa']);
            $table->decimal('monto', 12, 2);
            $table->enum('metodo', ['efectivo', 'transferencia'])->nullable();
            $table->string('motivo')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamp('fecha');
            $table->decimal('saldo_anterior', 12, 2);
            $table->decimal('saldo_posterior', 12, 2);
            $table->foreignId('movimiento_origen_id')->nullable()
                ->constrained('movimientos_financieros')->restrictOnDelete()->unique();
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
            $table->index(['tenant_id', 'cuenta_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_financieros');
    }
};
