<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nuevo flujo del módulo Acta de Entrega:
 * Comprobante de Entrega de Instrumento para Abastecimiento de Combustible.
 *
 * - vehiculos_combustible: padrón de vehículos cargado desde el Excel (DATA).
 * - actas_entrega: se amplía con los datos del comprobante (vehículo, instrumento,
 *   receptor, imágenes y PDF generado). vehicle_id pasa a ser opcional porque el
 *   vehículo ahora proviene del Excel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehiculos_combustible', function (Blueprint $table) {
            $table->id();
            $table->string('equipo', 30)->unique();
            $table->string('marca', 100)->nullable();
            $table->string('modelo', 100)->nullable();
            $table->string('vin', 60)->nullable()->index();
            $table->string('motor', 60)->nullable();
            $table->string('placa', 30)->nullable()->index();
            $table->string('tipo_combustible', 40)->nullable();
            $table->string('unidad', 80)->nullable();
            $table->timestamps();
        });

        Schema::table('actas_entrega', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->change();
            $table->string('entrega_nombre')->nullable()->change();

            $table->foreignId('vehiculo_combustible_id')->nullable()->after('vehicle_id')
                ->constrained('vehiculos_combustible')->nullOnDelete();

            // Datos del vehículo (copia inmutable al momento de emitir el acta)
            $table->string('numero_equipo', 30)->nullable()->after('folio')->index();
            $table->string('veh_marca', 100)->nullable();
            $table->string('veh_modelo', 100)->nullable();
            $table->string('veh_vin', 60)->nullable();
            $table->string('veh_motor', 60)->nullable();
            $table->string('veh_placa', 30)->nullable()->index();
            $table->string('veh_tipo_combustible', 40)->nullable();
            $table->string('unidad_asignacion', 80)->nullable();

            // Datos del instrumento de abastecimiento
            $table->string('tipo_instrumento', 40)->nullable();
            $table->string('numero_instrumento', 40)->nullable()->index();
            $table->unsignedInteger('odometro_inicial')->nullable();

            // Archivos
            $table->string('tarjeta_path')->nullable();
            $table->string('tarjeta_imagen_path')->nullable();
            $table->string('dni_imagen_path')->nullable();
            $table->string('pdf_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('actas_entrega', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehiculo_combustible_id');
            $table->dropColumn([
                'numero_equipo', 'veh_marca', 'veh_modelo', 'veh_vin', 'veh_motor', 'veh_placa',
                'veh_tipo_combustible', 'unidad_asignacion', 'tipo_instrumento', 'numero_instrumento',
                'odometro_inicial', 'tarjeta_path', 'tarjeta_imagen_path', 'dni_imagen_path', 'pdf_path',
            ]);
        });

        Schema::dropIfExists('vehiculos_combustible');
    }
};
