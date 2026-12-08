<?php $__env->startSection('title', 'Generar Comprobante de Entrega'); ?>

<?php $__env->startSection('head_libs'); ?>
    <?php echo $__env->make('actas.partials._assets_head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('styles'); ?>
<style>
    .main-content {
        max-width: 100% !important;
        padding: 14px 16px !important;
    }
    .tw-input {
        width: 100%;
        padding: 0.62rem 0.9rem;
        border: 1.5px solid #cbd5e1;
        border-radius: 0.65rem;
        font-size: 0.9rem;
        color: #0f172a;
        background-color: #ffffff;
        transition: border-color 0.18s ease, box-shadow 0.18s ease;
        outline: none;
    }
    .tw-input:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }
    .tw-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.4rem;
    }
    .preview-thumb {
        height: 155px;
        border: 1px solid #e2e8f0;
        border-radius: 0.75rem;
        background: #f8fafc;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        padding: 0.5rem;
        cursor: pointer;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    .preview-thumb:hover {
        border-color: #3b82f6;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.1);
    }
    .preview-thumb img {
        max-width: 100%;
        max-height: 140px;
        object-fit: contain;
        border-radius: 0.4rem;
    }
</style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <!-- Cabecera moderna con accesos rápidos a Modales Bootstrap 5.3 -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 mb-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h2 class="text-xl font-bold text-slate-900 m-0">Comprobante de Entrega de Combustible</h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-50 text-blue-800 border border-blue-200 font-mono">
                    SEDS-GA-SIG-AEIAC-100-...
                </span>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-0">
                Cargue la tarjeta (individual o lote) y el DNI; los datos del vehículo se completan automáticamente desde el padrón de Excel.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <!-- Botón Modal Excel -->
            <button type="button" data-bs-toggle="modal" data-bs-target="#modalCargarExcel"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition shadow-xs cursor-pointer <?php echo e($totalVehiculosExcel > 0 ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'); ?>"
                id="btnAbrirExcelModal">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span id="badgePadron"><?php echo e($totalVehiculosExcel > 0 ? number_format($totalVehiculosExcel) . ' en Excel' : 'Cargar Excel'); ?></span>
            </button>

            <!-- Botón Modal Actas Generadas del Lote (solo visible al cargar lote) -->
            <button type="button" id="btnAbrirModalLote" data-bs-toggle="modal" data-bs-target="#modalActasLote"
                class="hidden items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200 hover:bg-indigo-100 transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <span>Generadas (<span id="loteGeneradasCount">0</span>)</span>
            </button>

            <a href="<?php echo e(route('actas.index')); ?>"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition no-underline">
                ← Listado
            </a>
        </div>
    </div>

    <!-- FORMULARIO PRINCIPAL EN 2 COLUMNAS COMPACTAS -->
    <form id="formActa" method="POST" action="<?php echo e(route('actas.store')); ?>" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="vehiculo_combustible_id" id="vehiculo_combustible_id" value="<?php echo e(old('vehiculo_combustible_id')); ?>">
        <input type="hidden" name="tarjeta_imagen_base64" id="tarjeta_imagen_base64" value="<?php echo e(old('tarjeta_imagen_base64')); ?>">
        <input type="hidden" name="dni_imagen_base64" id="dni_imagen_base64" value="<?php echo e(old('dni_imagen_base64')); ?>">
        <input type="hidden" name="es_lote" id="es_lote" value="0">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-start">

            <!-- COLUMNA IZQUIERDA (5 cols en lg / 4 cols en xl): TARJETA FRONTAL + DNI FRONTAL -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-3">

                <!-- Card 1: Tarjeta Frontal (Individual o Lote) -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-4 py-3 bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-blue-800 text-white text-xs font-bold inline-flex items-center justify-center shrink-0">1</span>
                            <span class="text-sm font-bold text-slate-800">Tarjeta Frontal</span>
                        </div>
                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 whitespace-nowrap">PDF / Lote / Img</span>
                    </div>

                    <div class="p-4 space-y-3">
                        <div>
                            <input type="file" id="tarjeta_archivo" name="tarjeta_archivo" accept=".pdf,image/jpeg,image/png,image/webp"
                                class="tw-input text-xs file:mr-2.5 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p class="text-xs text-slate-500 mt-1.5 mb-0">
                                Suba un PDF con 1 o varias tarjetas (ej. 10–150) para autocompletar desde el Excel.
                            </p>
                        </div>

                        <!-- Selector de Lote Compacto -->
                        <div id="loteTarjetasBox" class="hidden p-3.5 rounded-xl bg-blue-50/80 border border-blue-200 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span id="loteResumenTexto" class="font-bold text-blue-900">Lote cargado</span>
                                <span id="loteProgresoBadge" class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px] whitespace-nowrap shrink-0">0 / 0</span>
                            </div>
                            <!-- Barra de progreso -->
                            <div class="w-full h-1.5 bg-blue-200/80 rounded-full overflow-hidden">
                                <div id="loteProgressBar" class="h-full bg-emerald-500 transition-all duration-300" style="width: 0%;"></div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" id="btnTarjetaAnterior" title="Tarjeta anterior"
                                    class="px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-100 disabled:opacity-40 cursor-pointer shrink-0">
                                    ←
                                </button>
                                <select id="selectorTarjetaLote" class="tw-input py-1.5 text-xs flex-1 min-w-0"></select>
                                <button type="button" id="btnTarjetaSiguiente" title="Siguiente tarjeta"
                                    class="px-3 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-100 disabled:opacity-40 cursor-pointer shrink-0">
                                    →
                                </button>
                            </div>
                        </div>

                        <!-- Miniatura clickeable (abre modal de vista previa) -->
                        <div class="preview-thumb" id="tarjetaPreview" title="Clic para ampliar">
                            <span class="text-xs text-slate-400 text-center px-3">Vista previa frontal de la tarjeta<br><span class="text-[11px]">(clic para ampliar)</span></span>
                        </div>
                    </div>
                </div>

                <!-- Card 2: DNI Frontal -->
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-4 py-3 bg-gradient-to-r from-slate-50 to-indigo-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-indigo-700 text-white text-xs font-bold inline-flex items-center justify-center shrink-0">2</span>
                            <span class="text-sm font-bold text-slate-800">DNI Frontal</span>
                        </div>
                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 whitespace-nowrap">JPG / PNG</span>
                    </div>

                    <div class="p-4 space-y-3">
                        <input type="file" id="dni_imagen" name="dni_imagen" accept="image/jpeg,image/png,image/webp"
                            class="tw-input text-xs file:mr-2.5 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">

                        <div class="preview-thumb" id="dniPreview" title="Clic para ampliar">
                            <span class="text-xs text-slate-400 text-center px-3">Vista previa frontal del DNI<br><span class="text-[11px]">(clic para ampliar)</span></span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- COLUMNA DERECHA (7 cols en lg / 8 cols en xl): FORMULARIO UNIFICADO DEL COMPROBANTE -->
            <div class="lg:col-span-7 xl:col-span-8">
                <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-gradient-to-r from-slate-50 to-blue-50 border-b border-slate-200 flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-blue-800 text-white text-xs font-bold inline-flex items-center justify-center">3</span>
                            <span class="text-base font-bold text-slate-800">Datos del Comprobante</span>
                        </div>
                        <span id="estadoTarjetaPill" class="hidden text-xs font-semibold px-3 py-1 rounded-full whitespace-nowrap"></span>
                    </div>

                    <div class="p-5 space-y-5">
                        <!-- I. Datos del vehículo -->
                        <div>
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-blue-900 pb-2 mb-4 border-b border-blue-100">
                                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                                <span>I. Datos del Vehículo</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                                <div>
                                    <label for="numero_equipo" class="tw-label">Número de Equipo (SIG) *</label>
                                    <input type="text" id="numero_equipo" name="numero_equipo" value="<?php echo e(old('numero_equipo')); ?>" class="tw-input font-mono font-semibold" placeholder="Ej. 10008626" required>
                                    <?php $__errorArgs = ['numero_equipo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="veh_marca" class="tw-label">Marca *</label>
                                    <input type="text" id="veh_marca" name="veh_marca" value="<?php echo e(old('veh_marca')); ?>" class="tw-input" placeholder="Ej. MITSUBISHI" required>
                                    <?php $__errorArgs = ['veh_marca'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="veh_modelo" class="tw-label">Modelo *</label>
                                    <input type="text" id="veh_modelo" name="veh_modelo" value="<?php echo e(old('veh_modelo')); ?>" class="tw-input" placeholder="Ej. L200" required>
                                    <?php $__errorArgs = ['veh_modelo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="veh_vin" class="tw-label">VIN / Chasis *</label>
                                    <input type="text" id="veh_vin" name="veh_vin" value="<?php echo e(old('veh_vin')); ?>" class="tw-input font-mono text-xs" required>
                                    <?php $__errorArgs = ['veh_vin'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="veh_motor" class="tw-label">Motor</label>
                                    <input type="text" id="veh_motor" name="veh_motor" value="<?php echo e(old('veh_motor')); ?>" class="tw-input font-mono text-xs">
                                    <?php $__errorArgs = ['veh_motor'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="veh_placa" class="tw-label">Registro / Placa *</label>
                                    <input type="text" id="veh_placa" name="veh_placa" value="<?php echo e(old('veh_placa')); ?>" class="tw-input font-mono font-semibold" placeholder="Ej. PN-450" required>
                                    <?php $__errorArgs = ['veh_placa'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="veh_tipo_combustible" class="tw-label">Tipo de Combustible *</label>
                                    <input type="text" id="veh_tipo_combustible" name="veh_tipo_combustible" value="<?php echo e(old('veh_tipo_combustible')); ?>" class="tw-input" placeholder="DIESEL / GASOLINA" required>
                                    <?php $__errorArgs = ['veh_tipo_combustible'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="unidad_asignacion" class="tw-label">Unidad de Asignación *</label>
                                    <select id="unidad_asignacion" name="unidad_asignacion" class="tw-input" required>
                                        <option value="">-- Seleccione una unidad --</option>
                                        <?php $__currentLoopData = $unidades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $unidad): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <option value="<?php echo e($unidad); ?>" <?php if(old('unidad_asignacion') === $unidad): echo 'selected'; endif; ?>><?php echo e($unidad); ?></option>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </select>
                                    <?php $__errorArgs = ['unidad_asignacion'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                            </div>
                        </div>

                        <!-- II. Instrumento de abastecimiento -->
                        <div>
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-blue-900 pb-2 mb-4 border-b border-blue-100">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                <span>II. Instrumento de Abastecimiento de Combustible</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                                <div>
                                    <label for="tipo_instrumento" class="tw-label">Tipo *</label>
                                    <select id="tipo_instrumento" name="tipo_instrumento" class="tw-input" required>
                                        <option value="TARJETA RFID" <?php if(old('tipo_instrumento', 'TARJETA RFID') === 'TARJETA RFID'): echo 'selected'; endif; ?>>TARJETA RFID</option>
                                        <option value="ETIQUETA RFID" <?php if(old('tipo_instrumento') === 'ETIQUETA RFID'): echo 'selected'; endif; ?>>ETIQUETA RFID</option>
                                    </select>
                                    <?php $__errorArgs = ['tipo_instrumento'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="numero_instrumento" class="tw-label">Número de Instrumento *</label>
                                    <input type="text" id="numero_instrumento" name="numero_instrumento" value="<?php echo e(old('numero_instrumento')); ?>" class="tw-input font-mono font-semibold" placeholder="0747 2503 5379 4269" required>
                                    <?php $__errorArgs = ['numero_instrumento'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="odometro_inicial" class="tw-label">Odómetro Inicial</label>
                                    <input type="number" id="odometro_inicial" name="odometro_inicial" value="<?php echo e(old('odometro_inicial')); ?>" class="tw-input font-mono" min="0" placeholder="Opcional">
                                    <?php $__errorArgs = ['odometro_inicial'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                            </div>
                        </div>

                        <!-- III. Datos del receptor -->
                        <div>
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-blue-900 pb-2 mb-4 border-b border-blue-100">
                                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                <span>III. Datos del Receptor de la Tarjeta</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                                <div>
                                    <label for="recibe_identidad" class="tw-label">DNI *</label>
                                    <input type="text" id="recibe_identidad" name="recibe_identidad" value="<?php echo e(old('recibe_identidad')); ?>" class="tw-input font-mono" placeholder="0801-1990-12345" required>
                                    <?php $__errorArgs = ['recibe_identidad'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="recibe_nombre" class="tw-label">Nombre Completo *</label>
                                    <input type="text" id="recibe_nombre" name="recibe_nombre" value="<?php echo e(old('recibe_nombre')); ?>" class="tw-input" placeholder="Nombre completo del receptor" required>
                                    <?php $__errorArgs = ['recibe_nombre'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                                <div>
                                    <label for="fecha_entrega" class="tw-label">Fecha de Entrega</label>
                                    <input type="date" id="fecha_entrega" name="fecha_entrega" value="<?php echo e(old('fecha_entrega', now()->format('Y-m-d'))); ?>" class="tw-input">
                                    <?php $__errorArgs = ['fecha_entrega'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-xs text-rose-600 mt-1 mb-0"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Barra de acciones inferior -->
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5 flex-wrap">
                        <a href="<?php echo e(route('actas.index')); ?>"
                            class="px-4 py-2 rounded-xl text-sm font-semibold bg-white text-slate-700 border border-slate-300 hover:bg-slate-100 transition no-underline">
                            Cancelar
                        </a>
                        <button type="button" id="btnGuardarYSiguiente"
                            class="hidden items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-emerald-600 text-white hover:bg-emerald-700 transition shadow-xs disabled:opacity-50 cursor-pointer border-0">
                            <span>Guardar, Descargar PDF y Siguiente →</span>
                        </button>
                        <button type="submit" id="btnGuardarActa"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold bg-blue-900 text-white hover:bg-blue-800 transition shadow-xs disabled:opacity-50 cursor-pointer border-0">
                            <span>Guardar y Generar PDF</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </form>

    <!-- ================================================================
         MODAL 1 (Bootstrap 5.3): CARGAR / ACTUALIZAR DATA EN EXCEL
         ================================================================ -->
    <div class="modal fade" id="modalCargarExcel" tabindex="-1" aria-labelledby="modalCargarExcelLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title text-base font-bold text-slate-900 m-0" id="modalCargarExcelLabel">
                            Cargar DATA de Vehículos (Excel .xlsx)
                        </h5>
                        <p class="text-xs text-slate-500 mb-0 mt-0.5">Actualiza el padrón por Número de Equipo sin perder lo que estés llenando.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <form id="formExcel" method="POST" action="<?php echo e(route('actas.importar-excel')); ?>" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <div class="modal-body p-4 space-y-3">
                        <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-900">
                            <strong>Columnas esperadas:</strong> Equipo, Marca, Modelo, VIN, Motor, Registro / Placa, Tipo Combustible, Unidad, Odómetro Inicial.
                        </div>
                        <div>
                            <label for="inputExcel" class="tw-label">Archivo Excel (.xlsx)</label>
                            <input type="file" id="inputExcel" name="excel" accept=".xlsx" class="tw-input" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer" data-bs-dismiss="modal">Cerrar</button>
                        <button type="submit" id="btnImportarExcel" class="px-4 py-2 rounded-xl text-xs font-semibold bg-blue-900 text-white hover:bg-blue-800 border-0 cursor-pointer">
                            Cargar / Actualizar Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ================================================================
         MODAL 2 (Bootstrap 5.3): ACTAS GENERADAS EN EL LOTE ACTUAL
         ================================================================ -->
    <div class="modal fade" id="modalActasLote" tabindex="-1" aria-labelledby="modalActasLoteLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title text-base font-bold text-slate-900 m-0" id="modalActasLoteLabel">
                            Actas Generadas en este Lote
                        </h5>
                        <p class="text-xs text-slate-500 mb-0 mt-0.5" id="modalLoteSubtitulo">0 actas generadas hasta el momento</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <input type="text" id="filtroActasLote" class="tw-input text-xs" placeholder="Filtrar por número de documento, equipo o tarjeta...">
                    </div>
                    <div id="loteGeneradasEmpty" class="text-center py-8 text-sm text-slate-400">
                        Aún no se han generado actas en este lote.
                    </div>
                    <div id="loteGeneradasList" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
                </div>
                <div class="modal-footer justify-between">
                    <button type="button" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer" data-bs-dismiss="modal">Seguir en el Lote</button>
                    <a href="<?php echo e(route('actas.index')); ?>" class="px-4 py-2 rounded-xl text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 no-underline">
                        Ir al Listado General →
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ================================================================
         MODAL 3 (Bootstrap 5.3): VISTA PREVIA AMPLIADA DE TARJETA / DNI
         ================================================================ -->
    <div class="modal fade" id="modalVistaPrevia" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-base font-bold text-slate-900 m-0" id="modalVistaPreviaTitulo">Vista Previa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-4 text-center bg-slate-100">
                    <img id="modalVistaPreviaImg" src="" alt="Vista previa" class="max-w-full max-h-[70vh] mx-auto rounded-xl shadow-md">
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<?php echo $__env->make('actas.partials._assets_scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
(function () {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '<?php echo e(csrf_token()); ?>';
    const urlImportar = '<?php echo e(route('actas.importar-excel')); ?>';
    const urlAnalizar = '<?php echo e(route('actas.analizar-tarjeta')); ?>';
    const urlStore = '<?php echo e(route('actas.store')); ?>';
    const urlIndex = '<?php echo e(route('actas.index')); ?>';

    if (window.pdfjsLib) {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }

    let pdfDocActual = null;
    let cachePaginasPdf = {};
    let loteTarjetas = [];
    let indiceLoteActual = 0;
    let tarjetasGeneradas = {};

    const modalExcel = new bootstrap.Modal(document.getElementById('modalCargarExcel'));
    const modalLote = new bootstrap.Modal(document.getElementById('modalActasLote'));
    const modalPreview = new bootstrap.Modal(document.getElementById('modalVistaPrevia'));

    function abrirVistaPrevia(titulo, src) {
        if (!src) return;
        document.getElementById('modalVistaPreviaTitulo').textContent = titulo;
        document.getElementById('modalVistaPreviaImg').src = src;
        modalPreview.show();
    }

    function setEstadoTarjeta(tipo, texto) {
        const pill = document.getElementById('estadoTarjetaPill');
        pill.classList.remove('hidden', 'bg-emerald-100', 'text-emerald-800', 'bg-amber-100', 'text-amber-800', 'bg-blue-100', 'text-blue-800');
        if (tipo === 'ok') pill.classList.add('bg-emerald-100', 'text-emerald-800');
        else if (tipo === 'warn') pill.classList.add('bg-amber-100', 'text-amber-800');
        else pill.classList.add('bg-blue-100', 'text-blue-800');
        pill.textContent = texto;
    }

    function limpiarCamposVehiculo() {
        ['vehiculo_combustible_id', 'numero_equipo', 'veh_marca', 'veh_modelo', 'veh_vin', 'veh_motor', 'veh_placa', 'veh_tipo_combustible', 'unidad_asignacion', 'odometro_inicial']
            .forEach(id => { document.getElementById(id).value = ''; });
    }

    function aplicarVehiculo(v) {
        if (!v) return;
        document.getElementById('vehiculo_combustible_id').value = v.id || '';
        document.getElementById('numero_equipo').value = v.equipo || '';
        document.getElementById('veh_marca').value = v.marca || '';
        document.getElementById('veh_modelo').value = v.modelo || '';
        document.getElementById('veh_vin').value = v.vin || '';
        document.getElementById('veh_motor').value = v.motor || '';
        document.getElementById('veh_placa').value = v.placa || '';
        document.getElementById('veh_tipo_combustible').value = v.tipo_combustible || '';
        document.getElementById('unidad_asignacion').value = v.unidad_catalogo || '';
        document.getElementById('odometro_inicial').value = (v.odometro_inicial !== null && v.odometro_inicial !== undefined) ? v.odometro_inicial : '';
    }

    function imagenArchivoAJpeg(file, maxLado = 1400) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => {
                const img = new Image();
                img.onload = () => {
                    const ratio = Math.min(1, maxLado / Math.max(img.width, img.height));
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.max(1, Math.round(img.width * ratio));
                    canvas.height = Math.max(1, Math.round(img.height * ratio));
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    resolve(canvas.toDataURL('image/jpeg', 0.90));
                };
                img.onerror = () => reject(new Error('No se pudo leer la imagen.'));
                img.src = reader.result;
            };
            reader.onerror = () => reject(new Error('Error leyendo el archivo.'));
            reader.readAsDataURL(file);
        });
    }

    async function renderizarPaginaPdf(numPagina) {
        if (!pdfDocActual) return null;
        if (cachePaginasPdf[numPagina]) return cachePaginasPdf[numPagina];
        const page = await pdfDocActual.getPage(numPagina);
        const vp0 = page.getViewport({ scale: 1 });
        const scale = Math.min(3.5, 1100 / Math.max(vp0.width, 1));
        const viewport = page.getViewport({ scale });
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(viewport.width);
        canvas.height = Math.round(viewport.height);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        await page.render({ canvasContext: ctx, viewport }).promise;
        const dataUrl = canvas.toDataURL('image/jpeg', 0.92);
        cachePaginasPdf[numPagina] = dataUrl;
        return dataUrl;
    }

    // 1. Importación AJAX de Excel desde Modal Bootstrap 5.3
    const formExcel = document.getElementById('formExcel');
    const badgePadron = document.getElementById('badgePadron');
    const btnAbrirExcelModal = document.getElementById('btnAbrirExcelModal');

    formExcel.addEventListener('submit', async (e) => {
        e.preventDefault();
        const file = document.getElementById('inputExcel').files[0];
        if (!file) return;
        const btn = document.getElementById('btnImportarExcel');
        btn.disabled = true;
        btn.textContent = 'Importando...';
        try {
            const fd = new FormData();
            fd.append('excel', file);
            const res = await fetch(urlImportar, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                window.ActaSwal.err('Error al importar Excel', json.message || 'No se pudo procesar el archivo.');
            } else {
                badgePadron.textContent = Number(json.total_padron).toLocaleString() + ' en Excel';
                btnAbrirExcelModal.classList.remove('bg-amber-50', 'text-amber-800', 'border-amber-200');
                btnAbrirExcelModal.classList.add('bg-emerald-50', 'text-emerald-800', 'border-emerald-200');
                modalExcel.hide();
                formExcel.reset();
                window.ActaSwal.ok('DATA de Excel actualizada', json.message);
            }
        } catch (err) {
            window.ActaSwal.err('Error de conexión', 'No se pudo cargar el archivo Excel.');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Cargar / Actualizar Excel';
        }
    });

    // 2. Gestión de Tarjetas (Individual o Lote)
    const inputTarjeta = document.getElementById('tarjeta_archivo');
    const tarjetaPreview = document.getElementById('tarjetaPreview');
    const hiddenTarjetaB64 = document.getElementById('tarjeta_imagen_base64');
    const hiddenEsLote = document.getElementById('es_lote');
    const loteBox = document.getElementById('loteTarjetasBox');
    const loteResumenTexto = document.getElementById('loteResumenTexto');
    const loteProgresoBadge = document.getElementById('loteProgresoBadge');
    const loteProgressBar = document.getElementById('loteProgressBar');
    const selectorLote = document.getElementById('selectorTarjetaLote');
    const btnAnterior = document.getElementById('btnTarjetaAnterior');
    const btnSiguiente = document.getElementById('btnTarjetaSiguiente');
    const btnGuardarYSiguiente = document.getElementById('btnGuardarYSiguiente');
    const btnGuardarActa = document.getElementById('btnGuardarActa');
    const btnAbrirModalLote = document.getElementById('btnAbrirModalLote');
    const loteGeneradasCount = document.getElementById('loteGeneradasCount');
    const loteGeneradasList = document.getElementById('loteGeneradasList');
    const loteGeneradasEmpty = document.getElementById('loteGeneradasEmpty');
    const modalLoteSubtitulo = document.getElementById('modalLoteSubtitulo');
    const filtroActasLote = document.getElementById('filtroActasLote');

    tarjetaPreview.addEventListener('click', () => {
        if (hiddenTarjetaB64.value) abrirVistaPrevia('Parte Frontal de la Tarjeta', hiddenTarjetaB64.value);
    });

    function sincronizarBotonesLote() {
        const esLoteActivo = loteTarjetas.length > 1;
        if (!esLoteActivo) {
            btnGuardarYSiguiente.classList.add('hidden');
            btnGuardarYSiguiente.classList.remove('inline-flex');
            btnAbrirModalLote.classList.add('hidden');
            btnAbrirModalLote.classList.remove('inline-flex');
            btnGuardarActa.disabled = false;
            return;
        }

        const total = loteTarjetas.length;
        const hechas = Object.keys(tarjetasGeneradas).length;
        const loteCompleto = hechas >= total;
        const actualYaGenerada = Boolean(tarjetasGeneradas[indiceLoteActual]);

        btnGuardarYSiguiente.classList.remove('hidden');
        btnGuardarYSiguiente.classList.add('inline-flex');
        btnAbrirModalLote.classList.remove('hidden');
        btnAbrirModalLote.classList.add('inline-flex');

        loteGeneradasCount.textContent = String(hechas);
        modalLoteSubtitulo.textContent = `${hechas} de ${total} actas generadas en este lote`;
        loteProgressBar.style.width = `${Math.round((hechas / total) * 100)}%`;

        if (loteCompleto) {
            btnGuardarYSiguiente.disabled = true;
            btnGuardarYSiguiente.querySelector('span').textContent = 'Lote completado';
            btnGuardarActa.disabled = true;
        } else if (actualYaGenerada) {
            btnGuardarYSiguiente.disabled = true;
            btnGuardarYSiguiente.querySelector('span').textContent = 'Tarjeta ya generada';
            btnGuardarActa.disabled = true;
        } else {
            const restantes = total - hechas;
            btnGuardarYSiguiente.disabled = false;
            btnGuardarYSiguiente.querySelector('span').textContent = restantes === 1
                ? 'Guardar y Descargar Última Tarjeta'
                : 'Guardar, Descargar PDF y Siguiente →';
            btnGuardarActa.disabled = false;
        }
    }

    function etiquetaOpcionTarjeta(item, idx) {
        const estado = tarjetasGeneradas[idx] ? '✓ ' : (item.vehiculo ? '' : '⚠ ');
        const eq = item.equipo ? `Eq. ${item.equipo}` : `Pág. ${item.pagina}`;
        const placa = item.vehiculo?.placa ? ` · ${item.vehiculo.placa}` : ' · Sin Excel';
        return `${estado}#${idx + 1} · ${eq}${placa}`;
    }

    function actualizarSelectorLote() {
        selectorLote.innerHTML = '';
        loteTarjetas.forEach((item, idx) => {
            const opt = document.createElement('option');
            opt.value = String(idx);
            opt.textContent = etiquetaOpcionTarjeta(item, idx);
            selectorLote.appendChild(opt);
        });
        selectorLote.value = String(indiceLoteActual);
        btnAnterior.disabled = indiceLoteActual <= 0;
        btnSiguiente.disabled = indiceLoteActual >= loteTarjetas.length - 1;
        loteProgresoBadge.textContent = `${Object.keys(tarjetasGeneradas).length} / ${loteTarjetas.length}`;
        sincronizarBotonesLote();
    }

    async function seleccionarTarjetaLote(idx) {
        if (!loteTarjetas[idx]) return;
        indiceLoteActual = idx;
        const item = loteTarjetas[idx];

        if (loteTarjetas.length > 1) actualizarSelectorLote();

        limpiarCamposVehiculo();
        document.getElementById('numero_instrumento').value = item.numero_instrumento || '';
        if (item.equipo) document.getElementById('numero_equipo').value = item.equipo;

        if (item.vehiculo) {
            aplicarVehiculo(item.vehiculo);
            if (tarjetasGeneradas[idx]) {
                setEstadoTarjeta('warn', `Tarjeta #${idx + 1} ya generada (${tarjetasGeneradas[idx].folio})`);
            } else {
                setEstadoTarjeta('ok', `Tarjeta #${idx + 1} · ${item.vehiculo.placa || item.vehiculo.equipo}`);
            }
        } else {
            setEstadoTarjeta('warn', `Tarjeta #${idx + 1} · Sin coincidencia en Excel`);
        }

        hiddenTarjetaB64.value = '';
        if (pdfDocActual) {
            tarjetaPreview.innerHTML = `<span class="text-xs text-slate-400">Renderizando tarjeta #${idx + 1}...</span>`;
            try {
                const dataUrl = await renderizarPaginaPdf(item.pagina);
                if (dataUrl) {
                    hiddenTarjetaB64.value = dataUrl;
                    tarjetaPreview.innerHTML = `<img src="${dataUrl}" alt="Tarjeta frontal #${idx + 1}">`;
                }
            } catch (e) {
                console.warn('Error renderizando página PDF:', e);
            }
        } else if (item.imagen_data_uri) {
            hiddenTarjetaB64.value = item.imagen_data_uri;
            tarjetaPreview.innerHTML = `<img src="${item.imagen_data_uri}" alt="Tarjeta frontal">`;
        }
    }

    selectorLote.addEventListener('change', () => seleccionarTarjetaLote(parseInt(selectorLote.value, 10)));
    btnAnterior.addEventListener('click', () => { if (indiceLoteActual > 0) seleccionarTarjetaLote(indiceLoteActual - 1); });
    btnSiguiente.addEventListener('click', () => { if (indiceLoteActual < loteTarjetas.length - 1) seleccionarTarjetaLote(indiceLoteActual + 1); });

    // Filtro interno dentro del Modal de Actas Generadas
    filtroActasLote.addEventListener('input', () => {
        const q = filtroActasLote.value.trim().toLowerCase();
        loteGeneradasList.querySelectorAll('[data-search]').forEach(el => {
            el.style.display = (!q || el.dataset.search.includes(q)) ? '' : 'none';
        });
    });

    inputTarjeta.addEventListener('change', async () => {
        const file = inputTarjeta.files[0];
        if (!file) return;

        pdfDocActual = null;
        cachePaginasPdf = {};
        loteTarjetas = [];
        indiceLoteActual = 0;
        tarjetasGeneradas = {};
        loteBox.classList.add('hidden');
        loteGeneradasList.innerHTML = '';
        loteGeneradasEmpty.classList.remove('hidden');
        hiddenEsLote.value = '0';
        hiddenTarjetaB64.value = '';
        sincronizarBotonesLote();
        setEstadoTarjeta('info', 'Analizando tarjeta(s)...');

        const esPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
        let imagenLocal = null;

        try {
            if (esPdf && window.pdfjsLib) {
                const buffer = await file.arrayBuffer();
                pdfDocActual = await pdfjsLib.getDocument({ data: buffer }).promise;
            } else if (!esPdf) {
                imagenLocal = await imagenArchivoAJpeg(file);
            }
        } catch (e) {
            console.warn('Vista previa local no disponible:', e);
        }

        try {
            const fd = new FormData();
            fd.append('tarjeta', file);
            const res = await fetch(urlAnalizar, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                window.ActaSwal.err('Error al leer tarjeta', json.message || 'No se pudo analizar el archivo.');
                return;
            }

            loteTarjetas = json.tarjetas || [];
            if (imagenLocal && loteTarjetas[0]) loteTarjetas[0].imagen_data_uri = imagenLocal;

            if (loteTarjetas.length > 1) {
                hiddenEsLote.value = '1';
                loteBox.classList.remove('hidden');
                loteResumenTexto.textContent = `${json.total_tarjetas} tarjetas (${json.encontradas_en_excel} en Excel)`;
                actualizarSelectorLote();
                window.ActaSwal.ok('Lote cargado', `${json.total_tarjetas} tarjetas detectadas (${json.encontradas_en_excel} encontradas en Excel).`);
            } else if (loteTarjetas.length === 1 && loteTarjetas[0].vehiculo) {
                window.ActaSwal.ok('Vehículo autocompletado', `Equipo ${loteTarjetas[0].vehiculo.equipo} (${loteTarjetas[0].vehiculo.placa || 'S/P'}).`);
            } else if (json.advertencias?.length) {
                window.ActaSwal.warn('Atención', json.advertencias.join(' '));
            }

            if (loteTarjetas.length > 0) await seleccionarTarjetaLote(0);
        } catch (err) {
            window.ActaSwal.err('Error de conexión', 'No se pudo analizar la tarjeta en el servidor.');
        }
    });

    // Guardado AJAX por lote
    const formActa = document.getElementById('formActa');
    formActa.addEventListener('submit', (e) => {
        if (loteTarjetas.length > 1 && (tarjetasGeneradas[indiceLoteActual] || Object.keys(tarjetasGeneradas).length >= loteTarjetas.length)) {
            e.preventDefault();
            window.ActaSwal.warn('Tarjeta ya generada', 'Seleccione una tarjeta pendiente o presione "Terminar".');
        }
    });

    btnGuardarYSiguiente.addEventListener('click', async () => {
        if (tarjetasGeneradas[indiceLoteActual] || Object.keys(tarjetasGeneradas).length >= loteTarjetas.length) {
            window.ActaSwal.warn('Tarjeta ya generada', 'Seleccione una tarjeta pendiente o presione "Terminar".');
            sincronizarBotonesLote();
            return;
        }
        if (!formActa.reportValidity()) return;

        btnGuardarYSiguiente.disabled = true;
        btnGuardarActa.disabled = true;

        try {
            const fd = new FormData(formActa);
            fd.delete('tarjeta_archivo');
            fd.set('es_lote', '1');

            const res = await fetch(urlStore, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            const json = await res.json();
            if (!res.ok || !json.ok) {
                const firstErr = json.errors ? Object.values(json.errors)[0]?.[0] : null;
                window.ActaSwal.err('No se pudo guardar', firstErr || json.message || 'Revise los campos.');
                sincronizarBotonesLote();
                return;
            }

            const equipoActual = document.getElementById('numero_equipo').value;
            const placaActual = document.getElementById('veh_placa').value;
            tarjetasGeneradas[indiceLoteActual] = json;
            actualizarSelectorLote();

            // Agregar al Modal de Actas Generadas del Lote
            loteGeneradasEmpty.classList.add('hidden');
            const card = document.createElement('div');
            card.className = 'flex items-center justify-between gap-2 p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs';
            card.dataset.search = `${json.folio} ${equipoActual} ${placaActual} #${indiceLoteActual + 1}`.toLowerCase();
            card.innerHTML = `
                <div class="min-w-0">
                    <div class="font-bold text-slate-900 font-mono truncate">#${indiceLoteActual + 1} · ${json.folio}</div>
                    <div class="text-[11px] text-slate-500">Eq. ${equipoActual} · ${placaActual}</div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="${json.pdf_url}" target="_blank" class="px-2 py-1 rounded-lg bg-white border border-slate-200 text-blue-700 font-semibold no-underline hover:bg-blue-50">Ver</a>
                    <a href="${json.download_url}" class="px-2 py-1 rounded-lg bg-emerald-600 text-white font-semibold no-underline hover:bg-emerald-700">PDF</a>
                </div>`;
            loteGeneradasList.prepend(card);

            // Descarga automática del PDF
            const linkDescarga = document.createElement('a');
            linkDescarga.href = json.download_url;
            linkDescarga.download = '';
            document.body.appendChild(linkDescarga);
            linkDescarga.click();
            linkDescarga.remove();

            // Avanzar a la siguiente pendiente
            let siguiente = loteTarjetas.findIndex((_, i) => i > indiceLoteActual && !tarjetasGeneradas[i]);
            if (siguiente === -1) siguiente = loteTarjetas.findIndex((_, i) => !tarjetasGeneradas[i]);

            if (siguiente !== -1) {
                window.ActaSwal.ok(`Acta ${json.folio} generada`, `Avanzando a la tarjeta #${siguiente + 1}.`);
                await seleccionarTarjetaLote(siguiente);
            } else {
                sincronizarBotonesLote();
                const r = await Swal.fire({
                    icon: 'success',
                    title: '¡Lote completado!',
                    text: `Se generaron las ${loteTarjetas.length} actas del lote sin duplicados.`,
                    showCancelButton: true,
                    confirmButtonColor: '#1e3a8a',
                    cancelButtonColor: '#059669',
                    confirmButtonText: 'Terminar e ir al listado',
                    cancelButtonText: 'Ver actas del lote'
                });
                if (r.isConfirmed) {
                    window.location.href = urlIndex;
                } else {
                    modalLote.show();
                }
            }
        } catch (err) {
            window.ActaSwal.err('Error de conexión', 'No se pudo guardar el acta.');
            sincronizarBotonesLote();
        }
    });

    // 3. Carga de imagen frontal del DNI
    const inputDni = document.getElementById('dni_imagen');
    const dniPreview = document.getElementById('dniPreview');
    const hiddenDniB64 = document.getElementById('dni_imagen_base64');

    dniPreview.addEventListener('click', () => {
        if (hiddenDniB64.value) abrirVistaPrevia('Imagen Frontal del DNI', hiddenDniB64.value);
    });

    inputDni.addEventListener('change', async () => {
        const file = inputDni.files[0];
        if (!file) return;
        try {
            const dataUrl = await imagenArchivoAJpeg(file);
            hiddenDniB64.value = dataUrl;
            dniPreview.innerHTML = `<img src="${dataUrl}" alt="DNI frontal">`;
            window.ActaSwal.ok('DNI cargado', 'Imagen frontal lista para incrustar en el PDF.');
        } catch (e) {
            window.ActaSwal.err('Imagen inválida', 'No se pudo procesar la imagen del DNI.');
        }
    });
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Flota_Vehicular\resources\views/actas/create.blade.php ENDPATH**/ ?>