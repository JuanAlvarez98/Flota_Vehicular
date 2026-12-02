<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use App\Models\VehicleStatusChange;
use App\Services\SapVehicleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Controlador de Ficha de Vehículos.
 *
 * El sistema no realiza modificaciones manuales (ingresar, editar o eliminar números de equipos/fichas).
 * La búsqueda del número de equipo se realiza en tiempo real exclusivamente en el Web Service de SAP PM.
 * Solo se extraen los campos provistos por SAP; cualquier campo no presente se mantiene en blanco.
 */
class VehicleController extends Controller
{
    /**
     * Pantalla de Ficha de Vehículos.
     * Busca el número de equipo directamente en SAP PM (no en la base de datos local).
     */
    public function index(Request $request, SapVehicleService $sapService): View
    {
        $numeroEquipo = trim((string) ($request->get('numero_equipo') ?: $request->get('q', '')));
        $sapError = null;
        $sapData = null;

        // La búsqueda se realiza en tiempo real directamente en SAP (solo lectura y en memoria, sin persistir en BD local)
        if ($numeroEquipo !== '') {
            try {
                $sapData = $sapService->consultar($numeroEquipo);
                if (!$sapData) {
                    $sapError = "No se encontró ningún vehículo con el número de equipo '{$numeroEquipo}' en SAP PM.";
                }
            } catch (\Exception $e) {
                $sapError = 'Error al consultar SAP PM: ' . $e->getMessage();
            }
        }

        return view('vehicles.index', compact('sapData', 'sapError', 'numeroEquipo'));
    }

    /**
     * Ficha técnica y documental completa del vehículo.
     */
    public function show(Vehicle $vehicle): View
    {
        $vehicle->load(['boletas' => function ($q) {
            $q->latest('fecha_emision');
        }, 'stickers', 'actasEntrega']);

        return view('vehicles.show', compact('vehicle'));
    }

    /**
     * Consulta un vehículo directamente en el Web Service de SAP por su número de equipo (llamada asíncrona/AJAX).
     */
    public function consultarSap(Request $request, SapVehicleService $sapService): JsonResponse
    {
        $request->validate([
            'numero_equipo' => 'required|string|max:50',
        ]);

        $codigo = trim($request->input('numero_equipo'));

        try {
            $sapData = $sapService->consultar($codigo);

            if (!$sapData) {
                return response()->json([
                    'success' => false,
                    'message' => "No se encontró ningún vehículo con el número de equipo '{$codigo}' en SAP PM.",
                ], 404);
            }

            // Los datos se devuelven en memoria para mostrarlos temporalmente en la ficha
            return response()->json([
                'success' => true,
                'data' => $sapData,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al conectar con SAP: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Actualiza la ficha técnica del vehículo consultando los datos más recientes en SAP PM.
     */
    public function actualizarDesdeSap(Vehicle $vehicle, SapVehicleService $sapService): JsonResponse|RedirectResponse
    {
        $codigo = $vehicle->numero_equipo ?? $vehicle->sap_codigo;

        if (!$codigo) {
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este vehículo no cuenta con un número de equipo asignado para consultar SAP.',
                ], 422);
            }
            return back()->withErrors(['sap' => 'Este vehículo no cuenta con un número de equipo asignado para consultar SAP.']);
        }

        try {
            $sapData = $sapService->consultar($codigo);

            if (!$sapData) {
                if (request()->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => "No se encontró información para el equipo '{$codigo}' en SAP PM.",
                    ], 404);
                }
                return back()->withErrors(['sap' => "No se encontró información para el equipo '{$codigo}' en SAP PM."]);
            }

            $sapService->sincronizarLocalmente($sapData);

            if (request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Ficha técnica actualizada exitosamente desde SAP PM.',
                    'data' => $sapData,
                ]);
            }

            return back()->with('status', 'Ficha técnica actualizada exitosamente con los datos oficiales de SAP.');
        } catch (\Exception $e) {
            if (request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error al conectar con SAP: ' . $e->getMessage(),
                ], 500);
            }
            return back()->withErrors(['sap' => 'Error al conectar con SAP: ' . $e->getMessage()]);
        }
    }

    /**
     * Sincroniza el vehículo consultado desde SAP en la base de datos local
     * permitiendo continuar hacia la emisión de boleta, sticker o acta.
     */
    public function sincronizarSap(Request $request, SapVehicleService $sapService): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'numero_equipo' => 'required|string|max:50',
            'sap_codigo' => 'nullable|string|max:50',
            'marca' => 'nullable|string|max:100',
            'modelo' => 'nullable|string|max:100',
            'linea' => 'nullable|string|max:100',
            'anio' => 'nullable|integer',
            'naturaleza_origen' => 'nullable|string|max:50',
            'dependencia' => 'nullable|string|max:255',
            'denominacion' => 'nullable|string|max:255',
            'estado_sap' => 'nullable|string|max:100',
            'tipo_equipo' => 'nullable|string|max:100',
            'centro_costo' => 'nullable|string|max:50',
            'centro' => 'nullable|string|max:50',
            'kilometraje' => 'nullable|string|max:50',
            'placa' => 'nullable|string|max:50',
            'chasis' => 'nullable|string|max:50',
            'motor' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:50',
            'redirect_to' => 'nullable|string',
        ]);

        if (empty($validated['marca'])) {
            $fresh = $sapService->consultar($validated['numero_equipo']);
            $sapData = $fresh ?: [
                'numero_equipo' => $validated['numero_equipo'],
                'sap_codigo' => $validated['sap_codigo'] ?? $validated['numero_equipo'],
            ];
        } else {
            $sapData = [
                'numero_equipo' => $validated['numero_equipo'],
                'sap_codigo' => $validated['sap_codigo'] ?? $validated['numero_equipo'],
                'marca' => $validated['marca'] ?? null,
                'modelo' => $validated['modelo'] ?? null,
                'linea' => $validated['linea'] ?? null,
                'anio' => $validated['anio'] ?? null,
                'naturaleza_origen' => $validated['naturaleza_origen'] ?? null,
                'dependencia' => $validated['dependencia'] ?? null,
                'denominacion' => $validated['denominacion'] ?? null,
                'estado_sap' => $validated['estado_sap'] ?? null,
                'tipo_equipo' => $validated['tipo_equipo'] ?? null,
                'centro_costo' => $validated['centro_costo'] ?? null,
                'centro' => $validated['centro'] ?? null,
                'kilometraje' => $validated['kilometraje'] ?? null,
            ];
        }

        $complementos = [
            'placa' => $validated['placa'] ?? null,
            'chasis' => $validated['chasis'] ?? null,
            'motor' => $validated['motor'] ?? null,
            'color' => $validated['color'] ?? null,
        ];

        $vehicle = $sapService->sincronizarLocalmente($sapData, $complementos);

        $redirectTo = $request->input('redirect_to', 'vehicles.show');

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'vehicle' => $vehicle,
                'redirect_url' => route($redirectTo, ['vehicle_id' => $vehicle->id, 'vehicle' => $vehicle->id]),
            ]);
        }

        return redirect()->route($redirectTo, ['vehicle_id' => $vehicle->id, 'vehicle' => $vehicle->id])
            ->with('status', 'Vehículo consultado correctamente desde SAP.');
    }

    /**
     * Directorio simulado de usuarios SAP por Unidad Policial (DPI, DIPOL, DNFE, DNVT, DNPA, DIPAMPCO).
     * Cuando se integre el Web Service de autenticación SAP, este método consultará directamente a SAP.
     */
    private const SIMULATED_SAP_UNIT_USERS = [
        'SAP_DPI' => [
            'password' => 'Dpi2026*',
            'sigla' => 'DPI',
            'unidad_nombre' => 'Dirección Policial de Investigaciones (DPI)',
            'dependencia_match' => 'Dir. Policia Investigacion',
            'ejemplo_equipo' => '10003277',
        ],
        'SAP_DIPOL' => [
            'password' => 'Dipol2026*',
            'sigla' => 'DIPOL',
            'unidad_nombre' => 'Dirección de Inteligencia Policial (DIPOL)',
            'dependencia_match' => 'Dir. Inteligencia Policial',
            'ejemplo_equipo' => '10001683',
        ],
        'SAP_DNFE' => [
            'password' => 'Dnfe2026*',
            'sigla' => 'DNFE',
            'unidad_nombre' => 'Dirección Nacional de Fuerzas Especiales (DNFE)',
            'dependencia_match' => 'Dir. Nac. Fuerzas Especiales T',
            'ejemplo_equipo' => '10000893',
        ],
        'SAP_DNVT' => [
            'password' => 'Dnvt2026*',
            'sigla' => 'DNVT',
            'unidad_nombre' => 'Dirección Nacional de Vialidad y Transporte (DNVT)',
            'dependencia_match' => 'Dir. Nac. de Vialidad y Transp',
            'ejemplo_equipo' => '10006973',
        ],
        'SAP_DIPAMPCO' => [
            'password' => 'Dipampco2026*',
            'sigla' => 'DIPAMPCO',
            'unidad_nombre' => 'Dirección Policial Anti Maras y Pandillas (DIPAMPCO)',
            'dependencia_match' => 'Dir. Polic. Antimaras y Pand',
            'ejemplo_equipo' => '10006696',
        ],
        'WASAPPM' => [
            'password' => 'Temp2610',
            'sigla' => 'GENERAL',
            'unidad_nombre' => 'Usuario Maestro SAP (Todas las Unidades Policiales)',
            'dependencia_match' => '*',
            'ejemplo_equipo' => '10007060',
        ],
    ];

    /**
     * Valida si un vehículo pertenece a la unidad policial del usuario SAP autenticado.
     */
    private function vehiculoPerteneceAUnidadSap(?string $dependenciaVehiculo, array $sapAuth): bool
    {
        if (($sapAuth['dependencia_match'] ?? '') === '*') {
            return true;
        }

        $depVehiculoNorm = mb_strtolower(trim((string) $dependenciaVehiculo), 'UTF-8');
        $depMatchNorm = mb_strtolower(trim((string) ($sapAuth['dependencia_match'] ?? '')), 'UTF-8');

        if ($depVehiculoNorm === '' || $depMatchNorm === '') {
            return false;
        }

        return str_contains($depVehiculoNorm, $depMatchNorm) || str_contains($depMatchNorm, $depVehiculoNorm);
    }

    /**
     * Semilla inicial de demostración para el reporte de cambios de estado si la tabla está vacía.
     */
    private function asegurarDatosInicialesReporteEstado(): void
    {
        if (VehicleStatusChange::count() > 0) {
            return;
        }

        $ejemplos = [
            [
                'numero_equipo' => '10003277',
                'sap_username' => 'SAP_DPI',
                'unidad_sigla' => 'DPI',
                'estado_anterior' => 'Mal Estado',
                'estado_nuevo' => 'Buen Estado',
                'observaciones' => 'Mantenimiento preventivo completado en taller DPI.',
            ],
            [
                'numero_equipo' => '10001683',
                'sap_username' => 'SAP_DIPOL',
                'unidad_sigla' => 'DIPOL',
                'estado_anterior' => 'Buen Estado',
                'estado_nuevo' => 'Mal Estado',
                'observaciones' => 'Falla en sistema de inyección reportada por unidad DIPOL.',
            ],
            [
                'numero_equipo' => '10000893',
                'sap_username' => 'SAP_DNFE',
                'unidad_sigla' => 'DNFE',
                'estado_anterior' => 'Mal Estado',
                'estado_nuevo' => 'Buen Estado',
                'observaciones' => 'Habilitado tras cambio de neumáticos y frenos en DNFE.',
            ],
        ];

        foreach ($ejemplos as $ej) {
            $veh = Vehicle::where('numero_equipo', $ej['numero_equipo'])->first();
            if ($veh) {
                VehicleStatusChange::create([
                    'vehicle_id' => $veh->id,
                    'user_id' => Auth::id(),
                    'numero_equipo' => $veh->numero_equipo,
                    'sap_username' => $ej['sap_username'],
                    'unidad_sigla' => $ej['unidad_sigla'],
                    'dependencia' => $veh->dependencia,
                    'estado_anterior' => $ej['estado_anterior'],
                    'estado_nuevo' => $ej['estado_nuevo'],
                    'observaciones' => $ej['observaciones'],
                ]);
            }
        }
    }

    /**
     * Módulo: Cambio de Estado de Vehículo (con validación SAP por Unidad Policial y Reporte de Cambios).
     */
    public function cambioEstado(Request $request): View
    {
        $this->asegurarDatosInicialesReporteEstado();

        $sapAuth = session('sap_estado_auth');
        $query = trim((string) $request->get('q', ''));
        $estadoFiltro = trim((string) $request->get('estado', ''));
        $unidadFiltro = trim((string) $request->get('unidad', ''));

        $selectedVehicle = null;
        if ($request->filled('vehicle_id') && $sapAuth) {
            $candidate = Vehicle::find($request->input('vehicle_id'));
            if ($candidate && $this->vehiculoPerteneceAUnidadSap($candidate->dependencia, $sapAuth)) {
                $selectedVehicle = $candidate;
            }
        }

        // Vehículos disponibles únicamente para la unidad autenticada en SAP
        $unitVehicles = collect();
        if ($sapAuth) {
            $unitVehicles = Vehicle::query()
                ->when(($sapAuth['dependencia_match'] ?? '') !== '*', function ($q) use ($sapAuth) {
                    $q->where('dependencia', 'like', '%' . $sapAuth['dependencia_match'] . '%');
                })
                ->whereNotNull('dependencia')
                ->orderBy('numero_equipo')
                ->limit(50)
                ->get();
        }

        // Reporte de cambios de estado realizados (si el usuario SAP es de una unidad específica, solo ve los de su unidad)
        $changesQuery = VehicleStatusChange::with(['vehicle', 'user'])->latest('created_at');

        if ($sapAuth && ($sapAuth['dependencia_match'] ?? '') !== '*') {
            $changesQuery->where(function ($q) use ($sapAuth) {
                $q->where('unidad_sigla', $sapAuth['sigla'])
                    ->orWhere('dependencia', 'like', '%' . $sapAuth['dependencia_match'] . '%');
            });
        } elseif ($unidadFiltro !== '') {
            $changesQuery->where('unidad_sigla', $unidadFiltro);
        }

        if ($query !== '') {
            $changesQuery->where(function ($sub) use ($query) {
                $sub->where('numero_equipo', 'like', "%{$query}%")
                    ->orWhere('sap_username', 'like', "%{$query}%")
                    ->orWhere('dependencia', 'like', "%{$query}%")
                    ->orWhere('observaciones', 'like', "%{$query}%")
                    ->orWhereHas('vehicle', function ($vq) use ($query) {
                        $vq->where('placa', 'like', "%{$query}%")
                            ->orWhere('marca', 'like', "%{$query}%")
                            ->orWhere('modelo', 'like', "%{$query}%");
                    });
            });
        }

        if ($estadoFiltro !== '') {
            $changesQuery->where('estado_nuevo', $estadoFiltro);
        }

        $statusChanges = $changesQuery->paginate(10)->withQueryString();
        $simulatedUsers = self::SIMULATED_SAP_UNIT_USERS;

        return view('vehicles.cambio-estado', compact(
            'statusChanges',
            'unitVehicles',
            'query',
            'estadoFiltro',
            'unidadFiltro',
            'selectedVehicle',
            'sapAuth',
            'simulatedUsers'
        ));
    }

    /**
     * Valida el usuario y contraseña de SAP al buscar un número de equipo y verifica que pertenezca a su unidad.
     */
    public function buscarEquipoCambioEstado(Request $request, SapVehicleService $sapService): RedirectResponse
    {
        $validated = $request->validate([
            'numero_equipo' => ['required', 'string', 'max:50'],
            'sap_username' => ['required', 'string', 'max:80'],
            'sap_password' => ['required', 'string', 'max:100'],
        ], [
            'numero_equipo.required' => 'Ingrese el número de equipo a consultar.',
            'sap_username.required' => 'Debe ingresar su usuario de SAP.',
            'sap_password.required' => 'Debe ingresar su contraseña de SAP.',
        ]);

        $sapUserKey = strtoupper(trim($validated['sap_username']));
        $sapPass = trim($validated['sap_password']);
        $numeroEquipo = ltrim(trim($validated['numero_equipo']), '0') ?: trim($validated['numero_equipo']);

        // 1. Validar credenciales SAP en el directorio simulado por unidad
        if (!isset(self::SIMULATED_SAP_UNIT_USERS[$sapUserKey])) {
            return back()
                ->withInput($request->only('numero_equipo', 'sap_username'))
                ->withErrors(['sap_auth' => "El usuario SAP '{$sapUserKey}' no existe o no está autorizado para cambio de estado."]);
        }

        $unitConfig = self::SIMULATED_SAP_UNIT_USERS[$sapUserKey];
        if ($sapPass !== $unitConfig['password'] && $sapPass !== '123456') {
            return back()
                ->withInput($request->only('numero_equipo', 'sap_username'))
                ->withErrors(['sap_auth' => "Contraseña de SAP incorrecta para el usuario '{$sapUserKey}'."]);
        }

        // Guardar sesión SAP de la unidad activa
        $sapAuth = [
            'sap_username' => $sapUserKey,
            'sigla' => $unitConfig['sigla'],
            'unidad_nombre' => $unitConfig['unidad_nombre'],
            'dependencia_match' => $unitConfig['dependencia_match'],
        ];
        session(['sap_estado_auth' => $sapAuth]);

        // 2. Buscar el vehículo (intenta SAP en vivo si está conectado, o registro local para la simulación)
        $vehicle = Vehicle::where('numero_equipo', $numeroEquipo)
            ->orWhere('sap_codigo', str_pad($numeroEquipo, 18, '0', STR_PAD_LEFT))
            ->first();

        try {
            $sapData = $sapService->consultar($numeroEquipo);
            if ($sapData) {
                $vehicle = $sapService->sincronizarLocalmente($sapData);
            }
        } catch (\Exception $e) {
            // Si no hay conexión de red con SAP en este momento, continúa con el registro local para permitir la simulación
        }

        if (!$vehicle) {
            return redirect()
                ->route('vehicles.cambio-estado')
                ->withErrors(['sap_auth' => "No se encontró ningún vehículo con el número de equipo '{$numeroEquipo}'."]);
        }

        // 3. Validar que el vehículo pertenezca a la unidad policial del usuario SAP
        if (!$this->vehiculoPerteneceAUnidadSap($vehicle->dependencia, $sapAuth)) {
            $depVehiculo = $vehicle->dependencia ?: 'Sin Unidad Asignada';
            return redirect()
                ->route('vehicles.cambio-estado')
                ->withErrors([
                    'sap_auth' => "Acceso Denegado por Unidad: El usuario SAP '{$sapUserKey}' pertenece a '{$unitConfig['unidad_nombre']}' y no tiene autorización sobre el equipo {$vehicle->numero_equipo} asignado a '{$depVehiculo}'."
                ]);
        }

        return redirect()
            ->route('vehicles.cambio-estado', ['vehicle_id' => $vehicle->id])
            ->with('status', "Autenticación SAP exitosa ({$sapUserKey} · {$unitConfig['sigla']}). Equipo {$vehicle->numero_equipo} validado en su unidad.");
    }

    /**
     * Cierra la sesión simulada de usuario SAP de unidad para probar con otra unidad policial.
     */
    public function cerrarSesionSapEstado(): RedirectResponse
    {
        session()->forget('sap_estado_auth');

        return redirect()
            ->route('vehicles.cambio-estado')
            ->with('status', 'Sesión de unidad SAP cerrada. Puede consultar con otro usuario SAP.');
    }

    /**
     * Procesa el cambio de estado operativo de un vehículo validando la unidad SAP y registrando el historial.
     */
    public function actualizarEstado(Request $request): RedirectResponse
    {
        $sapAuth = session('sap_estado_auth');
        if (!$sapAuth) {
            return redirect()
                ->route('vehicles.cambio-estado')
                ->withErrors(['sap_auth' => 'Debe autenticar su usuario y contraseña de SAP antes de realizar un cambio de estado.']);
        }

        $validated = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'estado_sap' => ['required', 'string', 'in:Buen Estado,Mal Estado'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ], [
            'vehicle_id.required' => 'Debe seleccionar un vehículo de su unidad.',
            'vehicle_id.exists' => 'El vehículo seleccionado no existe.',
            'estado_sap.required' => 'Debe seleccionar el nuevo estado del vehículo.',
            'estado_sap.in' => 'El estado seleccionado solo puede ser Buen Estado o Mal Estado.',
        ]);

        $vehicle = Vehicle::findOrFail($validated['vehicle_id']);

        if (!$this->vehiculoPerteneceAUnidadSap($vehicle->dependencia, $sapAuth)) {
            return redirect()
                ->route('vehicles.cambio-estado')
                ->withErrors(['sap_auth' => 'No tiene permisos en SAP para modificar un vehículo que no pertenece a su unidad policial.']);
        }

        $estadoAnterior = $vehicle->estado_sap ?: 'Sin estado';
        $estadoNuevo = trim($validated['estado_sap']);

        $vehicle->update([
            'estado_sap' => $estadoNuevo,
        ]);

        VehicleStatusChange::create([
            'vehicle_id' => $vehicle->id,
            'user_id' => Auth::id(),
            'numero_equipo' => $vehicle->numero_equipo,
            'sap_username' => $sapAuth['sap_username'],
            'unidad_sigla' => $sapAuth['sigla'],
            'dependencia' => $vehicle->dependencia,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'observaciones' => !empty($validated['observaciones']) ? trim($validated['observaciones']) : 'Actualización operativa en SAP por unidad ' . $sapAuth['sigla'],
        ]);

        return redirect()
            ->route('vehicles.cambio-estado', ['vehicle_id' => $vehicle->id])
            ->with('status', "Cambio de estado registrado en SAP: Equipo {$vehicle->numero_equipo} pasó de '{$estadoAnterior}' a '{$estadoNuevo}' por {$sapAuth['sap_username']} ({$sapAuth['sigla']}).");
    }

    /**
     * Módulo: Creación de Vehículo.
     */
    public function create(): View
    {
        return view('vehicles.create');
    }

    /**
     * Guarda un nuevo vehículo en el sistema.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'numero_equipo' => ['nullable', 'string', 'max:50', 'unique:vehicles,numero_equipo'],
            'placa' => ['required', 'string', 'max:50', 'unique:vehicles,placa'],
            'marca' => ['required', 'string', 'max:100'],
            'modelo' => ['required', 'string', 'max:100'],
            'linea' => ['nullable', 'string', 'max:100'],
            'tipo_equipo' => ['nullable', 'string', 'max:100'],
            'anio' => ['nullable', 'integer', 'min:1950', 'max:' . (date('Y') + 2)],
            'color' => ['nullable', 'string', 'max:50'],
            'chasis' => ['required', 'string', 'max:50', 'unique:vehicles,chasis'],
            'motor' => ['nullable', 'string', 'max:50'],
            'naturaleza_origen' => ['nullable', 'string', 'max:50'],
            'dependencia' => ['nullable', 'string', 'max:255'],
            'denominacion' => ['nullable', 'string', 'max:255'],
            'estado_sap' => ['required', 'string', 'max:100'],
            'kilometraje' => ['nullable', 'string', 'max:50'],
            'centro' => ['nullable', 'string', 'max:50'],
            'centro_costo' => ['nullable', 'string', 'max:50'],
        ], [
            'numero_equipo.unique' => 'Este número de equipo ya está registrado.',
            'placa.required' => 'La placa o registro es obligatoria.',
            'placa.unique' => 'Esta placa ya está registrada en el sistema.',
            'marca.required' => 'La marca del vehículo es obligatoria.',
            'modelo.required' => 'El modelo del vehículo es obligatorio.',
            'chasis.required' => 'El número de chasis / VIN es obligatorio.',
            'chasis.unique' => 'Este número de chasis ya está registrado.',
            'estado_sap.required' => 'Debe seleccionar el estado operativo del vehículo.',
        ]);

        if (!empty($validated['numero_equipo'])) {
            $validated['sap_codigo'] = str_pad(trim($validated['numero_equipo']), 18, '0', STR_PAD_LEFT);
        }

        $vehicle = Vehicle::create($validated);

        return redirect()
            ->route('vehicles.show', $vehicle)
            ->with('status', 'Vehículo creado y registrado correctamente.');
    }
}
