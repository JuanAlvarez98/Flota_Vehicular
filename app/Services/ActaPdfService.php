<?php

namespace App\Services;

use App\Models\ActaEntrega;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

/**
 * Genera el PDF del Comprobante de Entrega de Instrumento para Abastecimiento
 * de Combustible a partir del formato oficial de la Secretaría de Seguridad.
 */
class ActaPdfService
{
    /** Genera el PDF, lo guarda en storage/app/private y devuelve la ruta relativa. */
    public function generarYGuardar(ActaEntrega $acta): string
    {
        $binario = $this->renderizar($acta);
        $ruta = 'actas/pdfs/'.preg_replace('/[^A-Za-z0-9_\-]/', '_', $acta->folio).'.pdf';

        Storage::disk('local')->put($ruta, $binario);
        $acta->update(['pdf_path' => $ruta]);

        return $ruta;
    }

    /** Devuelve el binario del PDF ya guardado o lo regenera al vuelo si no existe. */
    public function obtenerBinario(ActaEntrega $acta): string
    {
        if ($acta->pdf_path && Storage::disk('local')->exists($acta->pdf_path)) {
            return (string) Storage::disk('local')->get($acta->pdf_path);
        }

        $this->generarYGuardar($acta);

        return (string) Storage::disk('local')->get($acta->pdf_path);
    }

    public function renderizar(ActaEntrega $acta): string
    {
        $acta->loadMissing(['registradoPor', 'vehicle']);

        $html = view('actas.pdf', [
            'acta' => $acta,
            'encabezadoDataUri' => $this->archivoADataUri(resource_path('images/actas/encabezado.jpg')),
            'pieDataUri' => $this->archivoADataUri(resource_path('images/actas/pie.jpg')),
            'tarjetaDataUri' => $this->storageADataUri($acta->tarjeta_imagen_path),
            'dniDataUri' => $this->storageADataUri($acta->dni_imagen_path),
        ])->render();

        $tmpDir = storage_path('framework/cache/dompdf');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $options = new Options();
        $options->setTempDir($tmpDir);
        $options->setChroot([base_path(), $tmpDir]);
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('Times-Roman');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    private function storageADataUri(?string $rutaRelativa): ?string
    {
        if (! $rutaRelativa || ! Storage::disk('local')->exists($rutaRelativa)) {
            return null;
        }

        $binario = (string) Storage::disk('local')->get($rutaRelativa);
        if ($binario === '') {
            return null;
        }

        $mime = str_starts_with($binario, "\x89PNG") ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($binario);
    }

    private function archivoADataUri(string $rutaAbsoluta): ?string
    {
        if (! is_file($rutaAbsoluta)) {
            return null;
        }
        $binario = (string) file_get_contents($rutaAbsoluta);
        $mime = str_ends_with(strtolower($rutaAbsoluta), '.png') ? 'image/png' : 'image/jpeg';

        return 'data:'.$mime.';base64,'.base64_encode($binario);
    }
}
