<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The territorios table is a shared, read-only catalog: it deliberately
     * has no tenant_id (see docs/03-arquitectura/multitenancy.md).
     */
    public function up(): void
    {
        Schema::create('territorios', function (Blueprint $table) {
            $table->id();
            $table->string('provincia');
            $table->string('canton');
            $table->string('parroquia');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('territorios');
    }
};
