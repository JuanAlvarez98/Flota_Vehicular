<?php

namespace App\Http\Requests;

use App\Support\UnidadesAsignacion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['admin', 'operator']) ?? false;
    }

    public function rules(): array
    {
        return [
            'vehiculo_combustible_id' => ['nullable', 'exists:vehiculos_combustible,id'],
            'numero_equipo' => ['required', 'string', 'max:30'],
            'veh_marca' => ['required', 'string', 'max:100'],
            'veh_modelo' => ['required', 'string', 'max:100'],
            'veh_vin' => ['required', 'string', 'max:60'],
            'veh_motor' => ['nullable', 'string', 'max:60'],
            'veh_placa' => ['required', 'string', 'max:30'],
            'veh_tipo_combustible' => ['required', 'string', 'max:40'],
            'unidad_asignacion' => ['required', 'string', 'max:80', Rule::in(UnidadesAsignacion::todas())],

            'tipo_instrumento' => ['required', Rule::in(['TARJETA RFID', 'ETIQUETA RFID'])],
            'numero_instrumento' => ['required', 'string', 'max:40'],
            'odometro_inicial' => ['nullable', 'integer', 'min:0', 'max:9999999'],

            'recibe_identidad' => ['required', 'string', 'max:30'],
            'recibe_nombre' => ['required', 'string', 'max:150'],
            'fecha_entrega' => ['nullable', 'date'],
            'observaciones' => ['nullable', 'string', 'max:500'],

            'tarjeta_archivo' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:30720'],
            'tarjeta_imagen_base64' => ['nullable', 'string'],
            'dni_imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'dni_imagen_base64' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'numero_equipo.required' => 'El número de equipo es obligatorio.',
            'unidad_asignacion.in' => 'Seleccione una unidad de asignación válida del listado.',
            'numero_instrumento.required' => 'El número de instrumento (tarjeta) es obligatorio.',
            'recibe_identidad.required' => 'El DNI del receptor es obligatorio.',
            'recibe_nombre.required' => 'El nombre completo del receptor es obligatorio.',
        ];
    }
}
