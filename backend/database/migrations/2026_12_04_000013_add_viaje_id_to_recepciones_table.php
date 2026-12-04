<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A reception is loaded into at most one trip. The foreign key lives here
     * (not in the original receptions migration) because viajes is created in
     * BE-05.
     */
    public function up(): void
    {
        Schema::table('recepciones', function (Blueprint $table) {
            $table->foreignId('viaje_id')
                ->nullable()
                ->constrained('viajes')
                ->nullOnDelete();
            $table->index(['tenant_id', 'viaje_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('recepciones', function (Blueprint $table) {
            $table->dropForeign(['viaje_id']);
            $table->dropIndex(['tenant_id', 'viaje_id']);
            $table->dropColumn('viaje_id');
        });
    }
};
