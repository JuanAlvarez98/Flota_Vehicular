<?php $__env->startSection('title', 'Creación de Vehículo · Flota Vehicular'); ?>

<?php $__env->startSection('styles'); ?>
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
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <section class="welcome-section">
        <div>
            <h2 class="welcome-title">Creación de Vehículo</h2>
            <p class="welcome-subtitle">Registre una nueva unidad vehicular en el padrón del sistema de Flota Vehicular.</p>
        </div>
        <a href="<?php echo e(route('vehicles.index')); ?>" class="btn-secondary">
            <span>← Ir a Ficha de Vehículo</span>
        </a>
    </section>

    <?php if($errors->any()): ?>
        <div class="alert alert-error">
            <span><?php echo e($errors->first()); ?></span>
        </div>
    <?php endif; ?>

    <div class="form-card" style="margin-top: 0;">
        <div class="form-header">
            <span class="form-title">Formulario de Registro de Unidad Vehicular</span>
        </div>

        <form method="POST" action="<?php echo e(route('vehicles.store')); ?>" style="padding: 24px;">
            <?php echo csrf_field(); ?>

            
            <div class="section-divider">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <span>1. Datos Principales de Identificación</span>
            </div>

            <div class="vehicle-form-grid">
                <div class="form-group">
                    <label for="numero_equipo" class="form-label">No. de Equipo SAP</label>
                    <input type="text" id="numero_equipo" name="numero_equipo" value="<?php echo e(old('numero_equipo')); ?>" class="form-control" placeholder="Ej. 10001683">
                    <?php $__errorArgs = ['numero_equipo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="placa" class="form-label">Placa / Registro *</label>
                    <input type="text" id="placa" name="placa" value="<?php echo e(old('placa')); ?>" class="form-control" placeholder="Ej. HAA-1234" required>
                    <?php $__errorArgs = ['placa'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="marca" class="form-label">Marca *</label>
                    <input type="text" id="marca" name="marca" value="<?php echo e(old('marca')); ?>" class="form-control" placeholder="Ej. TOYOTA / NISSAN" required>
                    <?php $__errorArgs = ['marca'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="modelo" class="form-label">Modelo *</label>
                    <input type="text" id="modelo" name="modelo" value="<?php echo e(old('modelo')); ?>" class="form-control" placeholder="Ej. HILUX / FRONTIER" required>
                    <?php $__errorArgs = ['modelo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="linea" class="form-label">Tipo / Línea</label>
                    <input type="text" id="linea" name="linea" value="<?php echo e(old('linea')); ?>" class="form-control" placeholder="Ej. PICK-UP / CAMIONETA">
                    <?php $__errorArgs = ['linea'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="anio" class="form-label">Año</label>
                    <input type="number" id="anio" name="anio" value="<?php echo e(old('anio', date('Y'))); ?>" class="form-control" min="1950" max="<?php echo e(date('Y') + 2); ?>">
                    <?php $__errorArgs = ['anio'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="color" class="form-label">Color</label>
                    <input type="text" id="color" name="color" value="<?php echo e(old('color')); ?>" class="form-control" placeholder="Ej. BLANCO / AZUL">
                    <?php $__errorArgs = ['color'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="estado_sap" class="form-label">Estado Operativo *</label>
                    <select id="estado_sap" name="estado_sap" class="form-control" required>
                        <option value="Buen Estado" <?php if(old('estado_sap', 'Buen Estado') === 'Buen Estado'): echo 'selected'; endif; ?>>Buen Estado</option>
                        <option value="Mal Estado" <?php if(old('estado_sap') === 'Mal Estado'): echo 'selected'; endif; ?>>Mal Estado</option>
                    </select>
                    <?php $__errorArgs = ['estado_sap'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div class="section-divider">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span>2. Especificaciones Técnicas</span>
            </div>

            <div class="vehicle-form-grid">
                <div class="form-group">
                    <label for="chasis" class="form-label">Chasis / VIN *</label>
                    <input type="text" id="chasis" name="chasis" value="<?php echo e(old('chasis')); ?>" class="form-control" placeholder="Número de serie del chasis" required>
                    <?php $__errorArgs = ['chasis'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="motor" class="form-label">No. de Motor</label>
                    <input type="text" id="motor" name="motor" value="<?php echo e(old('motor')); ?>" class="form-control" placeholder="Número de motor">
                    <?php $__errorArgs = ['motor'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="tipo_equipo" class="form-label">Tipo de Equipo</label>
                    <input type="text" id="tipo_equipo" name="tipo_equipo" value="<?php echo e(old('tipo_equipo', 'Vehículos terrestres')); ?>" class="form-control">
                    <?php $__errorArgs = ['tipo_equipo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="kilometraje" class="form-label">Kilometraje</label>
                    <input type="text" id="kilometraje" name="kilometraje" value="<?php echo e(old('kilometraje')); ?>" class="form-control" placeholder="Ej. 15,200 KM">
                    <?php $__errorArgs = ['kilometraje'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            
            <div class="section-divider">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                <span>3. Origen y Administración</span>
            </div>

            <div class="vehicle-form-grid">
                <div class="form-group">
                    <label for="naturaleza_origen" class="form-label">Naturaleza / Origen</label>
                    <select id="naturaleza_origen" name="naturaleza_origen" class="form-control">
                        <option value="Orgánico" <?php if(old('naturaleza_origen', 'Orgánico') === 'Orgánico'): echo 'selected'; endif; ?>>Orgánico</option>
                        <option value="Rentado" <?php if(old('naturaleza_origen') === 'Rentado'): echo 'selected'; endif; ?>>Rentado</option>
                    </select>
                    <?php $__errorArgs = ['naturaleza_origen'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="dependencia" class="form-label">Dependencia Policial</label>
                    <input type="text" id="dependencia" name="dependencia" value="<?php echo e(old('dependencia')); ?>" class="form-control" placeholder="Ej. Dirección Nacional de Prevención y Seguridad Comunitaria">
                    <?php $__errorArgs = ['dependencia'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>

                <div class="form-group">
                    <label for="denominacion" class="form-label">Denominación</label>
                    <input type="text" id="denominacion" name="denominacion" value="<?php echo e(old('denominacion')); ?>" class="form-control" placeholder="Descripción o denominación oficial">
                    <?php $__errorArgs = ['denominacion'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="input-error"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 12px; margin-top: 28px; border-top: 1px solid var(--border-color); padding-top: 20px;">
                <a href="<?php echo e(route('vehicles.index')); ?>" class="btn-secondary">Cancelar</a>
                <?php if(Auth::user()->hasRole('admin')): ?>
                    <button type="submit" class="btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Registrar Vehículo</span>
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.dashboard', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Flota_Vehicular\resources\views/vehicles/create.blade.php ENDPATH**/ ?>