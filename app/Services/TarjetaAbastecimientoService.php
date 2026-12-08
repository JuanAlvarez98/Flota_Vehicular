<?php

namespace App\Services;

use App\Services\Pdf\PdfPageRenderer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Smalot\PdfParser\Parser;

/**
 * Lee la tarjeta de abastecimiento cargada por el usuario.
 *
 * - PDF (formato del emisor): extrae el número de equipo y el número de la
 *   tarjeta/instrumento, y genera la imagen de la parte frontal (página 1).
 * - Imagen (JPG/PNG/WEBP): se usa directamente como imagen frontal; el número de
 *   instrumento se intenta tomar del nombre del archivo.
 */
class TarjetaAbastecimientoService
{
    /**
     * Analiza un archivo que puede contener una o varias tarjetas (PDF multipágina o imagen).
     * Detecta automáticamente las páginas frontales (las que contienen número de instrumento
     * o número de equipo) e ignora las páginas traseras de condiciones de uso.
     *
     * @return array{
     *     es_pdf:bool,
     *     total_paginas:int,
     *     tarjetas:array<int, array{pagina:int, equipo:?string, numero_instrumento:?string, imagen_jpeg:?string}>,
     *     advertencias:array<int, string>
     * }
     */
    public function analizarLote(UploadedFile $archivo): array
    {
        $contenido = (string) file_get_contents($archivo->getRealPath());
        $esPdf = str_starts_with($contenido, '%PDF') || strtolower($archivo->getClientOriginalExtension()) === 'pdf';
        $advertencias = [];
        $tarjetas = [];
        $totalPaginas = 1;

        if ($esPdf) {
            try {
                $paginas = (new Parser())->parseContent($contenido)->getPages();
                $totalPaginas = count($paginas);

                foreach ($paginas as $indice => $pagina) {
                    $numPagina = $indice + 1;
                    $texto = $pagina->getText();
                    [$equipo, $numero] = $this->extraerDatos($texto);

                    if ($equipo !== null || $numero !== null) {
                        $tarjetas[] = [
                            'pagina' => $numPagina,
                            'equipo' => $equipo,
                            'numero_instrumento' => $numero,
                            'imagen_jpeg' => null,
                        ];
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('No se pudo leer el texto del PDF de tarjetas', ['error' => $e->getMessage()]);
                $advertencias[] = 'No se pudo leer el texto del PDF.';
            }

            // Respaldo si el PDF no tenía texto reconocible (ej. PDF escaneado como imagen)
            if (empty($tarjetas)) {
                $numeroNombre = $this->numeroDesdeNombre($archivo->getClientOriginalName());
                for ($p = 1; $p <= max(1, $totalPaginas); $p++) {
                    $tarjetas[] = [
                        'pagina' => $p,
                        'equipo' => null,
                        'numero_instrumento' => $p === 1 ? $numeroNombre : null,
                        'imagen_jpeg' => null,
                    ];
                }
                $advertencias[] = 'No se detectó texto de equipo/instrumento en el PDF; puede seleccionar la página y completar los datos manualmente.';
            } elseif (count($tarjetas) === 1 && $tarjetas[0]['numero_instrumento'] === null) {
                $tarjetas[0]['numero_instrumento'] = $this->numeroDesdeNombre($archivo->getClientOriginalName());
            }

            // Si GD está habilitado y es una sola tarjeta en página 1, generar respaldo en servidor
            if (count($tarjetas) === 1 && $tarjetas[0]['pagina'] === 1 && function_exists('imagecreatetruecolor')) {
                try {
                    $tarjetas[0]['imagen_jpeg'] = (new PdfPageRenderer($contenido))->primeraPaginaJpeg();
                } catch (\Throwable $e) {
                    Log::warning('No se pudo generar la imagen frontal en servidor', ['error' => $e->getMessage()]);
                }
            }
        } else {
            $imagen = null;
            try {
                $imagen = ImagenHelper::normalizarJpeg($contenido);
            } catch (\Throwable) {
                $imagen = null;
            }

            $tarjetas[] = [
                'pagina' => 1,
                'equipo' => null,
                'numero_instrumento' => $this->numeroDesdeNombre($archivo->getClientOriginalName()),
                'imagen_jpeg' => $imagen,
            ];
            $advertencias[] = 'Imagen cargada; busque el vehículo por Equipo/Placa en la DATA de Excel si no se completó automáticamente.';
        }

        return [
            'es_pdf' => $esPdf,
            'total_paginas' => $totalPaginas,
            'tarjetas' => $tarjetas,
            'advertencias' => $advertencias,
        ];
    }

    /**
     * @return array{equipo:?string, numero_instrumento:?string, imagen_jpeg:?string, es_pdf:bool, advertencias:array<int,string>}
     */
    public function analizar(UploadedFile $archivo): array
    {
        $contenido = (string) file_get_contents($archivo->getRealPath());
        $esPdf = str_starts_with($contenido, '%PDF') || strtolower($archivo->getClientOriginalExtension()) === 'pdf';
        $advertencias = [];

        $equipo = null;
        $numero = null;
        $imagen = null;

        if ($esPdf) {
            try {
                $texto = $this->textoPrimeraPagina($contenido);
                [$equipo, $numero] = $this->extraerDatos($texto);
            } catch (\Throwable $e) {
                Log::warning('No se pudo leer el texto de la tarjeta', ['error' => $e->getMessage()]);
                $advertencias[] = 'No se pudo leer el texto del PDF de la tarjeta.';
            }

            if (function_exists('imagecreatetruecolor')) {
                try {
                    $imagen = (new PdfPageRenderer($contenido))->primeraPaginaJpeg();
                } catch (\Throwable $e) {
                    Log::warning('No se pudo generar la imagen frontal de la tarjeta', ['error' => $e->getMessage()]);
                    $advertencias[] = 'No se pudo generar la imagen frontal de la tarjeta en el servidor.';
                }
            }
        } else {
            try {
                $imagen = ImagenHelper::normalizarJpeg($contenido);
            } catch (\Throwable $e) {
                $imagen = null;
            }
        }

        // Respaldo: el nombre del archivo suele ser el número de la tarjeta (ej. 0747250353794269.pdf)
        if ($numero === null) {
            $numero = $this->numeroDesdeNombre($archivo->getClientOriginalName());
        }

        if ($equipo === null) {
            $advertencias[] = 'No se identificó el número de equipo en la tarjeta; ingréselo manualmente.';
        }
        if ($numero === null) {
            $advertencias[] = 'No se identificó el número de instrumento; ingréselo manualmente.';
        }

        return [
            'equipo' => $equipo,
            'numero_instrumento' => $numero,
            'imagen_jpeg' => $imagen,
            'es_pdf' => $esPdf,
            'advertencias' => $advertencias,
        ];
    }

    private function textoPrimeraPagina(string $contenido): string
    {
        $paginas = (new Parser())->parseContent($contenido)->getPages();
        if (empty($paginas)) {
            throw new RuntimeException('El PDF no tiene páginas.');
        }

        return $paginas[0]->getText();
    }

    /** @return array{0:?string, 1:?string} [equipo, número de instrumento] */
    public function extraerDatos(string $texto): array
    {
        $numero = null;
        // Formato estándar de tarjeta: 4 bloques de 4 dígitos separados por espacio o guion
        // (no se exige separador previo porque PdfParser puede pegar el equipo antes: "100086260747 2503 5379 4269")
        if (preg_match('/(\d{4})[\s\-]+(\d{4})[\s\-]+(\d{4})[\s\-]+(\d{4})(?!\d)/', $texto, $m)) {
            $numero = "{$m[1]} {$m[2]} {$m[3]} {$m[4]}";
            $texto = str_replace($m[0], ' ', $texto);
        } elseif (preg_match('/(?<!\d)(\d{4})(\d{4})(\d{4})(\d{4})(?!\d)/', $texto, $m)) {
            $numero = "{$m[1]} {$m[2]} {$m[3]} {$m[4]}";
            $texto = str_replace($m[0], ' ', $texto);
        }

        $equipo = null;
        if (preg_match('/EQUIPO\D{0,20}(\d{6,10})/i', $texto, $m)) {
            $equipo = $m[1];
        } elseif (preg_match('/(?<!\d)(1\d{7})(?!\d)/', $texto, $m)) {
            $equipo = $m[1];
        } elseif (preg_match('/(?<!\d)(\d{6,10})(?!\d)/', $texto, $m)) {
            $equipo = $m[1];
        }

        return [$equipo, $numero];
    }

    private function numeroDesdeNombre(string $nombre): ?string
    {
        $digitos = preg_replace('/\D/', '', pathinfo($nombre, PATHINFO_FILENAME));

        return strlen($digitos) === 16 ? implode(' ', str_split($digitos, 4)) : null;
    }
}
