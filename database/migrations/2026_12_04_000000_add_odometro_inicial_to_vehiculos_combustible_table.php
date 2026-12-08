<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehiculos_combustible', function (Blueprint $table) {
            $table->unsignedInteger('odometro_inicial')->nullable()->after('unidad');
        });
    }

    public function down(): void
    {
        Schema::table('vehiculos_combustible', function (Blueprint $table) {
            $table->dropColumn('odometro_inicial');
        });
    }
};
