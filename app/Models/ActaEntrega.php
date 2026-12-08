<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActaEntrega extends Model
{
    use HasFactory;

    protected $table = 'actas_entrega';

    protected $fillable = [
        'folio',
        'numero_equipo',
        'vehicle_id',
        'vehiculo_combustible_id',
        'boleta_id',
        'user_id',
        'entrega_nombre',
        'recibe_nombre',
        'recibe_identidad',
        'recibe_email',
        'fecha_entrega',
        'observaciones',
        'enviado_email_at',
        'estado',
        'motivo_anulacion',
        'anulada_por',
        'anulada_at',
        'veh_marca',
        'veh_modelo',
        'veh_vin',
        'veh_motor',
        'veh_placa',
        'veh_tipo_combustible',
        'unidad_asignacion',
        'tipo_instrumento',
        'numero_instrumento',
        'odometro_inicial',
        'tarjeta_path',
        'tarjeta_imagen_path',
        'dni_imagen_path',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'fecha_entrega' => 'date',
            'enviado_email_at' => 'datetime',
            'anulada_at' => 'datetime',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class)->withTrashed();
    }

    public function vehiculoCombustible(): BelongsTo
    {
        return $this->belongsTo(VehiculoCombustible::class, 'vehiculo_combustible_id');
    }

    public function boleta(): BelongsTo
    {
        return $this->belongsTo(BoletaCirculacion::class, 'boleta_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

