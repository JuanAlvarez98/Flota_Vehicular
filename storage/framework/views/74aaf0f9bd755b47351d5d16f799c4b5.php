<?php $__env->startSection('title', 'Actas de Entrega'); ?>

<?php $__env->startSection('head_libs'); ?>
    <?php echo $__env->make('actas.partials._assets_head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <!-- Cabecera moderna -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-4 mb-3 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-900 m-0">Actas de Entrega de Combustible</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-0">
                Comprobantes de entrega de instrumentos de abastecimiento generados automáticamente en PDF.
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <?php if(auth()->guard()->check()): ?>
                <?php if(Auth::user()->hasRole('admin')): ?>
                    <button type="button" data-bs-toggle="modal" data-bs-target="#modalCargarExcelIndex"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        <span>Padrón Excel: <?php echo e(number_format($totalVehiculosExcel)); ?></span>
                    </button>

                    <a href="<?php echo e(route('actas.create')); ?>"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-blue-900 text-white hover:bg-blue-800 transition shadow-xs no-underline">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Nueva Acta</span>
                    </a>
                <?php else: ?>
                    <span class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        Padrón Excel: <?php echo e(number_format($totalVehiculosExcel)); ?> vehículos
                    </span>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Buscador y filtro por unidad -->
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-2.5 mb-3">
        <form method="GET" action="<?php echo e(route('actas.index')); ?>" class="flex flex-wrap items-center gap-2">
            <div class="relative flex-1 min-w-[220px]">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="q" value="<?php echo e($query); ?>"
                    placeholder="Buscar por documento, equipo, placa, tarjeta o receptor..."
                    class="w-full pl-9 pr-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-slate-50 focus:bg-white focus:border-blue-600 focus:outline-none">
            </div>
            <div class="min-w-[210px] sm:w-64">
                <select name="unidad" onchange="this.form.submit()"
                    class="w-full px-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-slate-50 focus:bg-white focus:border-blue-600 focus:outline-none">
                    <option value="">Todas las unidades</option>
                    <?php $__currentLoopData = $unidades; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $itemUnidad): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($itemUnidad); ?>" <?php if($unidad === $itemUnidad): echo 'selected'; endif; ?>><?php echo e($itemUnidad); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <button type="submit" class="px-4 py-1.5 rounded-lg text-sm font-semibold bg-blue-900 text-white hover:bg-blue-800 transition border-0 cursor-pointer">
                Buscar
            </button>
            <?php if(!empty($query) || !empty($unidad)): ?>
                <a href="<?php echo e(route('actas.index')); ?>" class="px-3 py-1.5 rounded-lg text-sm font-semibold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition no-underline">
                    Limpiar
                </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Tabla de Comprobantes -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <span class="text-sm font-bold text-slate-800">Comprobantes Generados</span>
            <span class="text-xs font-semibold text-slate-500 bg-white px-2.5 py-1 rounded-full border border-slate-200">
                Total: <?php echo e(number_format($actas->total())); ?> registros
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="px-4 py-3">No. Documento</th>
                        <th class="px-4 py-3">Equipo / Vehículo</th>
                        <th class="px-4 py-3">Instrumento</th>
                        <th class="px-4 py-3">Receptor</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    <?php $__empty_1 = true; $__currentLoopData = $actas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $acta): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php
                            $placa = $acta->veh_placa ?: ($acta->vehicle->placa ?? 'S/P');
                            $marca = $acta->veh_marca ?: ($acta->vehicle->marca ?? '');
                            $modelo = $acta->veh_modelo ?: ($acta->vehicle->modelo ?? '');
                        ?>
                        <tr class="hover:bg-blue-50/30 transition">
                            <td class="px-4 py-3">
                                <div class="font-mono font-bold text-blue-900 text-xs"><?php echo e($acta->folio); ?></div>
                                <div class="text-[11.5px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                                    <span><?php echo e($acta->fecha_entrega?->format('d/m/Y')); ?></span>
                                    <?php if($acta->estado === 'anulada'): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[10px] font-bold">ANULADA</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md bg-blue-50 text-blue-900 border border-blue-200"><?php echo e($placa); ?></span>
                                    <?php if($acta->numero_equipo): ?>
                                        <span class="text-xs font-semibold text-slate-600">Eq. <?php echo e($acta->numero_equipo); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-slate-700 mt-1">
                                    <?php echo e(trim($marca . ' ' . $modelo)); ?>

                                    <?php if($acta->unidad_asignacion): ?>
                                        <span class="text-slate-400">· <?php echo e($acta->unidad_asignacion); ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-900"><?php echo e($acta->numero_instrumento ?: '—'); ?></div>
                                <?php if($acta->tipo_instrumento): ?>
                                    <div class="text-[11px] text-slate-400"><?php echo e($acta->tipo_instrumento); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900 text-xs"><?php echo e($acta->recibe_nombre); ?></div>
                                <?php if($acta->recibe_identidad): ?>
                                    <div class="text-[11.5px] text-slate-500 font-mono">DNI: <?php echo e($acta->recibe_identidad); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        class="btn-vista-rapida px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition cursor-pointer"
                                        data-folio="<?php echo e($acta->folio); ?>"
                                        data-pdf-url="<?php echo e(route('actas.pdf', $acta)); ?>"
                                        data-download-url="<?php echo e(route('actas.pdf', ['acta' => $acta, 'download' => 1])); ?>">
                                        Vista rápida
                                    </button>
                                    <a href="<?php echo e(route('actas.show', $acta)); ?>"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition no-underline">
                                        Detalle
                                    </a>
                                    <a href="<?php echo e(route('actas.pdf', ['acta' => $acta, 'download' => 1])); ?>"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-blue-900 text-white hover:bg-blue-800 transition no-underline">
                                        PDF
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="text-sm font-semibold text-slate-700">No hay actas registradas</div>
                                <div class="text-xs text-slate-500 mt-1">Cree una nueva acta cargando su Excel de vehículos, la tarjeta y el DNI.</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">
        <?php echo e($actas->links()); ?>

    </div>

    <!-- MODAL (Bootstrap 5.3): VISTA RÁPIDA DE PDF -->
    <div class="modal fade" id="modalVistaPdf" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title text-base font-bold text-slate-900 font-mono m-0" id="modalVistaPdfTitulo">Comprobante PDF</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body p-0 bg-slate-700">
                    <iframe id="modalVistaPdfFrame" src="" class="w-full h-[75vh] border-0 block" title="Vista rápida PDF"></iframe>
                </div>
                <div class="modal-footer">
                    <button type="button" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer" data-bs-dismiss="modal">Cerrar</button>
                    <a id="modalVistaPdfDownload" href="#" class="px-4 py-2 rounded-xl text-xs font-semibold bg-blue-900 text-white hover:bg-blue-800 no-underline">
                        Descargar PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if(auth()->guard()->check()): ?>
        <?php if(Auth::user()->hasRole('admin')): ?>
            <!-- MODAL (Bootstrap 5.3): CARGAR EXCEL DESDE EL LISTADO -->
            <div class="modal fade" id="modalCargarExcelIndex" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title text-base font-bold text-slate-900 m-0">Actualizar Padrón de Vehículos (Excel)</h5>
                                <p class="text-xs text-slate-500 mb-0 mt-0.5">Actualmente hay <?php echo e(number_format($totalVehiculosExcel)); ?> vehículos cargados.</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <form method="POST" action="<?php echo e(route('actas.importar-excel')); ?>" enctype="multipart/form-data">
                            <?php echo csrf_field(); ?>
                            <div class="modal-body p-4 space-y-3">
                                <div class="p-3 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-900">
                                    <strong>Columnas:</strong> Equipo, Marca, Modelo, VIN, Motor, Registro / Placa, Tipo Combustible, Unidad, Odómetro Inicial.
                                </div>
                                <input type="file" name="excel" accept=".xlsx" required
                                    class="w-full p-2 text-sm border border-slate-300 rounded-xl bg-white">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 cursor-pointer" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-blue-900 text-white hover:bg-blue-800 border-0 cursor-pointer">Importar Excel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<?php echo $__env->make('actas.partials._assets_scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<script>
(function () {
    const modalEl = document.getElementById('modalVistaPdf');
    const modal = new bootstrap.Modal(modalEl);
    const frame = document.getElementById('modalVistaPdfFrame');
    const titulo = document.getElementById('modalVistaPdfTitulo');
    const btnDownload = document.getElementById('modalVistaPdfDownload');

    document.querySelectorAll('.btn-vista-rapida').forEach(btn => {
        btn.addEventListener('click', () => {
            titulo.textContent = btn.dataset.folio;
            frame.src = btn.dataset.pdfUrl;
            btnDownload.href = btn.dataset.downloadUrl;
            modal.show();
        });
    });

    modalEl.addEventListener('hidden.bs.modal', () => {
        frame.src = '';
    });
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Flota_Vehicular\resources\views/actas/index.blade.php ENDPATH**/ ?>