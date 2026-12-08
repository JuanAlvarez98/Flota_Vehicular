
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    window.ActaSwal = {
        toast: Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3200,
            timerProgressBar: true,
            didOpen: (t) => {
                t.onmouseenter = Swal.stopTimer;
                t.onmouseleave = Swal.resumeTimer;
            }
        }),
        ok(title, text = '') {
            return this.toast.fire({ icon: 'success', title, text });
        },
        warn(title, text = '') {
            return this.toast.fire({ icon: 'warning', title, text });
        },
        err(title, text = '') {
            return Swal.fire({ icon: 'error', title, text, confirmButtonColor: '#1e3a8a', confirmButtonText: 'Entendido' });
        }
    };

    <?php if(session('status')): ?>
        document.addEventListener('DOMContentLoaded', () => {
            window.ActaSwal.ok(<?php echo json_encode(session('status'), 15, 512) ?>);
        });
    <?php endif; ?>
    <?php if($errors->any()): ?>
        document.addEventListener('DOMContentLoaded', () => {
            window.ActaSwal.err('Verifica los datos', <?php echo json_encode($errors->first(), 15, 512) ?>);
        });
    <?php endif; ?>
</script>
<?php /**PATH C:\xampp\htdocs\Flota_Vehicular\resources\views/actas/partials/_assets_scripts.blade.php ENDPATH**/ ?>