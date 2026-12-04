<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The viaje_id column was created in BE-04 without a foreign key because
     * viajes did not exist yet. BE-05 adds the constraint now.
     */
    public function up(): void
    {
        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->foreign('viaje_id')->references('id')->on('viajes')->nullOnDelete();
            $table->index(['tenant_id', 'viaje_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movimientos_inventario', function (Blueprint $table) {
            $table->dropForeign(['viaje_id']);
            $table->dropIndex(['tenant_id', 'viaje_id']);
        });
    }
};
