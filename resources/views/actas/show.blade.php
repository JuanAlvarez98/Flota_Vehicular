@extends('layouts.dashboard')

@section('title', 'Comprobante ' . $acta->folio)

@section('head_libs')
    @include('actas.partials._assets_head')
@endsection

@section('content')
    <!-- Cabecera moderna -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-lg sm:text-xl font-bold text-slate-900 font-mono m-0">{{ $acta->folio }}</h2>
                @if($acta->estado === 'anulada')
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700 border border-rose-200">ANULADA</span>
                @else
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">VIGENTE</span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-2 text-xs text-slate-600">
                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-900 font-mono font-bold border border-blue-200">
                    {{ $acta->veh_placa ?: ($acta->vehicle->placa ?? 'S/P') }}
                </span>
                <span class="font-semibold">Eq. {{ $acta->numero_equipo ?: ($acta->vehicle->numero_equipo ?? '—') }}</span>
                <span>· {{ $acta->veh_marca ?: ($acta->vehicle->marca ?? '') }} {{ $acta->veh_modelo ?: ($acta->vehicle->modelo ?? '') }}</span>
                @if($acta->unidad_asignacion)
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">{{ $acta->unidad_asignacion }}</span>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('actas.index') }}"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition no-underline">
                ← Listado
            </a>
            @if(Auth::user()->hasRole('admin'))
                <a href="{{ route('actas.create') }}"
                    class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition no-underline">
                    + Nueva Acta
                </a>
                @if($acta->estado === 'registrada')
                    <button type="button" data-bs-toggle="modal" data-bs-target="#modalAnularActa"
                        class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100 transition cursor-pointer">
                        Anular
                    </button>
                @endif
            @endif
            <a href="{{ route('actas.pdf', $acta) }}" target="_blank"
                class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition no-underline">
                Abrir PDF
            </a>
            <a href="{{ route('actas.pdf', ['acta' => $acta, 'download' => 1]) }}"
                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-blue-900 text-white hover:bg-blue-800 transition shadow-xs no-underline">
                Descargar PDF
            </a>
        </div>
    </div>

    @if($acta->estado === 'anulada')
        <div class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-sm text-rose-800">
            Este comprobante se encuentra <strong>ANULADO</strong>. Motivo: {{ $acta->motivo_anulacion }}
        </div>
    @endif

    <!-- Visor PDF integrado -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
            <span class="text-sm font-bold text-slate-800">Vista Previa del Comprobante en PDF</span>
            <span class="text-xs text-slate-500">
                Receptor: <strong class="text-slate-800">{{ $acta->recibe_nombre }}</strong> ({{ $acta->recibe_identidad ?: 'Sin DNI' }})
                &bull; Instrumento: <strong class="text-slate-800 font-mono">{{ $acta->numero_instrumento ?: '—' }}</strong>
            </span>
        </div>
        <iframe class="w-full h-[800px] border-0 block bg-slate-700" src="{{ route('actas.pdf', $acta) }}" title="PDF {{ $acta->folio }}"></iframe>
    </div>

    @if(Auth::user()->hasRole('admin') && $acta->estado === 'registrada')
        <!-- MODAL (Bootstrap 5.3): ANULAR ACTA -->
        <div class="modal fade" id="modalAnularActa" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title text-base font-bold text-rose-700 m-0">Anular Comprobante</h5>
                            <p class="text-xs text-slate-500 mb-0 mt-0.5 font-mono">{{ $acta->folio }}</p>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <form id="formAnularActa" method="POST" action="{{ route('actas.destroy', $acta) }}">
                        @csrf
                        @method('DELETE')
                        <div class="modal-body p-4 space-y-3">
                            <p class="text-xs text-slate-600 m-0">
                                El registro se conservará en el historial como <strong>ANULADO</strong> y permitirá volver a emitir un acta para esta tarjeta si se requiere.
                            </p>
                            <div>
                                <label for="motivo_anulacion" class="block text-xs font-semibold text-slate-700 mb-1.5">Motivo de anulación *</label>
                                <textarea id="motivo_anulacion" name="motivo_anulacion" rows="3" required minlength="10" maxlength="500"
                                    placeholder="Indique el motivo de la anulación (mínimo 10 caracteres)..."
                                    class="w-full p-2.5 text-sm border border-slate-300 rounded-xl focus:border-rose-500 focus:outline-none"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-rose-600 text-white hover:bg-rose-700 border-0 cursor-pointer">Confirmar Anulación</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@section('scripts')
@include('actas.partials._assets_scripts')
<script>
(function () {
    const formAnular = document.getElementById('formAnularActa');
    if (formAnular) {
        formAnular.addEventListener('submit', async (e) => {
            e.preventDefault();
            const r = await Swal.fire({
                icon: 'warning',
                title: '¿Confirmar anulación?',
                text: 'Esta acción marcará el comprobante como ANULADO en el historial.',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Sí, anular acta',
                cancelButtonText: 'Cancelar'
            });
            if (r.isConfirmed) formAnular.submit();
        });
    }
})();
</script>
@endsection
