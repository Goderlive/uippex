<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sexo autodeclarado, necesario para reportar cifras desagregadas.
     *
     * Se guarda como string en vez de enum de base de datos para poder ampliar
     * el catálogo sin una migración destructiva. Nulo significa "sin capturar".
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('sex', 20)->nullable()->after('email');
        });

        Schema::table('office_holders', function (Blueprint $table) {
            $table->string('sex', 20)->nullable()->after('last_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('sex');
        });

        Schema::table('office_holders', function (Blueprint $table) {
            $table->dropColumn('sex');
        });
    }
};
