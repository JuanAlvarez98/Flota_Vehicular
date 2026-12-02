<?php $__env->startSection('title', 'Cambio de Estado por Unidad SAP · Flota Vehicular'); ?>

<?php $__env->startSection('styles'); ?>
<style>
    .sap-auth-search-card {
        background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        border: 1.5px solid #bfdbfe;
        border-radius: 16px;
        padding: 24px 26px;
        box-shadow: 0 4px 16px rgba(30, 58, 138, 0.06);
        margin-bottom: 24px;
    }

    .sim-helper-box {
        background: #ffffff;
        border: 1.5px dashed #93c5fd;
        border-radius: 12px;
        padding: 14px 18px;
        margin-top: 16px;
    }

    .sim-unit-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
        gap: 10px;
        margin-top: 10px;
    }

    .sim-unit-chip {
        background: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        padding: 10px 12px;
        cursor: pointer;
        text-align: left;
        transition: all 0.18s ease;
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .sim-unit-chip:hover {
        background: #eff6ff;
        border-color: #3b82f6;
        transform: translateY(-1px);
    }

    .status-option-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 14px;
        margin-top: 10px;
    }

    .status-radio-card {
        border: 2px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        cursor: pointer;
        display: flex;
        align-items: flex-start;
        gap: 12px;
        transition: all 0.2s ease;
        background: #ffffff;
    }

    .status-radio-card:hover {
        border-color: #cbd5e1;
        transform: translateY(-1px);
    }

    .status-radio-card.card-verde.active {
        border-color: #16a34a;
        background: #f0fdf4;
        box-shadow: 0 4px 12px rgba(22, 163, 74, 0.12);
    }

    .status-radio-card.card-rojo.active {
        border-color: #ef4444;
        background: #fef2f2;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.12);
    }

    .placa-pill {
        font-family: monospace;
        font-size: 12.5px;
        font-weight: 700;
        background-color: #eff6ff;
        color: #1e3a8a;
        padding: 3px 8px;
        border-radius: 5px;
        border: 1px solid #bfdbfe;
        display: inline-block;
    }

    .unidad-pill {
        font-size: 11.5px;
        font-weight: 700;
        background-color: #f0fdfa;
        color: #0f766e;
        padding: 3px 9px;
        border-radius: 6px;
        border: 1px solid #99f6e4;
        display: inline-block;
    }

    .filter-bar {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }

    /* Modal de Credenciales SAP */
    .sap-modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(4px);
        z-index: 1200;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }

    .sap-modal-backdrop.open {
        display: flex;
    }

    .sap-modal-card {
        background: #ffffff;
        border-radius: 16px;
        max-width: 460px;
        width: 100%;
        box-shadow: 0 20px 40px rgba(15, 23, 42, 0.25);
        border: 1px solid #cbd5e1;
        overflow: hidden;
        animation: alertFadeIn 0.2s ease;
    }

    .sap-modal-header {
        background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
        color: #ffffff;
        padding: 18px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <section class="welcome-section">
        <div>
            <h2 class="welcome-title">Cambio de Estado de Vehículo por Unidad Policial</h2>
            <p class="welcome-subtitle">
                Búsqueda de equipo con validación de credenciales SAP por unidad (DPI, DIPOL, DNFE, DNVT) y reporte de cambios realizados.
            </p>
        </div>

        <?php if($sapAuth): ?>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <span class="badge" style="background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 8px 14px; font-size: 12.5px;">
                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #10b981;"></span>
                    Sesión SAP Activa: <strong><?php echo e($sapAuth['sap_username']); ?></strong> (<?php echo e($sapAuth['sigla']); ?>)
                </span>
                <form method="POST" action="<?php echo e(route('vehicles.cambio-estado.logout-sap')); ?>" style="margin: 0;">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn-secondary" style="padding: 7px 13px; font-size: 12px;">
                        Cambiar Usuario SAP
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </section>

    <?php if(session('status')): ?>
        <div class="alert alert-success">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 20px; height: 20px; flex-shrink: 0;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span><?php echo e(session('status')); ?></span>
        </div>
    <?php endif; ?>

    <?php if($errors->any()): ?>
        <div class="alert alert-error">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 20px; height: 20px; flex-shrink: 0;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span><?php echo e($errors->first()); ?></span>
        </div>
    <?php endif; ?>

    
    <div class="sap-auth-search-card">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span style="background: #1e3a8a; color: #ffffff; font-size: 11.5px; font-weight: 800; padding: 4px 10px; border-radius: 6px; letter-spacing: 0.5px;">SAP PM</span>
                <strong style="color: #1e3a8a; font-size: 16px;">Buscar Número de Equipo para Cambio de Estado</strong>
            </div>
            <span style="font-size: 12.5px; color: #475569; font-weight: 600;">
                Requiere Usuario y Contraseña SAP de la Unidad Policial asignada
            </span>
        </div>

        <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <div style="position: relative; flex: 1; min-width: 260px;">
                <input
                    type="text"
                    id="input_numero_equipo_sap"
                    value="<?php echo e(old('numero_equipo', $selectedVehicle?->numero_equipo)); ?>"
                    class="form-control"
                    placeholder="Ingrese el Número de Equipo SAP (ej. 10003277, 10001683, 10000893)..."
                    style="padding: 12px 16px; font-size: 14.5px; font-weight: 600;"
                    onkeydown="if(event.key === 'Enter'){ event.preventDefault(); abrirModalCredencialesSap(); }">
            </div>
            <button type="button" onclick="abrirModalCredencialesSap()" class="btn-primary" style="padding: 12px 22px; font-size: 14px; font-weight: 700;">
                <svg width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span>Buscar y Validar con Usuario SAP</span>
            </button>
        </div>

        
        <div class="sim-helper-box">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                <span style="font-size: 12.5px; font-weight: 700; color: #1e40af;">
                    ⚡ Simulador de Usuarios SAP por Unidad Policial (Haga clic en una unidad para cargar sus credenciales y equipo de prueba):
                </span>
                <span style="font-size: 11.5px; color: #64748b;">
                    Cada usuario SAP solo puede ver y modificar vehículos de su propia unidad
                </span>
            </div>

            <div class="sim-unit-grid">
                <?php $__currentLoopData = $simulatedUsers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $username => $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <button type="button" class="sim-unit-chip" onclick="cargarSimulacionUnidad('<?php echo e($username); ?>', '<?php echo e($u['password']); ?>', '<?php echo e($u['ejemplo_equipo']); ?>', '<?php echo e($u['unidad_nombre']); ?>')">
                        <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                            <strong style="font-size: 12.5px; color: #1e3a8a;"><?php echo e($u['sigla']); ?> · <?php echo e($username); ?></strong>
                            <span style="font-family: monospace; font-size: 11px; background: #dbeafe; color: #1e40af; padding: 1px 6px; border-radius: 4px;">
                                Eq. <?php echo e($u['ejemplo_equipo']); ?>

                            </span>
                        </div>
                        <span style="font-size: 11.5px; color: #475569;"><?php echo e($u['unidad_nombre']); ?></span>
                        <span style="font-size: 11px; color: #64748b; font-family: monospace;">Clave: <?php echo e($u['password']); ?></span>
                    </button>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    </div>

    
    <?php if($sapAuth && $selectedVehicle): ?>
        <div class="form-card" style="margin-top: 0; margin-bottom: 24px; border: 2px solid #3b82f6;">
            <div class="form-header" style="background: linear-gradient(135deg, #eff6ff 0%, #f8fafc 100%);">
                <div>
                    <span class="form-title">Actualizar Estado Operativo · Unidad Autorizada: <?php echo e($sapAuth['unidad_nombre']); ?></span>
                    <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                        Equipo consultado y validado para la unidad <strong><?php echo e($sapAuth['sigla']); ?></strong> con el usuario <strong><?php echo e($sapAuth['sap_username']); ?></strong>.
                    </div>
                </div>
                <span class="badge badge-primary" style="font-size: 13px; padding: 6px 12px;">
                    Equipo Validado: <?php echo e($selectedVehicle->numero_equipo ?? $selectedVehicle->placa); ?>

                </span>
            </div>

            <form method="POST" action="<?php echo e(route('vehicles.cambio-estado.update')); ?>" style="padding: 24px;">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="vehicle_id" value="<?php echo e($selectedVehicle->id); ?>">

                <div style="background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px 18px; margin-bottom: 18px; display: flex; flex-wrap: wrap; gap: 18px; align-items: center; justify-content: space-between;">
                    <div>
                        <div style="font-size: 12px; color: #64748b; text-transform: uppercase; font-weight: 700;">Vehículo Consultado</div>
                        <div style="font-size: 16px; font-weight: 800; color: #0f172a; margin-top: 2px;">
                            Equipo <?php echo e($selectedVehicle->numero_equipo); ?> — <?php echo e($selectedVehicle->marca); ?> <?php echo e($selectedVehicle->modelo); ?> <?php echo e($selectedVehicle->anio ? '(' . $selectedVehicle->anio . ')' : ''); ?>

                        </div>
                        <div style="font-size: 13px; color: #334155; margin-top: 2px;">
                            Unidad Policial: <strong><?php echo e($selectedVehicle->dependencia); ?></strong>
                        </div>
                    </div>
                    <div>
                        <span style="font-size: 12px; color: #64748b; display: block; text-align: right;">Estado Actual en SAP</span>
                        <span class="badge <?php echo e(str_contains(mb_strtolower((string)$selectedVehicle->estado_sap), 'mal estado') ? 'badge-danger' : 'badge-success'); ?>" style="font-size: 13px; padding: 6px 12px; margin-top: 4px;">
                            <?php echo e($selectedVehicle->estado_sap ?? 'Sin definir'); ?>

                        </span>
                    </div>
                </div>

                <?php
                    $currentStatus = old('estado_sap', $selectedVehicle?->estado_sap ?? 'Buen Estado');
                ?>

                <div class="form-group">
                    <label class="form-label">Seleccione el Nuevo Estado Operativo *</label>
                    <div class="status-option-grid">
                        <label class="status-radio-card card-verde <?php echo e(str_contains(mb_strtolower($currentStatus), 'buen estado') || str_contains(mb_strtolower($currentStatus), 'disponible') ? 'active' : ''); ?>" onclick="seleccionarTarjetaEstado(this)">
                            <input type="radio" name="estado_sap" value="Buen Estado" <?php if(str_contains(mb_strtolower($currentStatus), 'buen estado') || str_contains(mb_strtolower($currentStatus), 'disponible')): echo 'checked'; endif; ?> required style="margin-top: 3px; accent-color: #16a34a;">
                            <div>
                                <div style="font-weight: 700; color: #166534; font-size: 14px;">Buen Estado</div>
                                <div style="font-size: 12px; color: #15803d; margin-top: 2px;">Vehículo operativo y disponible para circulación en <?php echo e($sapAuth['sigla']); ?>.</div>
                            </div>
                        </label>

                        <label class="status-radio-card card-rojo <?php echo e(str_contains(mb_strtolower($currentStatus), 'mal estado') ? 'active' : ''); ?>" onclick="seleccionarTarjetaEstado(this)">
                            <input type="radio" name="estado_sap" value="Mal Estado" <?php if(str_contains(mb_strtolower($currentStatus), 'mal estado')): echo 'checked'; endif; ?> style="margin-top: 3px; accent-color: #dc2626;">
                            <div>
                                <div style="font-weight: 700; color: #991b1b; font-size: 14px;">Mal Estado</div>
                                <div style="font-size: 12px; color: #b91c1c; margin-top: 2px;">Vehículo inoperativo, averiado o fuera de servicio.</div>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label for="observaciones" class="form-label">Motivo / Observación del Cambio de Estado</label>
                    <input type="text" id="observaciones" name="observaciones" value="<?php echo e(old('observaciones')); ?>" class="form-control" maxlength="500" placeholder="Ej. Ingreso a taller por mantenimiento correctivo / Unidad reparada y habilitada...">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 22px; border-top: 1px solid var(--border-color); padding-top: 18px;">
                    <button type="submit" class="btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>Guardar Cambio de Estado</span>
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    
    <div class="table-card" style="margin-top: 0;">
        <div class="table-header" style="flex-wrap: wrap; gap: 12px;">
            <div>
                <span class="table-title">Reporte de Cambios de Estado Realizados</span>
                <div style="font-size: 12.5px; color: var(--text-muted); margin-top: 2px;">
                    <?php if($sapAuth && ($sapAuth['dependencia_match'] ?? '') !== '*'): ?>
                        Historial de cambios ejecutados por los operadores de la unidad <strong><?php echo e($sapAuth['unidad_nombre']); ?></strong>
                    <?php else: ?>
                        Bitácora general de cambios de estado realizados por los usuarios SAP/SIG de cada unidad policial
                    <?php endif; ?>
                </div>
            </div>

            <form method="GET" action="<?php echo e(route('vehicles.cambio-estado')); ?>" class="filter-bar">
                <input type="text" name="q" value="<?php echo e($query); ?>" class="form-control" placeholder="Buscar por equipo, usuario SAP, placa..." style="width: 230px; padding: 8px 12px; font-size: 13px;">

                <?php if(!$sapAuth || ($sapAuth['dependencia_match'] ?? '') === '*'): ?>
                    <select name="unidad" class="form-control" style="width: 150px; padding: 8px 12px; font-size: 13px;">
                        <option value="">Todas las unidades</option>
                        <option value="DPI" <?php if($unidadFiltro === 'DPI'): echo 'selected'; endif; ?>>DPI</option>
                        <option value="DIPOL" <?php if($unidadFiltro === 'DIPOL'): echo 'selected'; endif; ?>>DIPOL</option>
                        <option value="DNFE" <?php if($unidadFiltro === 'DNFE'): echo 'selected'; endif; ?>>DNFE</option>
                        <option value="DNVT" <?php if($unidadFiltro === 'DNVT'): echo 'selected'; endif; ?>>DNVT</option>
                        <option value="DIPAMPCO" <?php if($unidadFiltro === 'DIPAMPCO'): echo 'selected'; endif; ?>>DIPAMPCO</option>
                    </select>
                <?php endif; ?>

                <select name="estado" class="form-control" style="width: 155px; padding: 8px 12px; font-size: 13px;">
                    <option value="">Todos los estados</option>
                    <option value="Buen Estado" <?php if($estadoFiltro === 'Buen Estado'): echo 'selected'; endif; ?>>Buen Estado</option>
                    <option value="Mal Estado" <?php if($estadoFiltro === 'Mal Estado'): echo 'selected'; endif; ?>>Mal Estado</option>
                </select>

                <button type="submit" class="btn-primary" style="padding: 8px 16px; font-size: 13px;">Filtrar</button>
                <?php if($query !== '' || $estadoFiltro !== '' || $unidadFiltro !== ''): ?>
                    <a href="<?php echo e(route('vehicles.cambio-estado')); ?>" class="btn-secondary" style="padding: 8px 14px; font-size: 13px;">Limpiar</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th style="width: 13%;">Fecha / Hora</th>
                        <th style="width: 11%;">No. Equipo</th>
                        <th style="width: 19%;">Vehículo</th>
                        <th style="width: 18%;">Unidad / Dependencia</th>
                        <th style="width: 14%;">Usuario SAP / SIG</th>
                        <th style="width: 17%;">Cambio Realizado</th>
                        <th style="width: 8%; text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $statusChanges; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $change): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $estAnt = mb_strtolower((string) $change->estado_anterior);
                            $estNue = mb_strtolower((string) $change->estado_nuevo);
                        ?>
                        <tr>
                            <td>
                                <span style="font-size: 13px; font-weight: 600; color: var(--text-main); display: block;">
                                    <?php echo e($change->created_at->format('d/m/Y')); ?>

                                </span>
                                <span style="font-size: 11.5px; color: var(--text-muted);">
                                    <?php echo e($change->created_at->format('H:i:s')); ?>

                                </span>
                            </td>
                            <td>
                                <strong style="font-family: monospace; font-size: 14px; color: var(--primary);">
                                    <?php echo e($change->numero_equipo ?? $change->vehicle?->numero_equipo ?? '—'); ?>

                                </strong>
                            </td>
                            <td>
                                <strong><?php echo e($change->vehicle?->marca); ?> <?php echo e($change->vehicle?->modelo); ?></strong>
                                <?php if($change->vehicle?->anio): ?>
                                    <span style="color: var(--text-muted); font-size: 12px;">(<?php echo e($change->vehicle->anio); ?>)</span>
                                <?php endif; ?>
                                <div style="margin-top: 3px;">
                                    <span class="placa-pill"><?php echo e($change->vehicle?->placa ?: 'S/P'); ?></span>
                                </div>
                            </td>
                            <td>
                                <?php if($change->unidad_sigla): ?>
                                    <span class="unidad-pill"><?php echo e($change->unidad_sigla); ?></span>
                                <?php endif; ?>
                                <div style="font-size: 12px; color: var(--text-secondary); margin-top: 3px;">
                                    <?php echo e($change->dependencia ?? $change->vehicle?->dependencia ?? '—'); ?>

                                </div>
                            </td>
                            <td>
                                <span style="font-family: monospace; font-size: 12.5px; font-weight: 700; background: #eff6ff; color: #1e3a8a; padding: 2px 7px; border-radius: 5px; border: 1px solid #bfdbfe;">
                                    <?php echo e($change->sap_username); ?>

                                </span>
                                <?php if($change->user): ?>
                                    <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 3px;">
                                        SIG: <?php echo e($change->user->name); ?>

                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <span class="badge <?php echo e(str_contains($estAnt, 'mal estado') ? 'badge-danger' : 'badge-success'); ?>" style="font-size: 11px; opacity: 0.85;">
                                        <?php echo e($change->estado_anterior ?: 'N/D'); ?>

                                    </span>
                                    <span style="color: #64748b; font-weight: 700;">➔</span>
                                    <span class="badge <?php echo e(str_contains($estNue, 'mal estado') ? 'badge-danger' : 'badge-success'); ?>" style="font-size: 11.5px;">
                                        <?php echo e($change->estado_nuevo); ?>

                                    </span>
                                </div>
                                <?php if($change->observaciones): ?>
                                    <div style="font-size: 11.5px; color: var(--text-muted); margin-top: 4px;">
                                        <?php echo e($change->observaciones); ?>

                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: right;">
                                <?php if($change->vehicle): ?>
                                    <a href="<?php echo e(route('vehicles.show', $change->vehicle)); ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px;">
                                        Ver Ficha
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 42px; color: var(--text-muted);">
                                No se han registrado cambios de estado con los filtros seleccionados.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top: 20px;">
        <?php echo e($statusChanges->links()); ?>

    </div>

    
    <div id="modal_sap_credentials" class="sap-modal-backdrop" onclick="if(event.target === this) cerrarModalCredencialesSap()">
        <div class="sap-modal-card">
            <div class="sap-modal-header">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                    <strong style="font-size: 15.5px;">Autenticación SAP por Unidad Policial</strong>
                </div>
                <button type="button" onclick="cerrarModalCredencialesSap()" style="background: none; border: none; color: #ffffff; cursor: pointer; font-size: 18px; line-height: 1;">✕</button>
            </div>

            <form method="POST" action="<?php echo e(route('vehicles.cambio-estado.buscar')); ?>" style="padding: 22px 24px;">
                <?php echo csrf_field(); ?>
                <p style="font-size: 13px; color: #475569; margin-bottom: 16px; line-height: 1.45;">
                    Para consultar y modificar el estado del equipo, ingrese su <strong>Usuario y Contraseña SAP</strong>. Solo podrá gestionar vehículos asignados a su unidad policial (ej. DPI, DIPOL, DNFE).
                </p>

                <div class="form-group">
                    <label for="modal_numero_equipo" class="form-label">Número de Equipo a Consultar *</label>
                    <input type="text" id="modal_numero_equipo" name="numero_equipo" class="form-control" required style="font-weight: 700; background: #f8fafc;">
                </div>

                <div class="form-group">
                    <label for="modal_sap_username" class="form-label">Usuario SAP de la Unidad *</label>
                    <input
                        type="text"
                        id="modal_sap_username"
                        name="sap_username"
                        value="<?php echo e(old('sap_username', $sapAuth['sap_username'] ?? '')); ?>"
                        class="form-control"
                        placeholder="Ej. SAP_DPI, SAP_DIPOL, SAP_DNFE"
                        required>
                </div>

                <div class="form-group">
                    <label for="modal_sap_password" class="form-label">Contraseña SAP *</label>
                    <input
                        type="password"
                        id="modal_sap_password"
                        name="sap_password"
                        class="form-control"
                        placeholder="Ingrese su contraseña SAP"
                        required>
                    <span id="modal_sim_hint" style="display: none; font-size: 11.5px; color: #059669; font-weight: 600; margin-top: 5px;"></span>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 22px; border-top: 1px solid #e2e8f0; padding-top: 16px;">
                    <button type="button" onclick="cerrarModalCredencialesSap()" class="btn-secondary">Cancelar</button>
                    <button type="submit" class="btn-primary">
                        <span>Validar en SAP y Consultar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
function seleccionarTarjetaEstado(labelEl) {
    document.querySelectorAll('.status-radio-card').forEach(c => c.classList.remove('active'));
    labelEl.classList.add('active');
}

function abrirModalCredencialesSap() {
    const equipoInput = document.getElementById('input_numero_equipo_sap');
    const equipoVal = equipoInput ? equipoInput.value.trim() : '';
    const modal = document.getElementById('modal_sap_credentials');
    const modalEquipo = document.getElementById('modal_numero_equipo');

    if (modalEquipo) {
        modalEquipo.value = equipoVal;
    }
    if (modal) {
        modal.classList.add('open');
        if (!equipoVal) {
            modalEquipo.focus();
        } else {
            document.getElementById('modal_sap_username').focus();
        }
    }
}

function cerrarModalCredencialesSap() {
    const modal = document.getElementById('modal_sap_credentials');
    if (modal) {
        modal.classList.remove('open');
    }
}

function cargarSimulacionUnidad(username, password, equipoEjemplo, unidadNombre) {
    const inputBuscar = document.getElementById('input_numero_equipo_sap');
    const modalEquipo = document.getElementById('modal_numero_equipo');
    const modalUser = document.getElementById('modal_sap_username');
    const modalPass = document.getElementById('modal_sap_password');
    const hint = document.getElementById('modal_sim_hint');

    if (inputBuscar && !inputBuscar.value.trim()) {
        inputBuscar.value = equipoEjemplo;
    }
    if (modalEquipo) {
        modalEquipo.value = (inputBuscar && inputBuscar.value.trim()) ? inputBuscar.value.trim() : equipoEjemplo;
    }
    if (modalUser) modalUser.value = username;
    if (modalPass) modalPass.value = password;
    if (hint) {
        hint.textContent = '✓ Credenciales de simulación cargadas para: ' + unidadNombre;
        hint.style.display = 'block';
    }

    document.getElementById('modal_sap_credentials').classList.add('open');
}
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\JUANALEJANDROALVAREZ\PROYECTOS\Laravel\Boletas_de_Circulación 1.3 MEJORADO\resources\views/vehicles/cambio-estado.blade.php ENDPATH**/ ?>