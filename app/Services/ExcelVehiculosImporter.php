<?php

namespace App\Services;

use App\Models\VehiculoCombustible;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Importa el padrón de vehículos desde el Excel de DATA (.xlsx).
 *
 * Lee el archivo directamente (ZipArchive + XML), por lo que no requiere
 * librerías adicionales. Reconoce los encabezados sin importar mayúsculas,
 * tildes, espacios u orden de columnas:
 *   Equipo | Marca | Modelo | VIN | Motor | Registro / Placa | Tipo Combustible | Unidad
 */
class ExcelVehiculosImporter
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /** Encabezado normalizado => campo de la tabla vehiculos_combustible */
    private const ENCABEZADOS = [
        'EQUIPO' => 'equipo',
        'NOEQUIPO' => 'equipo',
        'NUMEROEQUIPO' => 'equipo',
        'NUMERODEEQUIPO' => 'equipo',
        'MARCA' => 'marca',
        'MODELO' => 'modelo',
        'VIN' => 'vin',
        'CHASIS' => 'vin',
        'VINCHASIS' => 'vin',
        'MOTOR' => 'motor',
        'REGISTROPLACA' => 'placa',
        'PLACA' => 'placa',
        'REGISTRO' => 'placa',
        'TIPOCOMBUSTIBLE' => 'tipo_combustible',
        'TIPODECOMBUSTIBLE' => 'tipo_combustible',
        'COMBUSTIBLE' => 'tipo_combustible',
        'UNIDAD' => 'unidad',
        'UNIDADDEASIGNACION' => 'unidad',
        'UNIDADASIGNACION' => 'unidad',
        'ODOMETRO' => 'odometro_inicial',
        'ODOMETROINICIAL' => 'odometro_inicial',
        'KILOMETRAJE' => 'odometro_inicial',
        'KILOMETRAJEINICIAL' => 'odometro_inicial',
        'KM' => 'odometro_inicial',
        'KMINICIAL' => 'odometro_inicial',
    ];

    /**
     * @return array{total:int, nuevos:int, actualizados:int, omitidos:int}
     */
    public function importar(string $ruta): array
    {
        $filas = $this->leerFilas($ruta);
        [$indiceEncabezado, $mapa] = $this->detectarEncabezados($filas);

        $registros = [];
        $omitidos = 0;
        foreach (array_slice($filas, $indiceEncabezado + 1) as $fila) {
            $registro = [];
            foreach ($mapa as $columna => $campo) {
                $registro[$campo] = $this->limpiar($fila[$columna] ?? null);
            }

            $registro['equipo'] = $this->normalizarEquipo($registro['equipo'] ?? null);
            if ($registro['equipo'] === null) {
                if (array_filter($registro)) {
                    $omitidos++;
                }
                continue;
            }

            if (array_key_exists('odometro_inicial', $registro)) {
                $registro['odometro_inicial'] = $this->normalizarOdometro($registro['odometro_inicial']);
            }

            // Si el equipo se repite en el Excel, prevalece la última fila
            $registros[$registro['equipo']] = $registro;
        }

        if (empty($registros)) {
            throw new RuntimeException('El Excel no contiene filas con número de equipo.');
        }

        $existentes = VehiculoCombustible::whereIn('equipo', array_keys($registros))->pluck('equipo')->all();
        $campos = array_values(array_unique(array_merge(['equipo'], array_values($mapa))));
        $ahora = now();

        foreach (array_chunk(array_values($registros), 500) as $lote) {
            $lote = array_map(function (array $r) use ($campos, $ahora) {
                $fila = [];
                foreach ($campos as $c) {
                    $fila[$c] = $r[$c] ?? null;
                }

                return $fila + ['created_at' => $ahora, 'updated_at' => $ahora];
            }, $lote);

            VehiculoCombustible::upsert($lote, ['equipo'], array_merge(array_diff($campos, ['equipo']), ['updated_at']));
        }

        $nuevos = count($registros) - count($existentes);

        return [
            'total' => count($registros),
            'nuevos' => $nuevos,
            'actualizados' => count($existentes),
            'omitidos' => $omitidos,
        ];
    }

    /**
     * Lee la primera hoja (o la llamada VEHICULOS) y devuelve las filas como
     * arreglos indexados por número de columna (0 = A).
     *
     * @return array<int, array<int, string|null>>
     */
    public function leerFilas(string $ruta): array
    {
        $zip = new ZipArchive();
        if ($zip->open($ruta) !== true) {
            throw new RuntimeException('No se pudo abrir el archivo. Verifique que sea un Excel válido (.xlsx).');
        }

        try {
            $hoja = $this->rutaHoja($zip);
            $compartidas = $this->cadenasCompartidas($zip);

            $xml = $zip->getFromName($hoja);
            if ($xml === false) {
                throw new RuntimeException('No se encontró la hoja de datos dentro del Excel.');
            }

            $sheet = new SimpleXMLElement($xml);
            $sheet->registerXPathNamespace('m', self::NS);

            $filas = [];
            foreach ($sheet->xpath('//m:sheetData/m:row') as $row) {
                $fila = [];
                foreach ($row->children(self::NS)->c as $c) {
                    $attrs = $c->attributes();
                    $ref = (string) ($attrs['r'] ?? '');
                    $col = $this->indiceColumna(preg_replace('/\d+/', '', $ref));
                    $tipo = (string) ($attrs['t'] ?? '');
                    $hijos = $c->children(self::NS);

                    $valor = match ($tipo) {
                        's' => $compartidas[(int) $hijos->v] ?? null,
                        'inlineStr' => $this->textoNodo($hijos->is),
                        'b' => ((string) $hijos->v) === '1' ? 'SI' : 'NO',
                        default => isset($hijos->v) ? (string) $hijos->v : null,
                    };
                    $fila[$col] = $valor;
                }
                $filas[] = $fila;
            }

            return $filas;
        } finally {
            $zip->close();
        }
    }

    /** @return array{0:int, 1:array<int,string>} índice de la fila de encabezados y mapa columna => campo */
    private function detectarEncabezados(array $filas): array
    {
        foreach (array_slice($filas, 0, 15, true) as $i => $fila) {
            $mapa = [];
            foreach ($fila as $col => $texto) {
                $clave = preg_replace('/[^A-Z]/', '', Str::upper(Str::ascii((string) $texto)));
                if (isset(self::ENCABEZADOS[$clave]) && ! in_array(self::ENCABEZADOS[$clave], $mapa, true)) {
                    $mapa[$col] = self::ENCABEZADOS[$clave];
                }
            }

            if (in_array('equipo', $mapa, true) && count($mapa) >= 3) {
                return [$i, $mapa];
            }
        }

        throw new RuntimeException('No se encontraron los encabezados esperados (Equipo, Marca, Modelo, VIN, Motor, Registro / Placa, Tipo Combustible, Unidad).');
    }

    private function rutaHoja(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbook === false || $rels === false) {
            return 'xl/worksheets/sheet1.xml';
        }

        $wb = new SimpleXMLElement($workbook);
        $hojas = $wb->children(self::NS)->sheets->sheet ?? [];
        $elegida = null;
        foreach ($hojas as $sheet) {
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $elegida ??= $rid;
            if (Str::upper(trim((string) ($sheet->attributes()['name'] ?? ''))) === 'VEHICULOS') {
                $elegida = $rid;
                break;
            }
        }

        $rx = new SimpleXMLElement($rels);
        foreach ($rx->Relationship as $rel) {
            if ((string) $rel['Id'] === $elegida) {
                $target = ltrim((string) $rel['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /** @return array<int, string> */
    private function cadenasCompartidas(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $sst = new SimpleXMLElement($xml);
        $resultado = [];
        foreach ($sst->children(self::NS)->si as $si) {
            $resultado[] = $this->textoNodo($si);
        }

        return $resultado;
    }

    private function textoNodo(?SimpleXMLElement $nodo): string
    {
        if ($nodo === null) {
            return '';
        }
        $hijos = $nodo->children(self::NS);
        if (isset($hijos->t)) {
            return (string) $hijos->t;
        }
        $texto = '';
        foreach ($hijos->r ?? [] as $run) {
            $runHijos = $run->children(self::NS);
            if (isset($runHijos->t)) {
                $texto .= (string) $runHijos->t;
            }
        }

        return $texto;
    }

    private function indiceColumna(string $letras): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letras)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }

    private function limpiar(?string $valor): ?string
    {
        $valor = trim(preg_replace('/\s+/u', ' ', (string) $valor));

        return $valor === '' ? null : $valor;
    }

    private function normalizarEquipo(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        // Celdas numéricas: 10004534, 10004534.0 o 1.0004534E7
        if (is_numeric($valor)) {
            $valor = number_format((float) $valor, 0, '', '');
        }
        $valor = preg_replace('/\s+/', '', $valor);

        return $valor === '' ? null : Str::upper($valor);
    }

    private function normalizarOdometro(?string $valor): ?int
    {
        if ($valor === null) {
            return null;
        }
        $limpio = str_replace([',', ' '], '', trim($valor));
        if (is_numeric($limpio)) {
            $num = (int) round((float) $limpio);

            return $num >= 0 ? $num : null;
        }
        $digitos = preg_replace('/\D/', '', $valor);

        return $digitos === '' ? null : (int) $digitos;
    }
}
