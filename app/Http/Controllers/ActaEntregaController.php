<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelDocumentRequest;
use App\Http\Requests\StoreActaRequest;
use App\Models\ActaEntrega;
use App\Models\VehiculoCombustible;
use App\Services\ActaPdfService;
use App\Services\AuditService;
use App\Services\DocumentSequenceService;
use App\Services\ExcelVehiculosImporter;
use App\Services\ImagenHelper;
use App\Services\TarjetaAbastecimientoService;
use App\Support\UnidadesAsignacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ActaEntregaController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));
        $unidad = trim((string) $request->get('unidad', ''));
        $actas = ActaEntrega::with(['vehicle', 'vehiculoCombustible', 'registradoPor'])
            ->when($query !== '', fn ($builder) => $builder->where(fn ($sub) => $sub
                ->where('folio', 'like', "%{$query}%")
                ->orWhere('numero_equipo', 'like', "%{$query}%")
                ->orWhere('veh_placa', 'like', "%{$query}%")
                ->orWhere('numero_instrumento', 'like', "%{$query}%")
                ->orWhere('recibe_nombre', 'like', "%{$query}%")
                ->orWhere('recibe_identidad', 'like', "%{$query}%")
                ->orWhere('unidad_asignacion', 'like', "%{$query}%")
                ->orWhereHas('vehicle', fn ($vehicle) => $vehicle->where('placa', 'like', "%{$query}%"))))
            ->when($unidad !== '', fn ($builder) => $builder->where('unidad_asignacion', $unidad))
            ->when($request->filled('estado'), fn ($builder) => $builder->where('estado', $request->string('estado')))
            ->latest('id')->paginate(15)->withQueryString();

        $totalVehiculosExcel = VehiculoCombustible::count();
        $unidades = UnidadesAsignacion::todas();

        return view('actas.index', compact('actas', 'query', 'unidad', 'unidades', 'totalVehiculosExcel'));
    }

    public function create(Request $request): View
    {
        $totalVehiculosExcel = VehiculoCombustible::count();
        $ultimaActualizacion = VehiculoCombustible::max('updated_at');
        $unidades = UnidadesAsignacion::todas();

        return view('actas.create', compact('totalVehiculosExcel', 'ultimaActualizacion', 'unidades'));
    }

    public function importarExcel(
        Request $request,
        ExcelVehiculosImporter $importer,
        AuditService $audit
    ): RedirectResponse|JsonResponse {
        $request->validate([
            'excel' => ['required', 'file', 'mimes:xlsx', 'max:20480'],
        ], [
            'excel.required' => 'Seleccione un archivo de Excel (.xlsx).',
            'excel.mimes' => 'El archivo debe estar en formato Excel (.xlsx).',
        ]);

        try {
            $resumen = $importer->importar($request->file('excel')->getRealPath());
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['excel' => $e->getMessage()]);
        }

        $totalBase = VehiculoCombustible::count();
        $mensaje = "DATA cargada correctamente: {$resumen['total']} vehículos procesados ({$resumen['nuevos']} nuevos, {$resumen['actualizados']} actualizados). Total en padrón: {$totalBase}.";

        $audit->record('actas.excel_importado', Auth::user(), [], $resumen + ['total_padron' => $totalBase]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $mensaje,
                'resumen' => $resumen,
                'total_padron' => $totalBase,
            ]);
        }

        return back()->with('status', $mensaje);
    }

    public function buscarVehiculo(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json(['resultados' => []]);
        }

        $exacto = VehiculoCombustible::where('equipo', $q)->first();
        $lista = $exacto
            ? collect([$exacto])
            : VehiculoCombustible::where(fn ($b) => $b
                ->where('equipo', 'like', "%{$q}%")
                ->orWhere('placa', 'like', "%{$q}%")
                ->orWhere('vin', 'like', "%{$q}%"))
                ->orderBy('equipo')
                ->limit(15)
                ->get();

        return response()->json([
            'resultados' => $lista->map(fn (VehiculoCombustible $v) => [
                'id' => $v->id,
                'equipo' => $v->equipo,
                'marca' => $v->marca,
                'modelo' => $v->modelo,
                'vin' => $v->vin,
                'motor' => $v->motor,
                'placa' => $v->placa,
                'tipo_combustible' => $v->tipo_combustible,
                'unidad' => $v->unidad,
                'unidad_catalogo' => UnidadesAsignacion::coincidir($v->unidad),
                'odometro_inicial' => $v->odometro_inicial,
            ])->values(),
        ]);
    }

    public function analizarTarjeta(Request $request, TarjetaAbastecimientoService $tarjetas): JsonResponse
    {
        $request->validate([
            'tarjeta' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:30720'],
        ]);

        try {
            $resultado = $tarjetas->analizarLote($request->file('tarjeta'));
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'No se pudo procesar la tarjeta: '.$e->getMessage()], 422);
        }

        $equipos = collect($resultado['tarjetas'])
            ->pluck('equipo')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $vehiculosPorEquipo = empty($equipos)
            ? collect()
            : VehiculoCombustible::whereIn('equipo', $equipos)->get()->keyBy('equipo');

        $encontradas = 0;
        $listaTarjetas = [];
        foreach ($resultado['tarjetas'] as $idx => $item) {
            $vehiculo = ! empty($item['equipo']) ? $vehiculosPorEquipo->get($item['equipo']) : null;
            if ($vehiculo) {
                $encontradas++;
            }

            $listaTarjetas[] = [
                'indice' => $idx + 1,
                'pagina' => $item['pagina'],
                'equipo' => $item['equipo'],
                'numero_instrumento' => $item['numero_instrumento'],
                'imagen_data_uri' => $item['imagen_jpeg']
                    ? 'data:image/jpeg;base64,'.base64_encode($item['imagen_jpeg'])
                    : null,
                'vehiculo' => $vehiculo ? [
                    'id' => $vehiculo->id,
                    'equipo' => $vehiculo->equipo,
                    'marca' => $vehiculo->marca,
                    'modelo' => $vehiculo->modelo,
                    'vin' => $vehiculo->vin,
                    'motor' => $vehiculo->motor,
                    'placa' => $vehiculo->placa,
                    'tipo_combustible' => $vehiculo->tipo_combustible,
                    'unidad' => $vehiculo->unidad,
                    'unidad_catalogo' => UnidadesAsignacion::coincidir($vehiculo->unidad),
                    'odometro_inicial' => $vehiculo->odometro_inicial,
                ] : null,
            ];
        }

        $advertencias = $resultado['advertencias'];
        $totalTarjetas = count($listaTarjetas);
        if ($totalTarjetas > 0 && $encontradas < $totalTarjetas) {
            $faltantes = $totalTarjetas - $encontradas;
            $advertencias[] = $totalTarjetas === 1
                ? 'El equipo no se encontró en la DATA de Excel cargada.'
                : "{$faltantes} de {$totalTarjetas} tarjetas no se encontraron en la DATA de Excel cargada.";
        }

        return response()->json([
            'ok' => true,
            'es_pdf' => $resultado['es_pdf'],
            'total_paginas' => $resultado['total_paginas'],
            'total_tarjetas' => $totalTarjetas,
            'encontradas_en_excel' => $encontradas,
            'tarjetas' => $listaTarjetas,
            'advertencias' => $advertencias,
        ]);
    }

    public function store(
        StoreActaRequest $request,
        DocumentSequenceService $sequences,
        TarjetaAbastecimientoService $tarjetas,
        ActaPdfService $pdfService,
        AuditService $audit
    ): RedirectResponse|JsonResponse {
        $data = $request->validated();

        // Evitar duplicados activos y proteger el orden del correlativo
        $duplicada = ActaEntrega::where('estado', 'registrada')
            ->where('numero_equipo', $data['numero_equipo'])
            ->where('numero_instrumento', $data['numero_instrumento'])
            ->first();

        if ($duplicada) {
            $msg = "La tarjeta {$data['numero_instrumento']} (Equipo {$data['numero_equipo']}) ya fue generada con el documento {$duplicada->folio}.";
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $msg], 422);
            }

            return back()->withInput()->withErrors(['numero_instrumento' => $msg]);
        }

        $folio = $sequences->nextFixed('acta-combustible', 'SEDS-GA-SIG-AEIAC-100', 9);
        $slug = preg_replace('/[^A-Za-z0-9_\-]/', '_', $folio);

        // 1. Archivo original e imagen frontal de la tarjeta
        $tarjetaPath = null;
        $tarjetaImagenPath = null;

        $tarjetaJpeg = $this->decodificarDataUri($data['tarjeta_imagen_base64'] ?? null);
        if ($request->hasFile('tarjeta_archivo') && ! $request->boolean('es_lote')) {
            $archivo = $request->file('tarjeta_archivo');
            $ext = strtolower($archivo->getClientOriginalExtension() ?: 'pdf');
            $tarjetaPath = "actas/tarjetas/{$slug}.{$ext}";
            Storage::disk('local')->put($tarjetaPath, file_get_contents($archivo->getRealPath()));
        }

        if ($tarjetaJpeg === null && $request->hasFile('tarjeta_archivo')) {
            try {
                $analisis = $tarjetas->analizar($request->file('tarjeta_archivo'));
                $tarjetaJpeg = $analisis['imagen_jpeg'];
            } catch (\Throwable) {
                $tarjetaJpeg = null;
            }
        }
        if ($tarjetaJpeg !== null) {
            $tarjetaImagenPath = "actas/imagenes/{$slug}_tarjeta.jpg";
            Storage::disk('local')->put($tarjetaImagenPath, $tarjetaJpeg);
        }

        // 2. Imagen frontal del DNI
        $dniImagenPath = null;
        $dniJpeg = $this->decodificarDataUri($data['dni_imagen_base64'] ?? null);
        if ($dniJpeg === null && $request->hasFile('dni_imagen')) {
            $bin = (string) file_get_contents($request->file('dni_imagen')->getRealPath());
            try {
                $dniJpeg = ImagenHelper::normalizarJpeg($bin);
            } catch (\Throwable) {
                $dniJpeg = $bin;
            }
        }
        if ($dniJpeg !== null) {
            $extImg = str_starts_with($dniJpeg, "\x89PNG") ? 'png' : 'jpg';
            $dniImagenPath = "actas/imagenes/{$slug}_dni.{$extImg}";
            Storage::disk('local')->put($dniImagenPath, $dniJpeg);
        }

        $vehiculoExcel = ! empty($data['vehiculo_combustible_id'])
            ? VehiculoCombustible::find($data['vehiculo_combustible_id'])
            : VehiculoCombustible::where('equipo', $data['numero_equipo'])->first();

        $acta = ActaEntrega::create([
            'folio' => $folio,
            'numero_equipo' => $data['numero_equipo'],
            'vehicle_id' => null,
            'vehiculo_combustible_id' => $vehiculoExcel?->id,
            'boleta_id' => null,
            'user_id' => Auth::id(),
            'entrega_nombre' => Auth::user()?->name ?? 'Sistema SIG',
            'recibe_nombre' => $data['recibe_nombre'],
            'recibe_identidad' => $data['recibe_identidad'],
            'recibe_email' => null,
            'fecha_entrega' => $data['fecha_entrega'] ?? today()->toDateString(),
            'observaciones' => $data['observaciones'] ?? null,
            'estado' => 'registrada',
            'veh_marca' => $data['veh_marca'],
            'veh_modelo' => $data['veh_modelo'],
            'veh_vin' => $data['veh_vin'],
            'veh_motor' => $data['veh_motor'] ?? null,
            'veh_placa' => $data['veh_placa'],
            'veh_tipo_combustible' => $data['veh_tipo_combustible'],
            'unidad_asignacion' => $data['unidad_asignacion'],
            'tipo_instrumento' => $data['tipo_instrumento'],
            'numero_instrumento' => $data['numero_instrumento'],
            'odometro_inicial' => $data['odometro_inicial'] ?? null,
            'tarjeta_path' => $tarjetaPath,
            'tarjeta_imagen_path' => $tarjetaImagenPath,
            'dni_imagen_path' => $dniImagenPath,
        ]);

        // Generación automática del PDF oficial (sin envío de correos)
        $pdfService->generarYGuardar($acta);

        $audit->record('acta.registrada', $acta, [], $acta->toArray());

        $mensaje = "Comprobante {$acta->folio} registrado y generado automáticamente en PDF.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'folio' => $acta->folio,
                'message' => $mensaje,
                'show_url' => route('actas.show', $acta),
                'pdf_url' => route('actas.pdf', $acta),
                'download_url' => route('actas.pdf', ['acta' => $acta, 'download' => 1]),
            ]);
        }

        return redirect()
            ->route('actas.show', $acta)
            ->with('status', $mensaje);
    }

    public function show(ActaEntrega $acta): View
    {
        $acta->load(['vehicle', 'vehiculoCombustible', 'registradoPor']);

        return view('actas.show', compact('acta'));
    }

    public function pdf(Request $request, ActaEntrega $acta, ActaPdfService $pdfService): Response
    {
        $binario = $pdfService->obtenerBinario($acta);
        $nombre = preg_replace('/[^A-Za-z0-9_\-]/', '_', $acta->folio).'.pdf';
        $disposicion = $request->boolean('download') ? 'attachment' : 'inline';

        return response($binario, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "{$disposicion}; filename=\"{$nombre}\"",
        ]);
    }

    public function imagen(ActaEntrega $acta, string $tipo): Response
    {
        $ruta = $tipo === 'tarjeta' ? $acta->tarjeta_imagen_path : $acta->dni_imagen_path;
        abort_if(! $ruta || ! Storage::disk('local')->exists($ruta), 404);

        $binario = (string) Storage::disk('local')->get($ruta);
        $mime = str_starts_with($binario, "\x89PNG") ? 'image/png' : 'image/jpeg';

        return response($binario, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function sendEmail(): RedirectResponse
    {
        return back()->with('status', 'El envío de actas por correo electrónico está deshabilitado por el momento.');
    }

    public function destroy(CancelDocumentRequest $request, ActaEntrega $acta, AuditService $audit): RedirectResponse
    {
        abort_if($acta->estado === 'anulada', 409, 'El acta ya se encuentra anulada.');
        $old = $acta->toArray();
        $acta->update([
            'estado' => 'anulada',
            'motivo_anulacion' => $request->validated('motivo_anulacion'),
            'anulada_por' => Auth::id(),
            'anulada_at' => now(),
        ]);
        $audit->record('acta.anulada', $acta, $old, $acta->fresh()->toArray());

        return redirect()->route('actas.index')->with('status', 'Acta anulada; se conservó el historial.');
    }

    private function decodificarDataUri(?string $dataUri): ?string
    {
        if (! $dataUri || ! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/s', trim($dataUri), $m)) {
            return null;
        }

        $binario = base64_decode($m[2], true);

        return ($binario !== false && strlen($binario) > 100) ? $binario : null;
    }
}
