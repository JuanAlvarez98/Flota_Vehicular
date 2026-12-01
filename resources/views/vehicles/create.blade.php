@extends('layouts.dashboard')

@section('title', 'Creación de Vehículo · Flota Vehicular')

@section('styles')
<style>
    .vehicle-form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 18px;
    }

    .section-divider {
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--primary);
        border-bottom: 1.5px solid #e2e8f0;
        padding-bottom: 8px;
        margin: 24px 0 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .section-divider:first-of-type {
        margin-top: 0;
    }
</style>
@endsection

@section('content')
    <section class="welcome-section">
        <div>
            <h2 class="welcome-title">Creación de Vehículo</h2>
            <p class="welcome-subtitle">Registre una nueva unidad vehicular en el padrón del sistema de Flota Vehicular.</p>
        </div>
        <a href="{{ route('vehicles.index') }}" class="btn-secondary">
            <span>← Ir a Ficha de Vehículo</span>
        </a>
    </section>

    @if ($errors->any())
        <div class="alert alert-error">
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <div class="form-card" style="margin-top: 0;">
        <div class="form-header">
            <span class="form-title">Formulario de Registro de Unidad Vehicular</span>
        </div>

        <form method="POST" action="{{ route('vehicles.store') }}" style="padding: 24px;">
            @csrf

            {{-- 1. Datos Principales --}}
            <div class="section-divider">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <span>1. Datos Principales de Identificación</span>
            </div>

            <div class="vehicle-form-grid">
                <div class="form-group">
                    <label for="numero_equipo" class="form-label">No. de Equipo SAP</label>
                    <input type="text" id="numero_equipo" name="numero_equipo" value="{{ old('numero_equipo') }}" class="form-control" placeholder="Ej. 10001683">
                    @error('numero_equipo')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="placa" class="form-label">Placa / Registro *</label>
                    <input type="text" id="placa" name="placa" value="{{ old('placa') }}" class="form-control" placeholder="Ej. HAA-1234" required>
                    @error('placa')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="marca" class="form-label">Marca *</label>
                    <input type="text" id="marca" name="marca" value="{{ old('marca') }}" class="form-control" placeholder="Ej. TOYOTA / NISSAN" required>
                    @error('marca')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="modelo" class="form-label">Modelo *</label>
                    <input type="text" id="modelo" name="modelo" value="{{ old('modelo') }}" class="form-control" placeholder="Ej. HILUX / FRONTIER" required>
                    @error('modelo')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="linea" class="form-label">Tipo / Línea</label>
                    <input type="text" id="linea" name="linea" value="{{ old('linea') }}" class="form-control" placeholder="Ej. PICK-UP / CAMIONETA">
                    @error('linea')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="anio" class="form-label">Año</label>
                    <input type="number" id="anio" name="anio" value="{{ old('anio', date('Y')) }}" class="form-control" min="1950" max="{{ date('Y') + 2 }}">
                    @error('anio')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="color" class="form-label">Color</label>
                    <input type="text" id="color" name="color" value="{{ old('color') }}" class="form-control" placeholder="Ej. BLANCO / AZUL">
                    @error('color')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="estado_sap" class="form-label">Estado Operativo *</label>
                    <select id="estado_sap" name="estado_sap" class="form-control" required>
                        <option value="Buen Estado" @selected(old('estado_sap', 'Buen Estado') === 'Buen Estado')>Buen Estado</option>
                        <option value="Mal Estado" @selected(old('estado_sap') === 'Mal Estado')>Mal Estado</option>
                    </select>
                    @error('estado_sap')<div class="input-error">{{ $message }}</div>@enderror
                </div>
            </div>

            {{-- 2. Especificaciones Técnicas --}}
            <div class="section-divider">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span>2. Especificaciones Técnicas</span>
            </div>

            <div class="vehicle-form-grid">
                <div class="form-group">
                    <label for="chasis" class="form-label">Chasis / VIN *</label>
                    <input type="text" id="chasis" name="chasis" value="{{ old('chasis') }}" class="form-control" placeholder="Número de serie del chasis" required>
                    @error('chasis')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="motor" class="form-label">No. de Motor</label>
                    <input type="text" id="motor" name="motor" value="{{ old('motor') }}" class="form-control" placeholder="Número de motor">
                    @error('motor')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="tipo_equipo" class="form-label">Tipo de Equipo</label>
                    <input type="text" id="tipo_equipo" name="tipo_equipo" value="{{ old('tipo_equipo', 'Vehículos terrestres') }}" class="form-control">
                    @error('tipo_equipo')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="kilometraje" class="form-label">Kilometraje</label>
                    <input type="text" id="kilometraje" name="kilometraje" value="{{ old('kilometraje') }}" class="form-control" placeholder="Ej. 15,200 KM">
                    @error('kilometraje')<div class="input-error">{{ $message }}</div>@enderror
                </div>
            </div>

            {{-- 3. Origen y Administración --}}
            <div class="section-divider">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                <span>3. Origen y Administración</span>
            </div>

            <div class="vehicle-form-grid">
                <div class="form-group">
                    <label for="naturaleza_origen" class="form-label">Naturaleza / Origen</label>
                    <select id="naturaleza_origen" name="naturaleza_origen" class="form-control">
                        <option value="Orgánico" @selected(old('naturaleza_origen', 'Orgánico') === 'Orgánico')>Orgánico</option>
                        <option value="Rentado" @selected(old('naturaleza_origen') === 'Rentado')>Rentado</option>
                    </select>
                    @error('naturaleza_origen')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="dependencia" class="form-label">Dependencia Policial</label>
                    <input type="text" id="dependencia" name="dependencia" value="{{ old('dependencia') }}" class="form-control" placeholder="Ej. Dirección Nacional de Prevención y Seguridad Comunitaria">
                    @error('dependencia')<div class="input-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label for="denominacion" class="form-label">Denominación</label>
                    <input type="text" id="denominacion" name="denominacion" value="{{ old('denominacion') }}" class="form-control" placeholder="Descripción o denominación oficial">
                    @error('denominacion')<div class="input-error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 28px; border-top: 1px solid var(--border-color); padding-top: 20px;">
                <a href="{{ route('vehicles.index') }}" class="btn-secondary">Cancelar</a>
                @if(Auth::user()->hasRole('admin'))
                    <button type="submit" class="btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Registrar Vehículo</span>
                    </button>
                @endif
            </div>
        </form>
    </div>
@endsection
