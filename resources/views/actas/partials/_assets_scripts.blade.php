{{-- Bootstrap 5.3 Bundle (Modales) + SweetAlert2 (Alertas) --}}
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

    @if(session('status'))
        document.addEventListener('DOMContentLoaded', () => {
            window.ActaSwal.ok(@json(session('status')));
        });
    @endif
    @if($errors->any())
        document.addEventListener('DOMContentLoaded', () => {
            window.ActaSwal.err('Verifica los datos', @json($errors->first()));
        });
    @endif
</script>
