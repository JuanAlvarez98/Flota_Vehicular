<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero_equipo', 50)->nullable()->index();
            $table->string('sap_username', 80)->index();
            $table->string('unidad_sigla', 50)->nullable()->index();
            $table->string('dependencia', 255)->nullable();
            $table->string('estado_anterior', 100)->nullable();
            $table->string('estado_nuevo', 100);
            $table->string('observaciones', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_status_changes');
    }
};
