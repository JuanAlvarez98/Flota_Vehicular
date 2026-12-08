
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        corePlugins: { preflight: false },
        theme: {
            extend: {
                fontFamily: { sans: ['Google Sans', 'Inter', 'sans-serif'] },
                colors: {
                    navy: { 800: '#1e3a8a', 900: '#0f2942' }
                }
            }
        }
    };
</script>
<style>
    /* Preservar estilos del layout base frente al reboot de Bootstrap 5.3 */
    body, button, input, select, textarea { font-family: 'Google Sans', 'Inter', sans-serif !important; }
    .topbar a, .sidebar a, .nav-link { text-decoration: none !important; }
    .modal-content { border: none; border-radius: 1rem; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25); overflow: hidden; }
    .modal-header { border-bottom: 1px solid #e2e8f0; background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%); padding: 1rem 1.25rem; }
    .modal-footer { border-top: 1px solid #e2e8f0; background: #f8fafc; padding: 0.85rem 1.25rem; }
    .modal-backdrop.show { opacity: 0.45; }
    .swal2-container { z-index: 20000 !important; }
</style>
<?php /**PATH C:\xampp\htdocs\Flota_Vehicular\resources\views/actas/partials/_assets_head.blade.php ENDPATH**/ ?>