<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Vehículo del padrón cargado desde el Excel de DATA (hoja VEHICULOS).
 */
class VehiculoCombustible extends Model
{
    protected $table = 'vehiculos_combustible';

    protected $fillable = [
        'equipo',
        'marca',
        'modelo',
        'vin',
        'motor',
        'placa',
        'tipo_combustible',
        'unidad',
        'odometro_inicial',
    ];

    public function actas(): HasMany
    {
        return $this->hasMany(ActaEntrega::class, 'vehiculo_combustible_id');
    }
}
