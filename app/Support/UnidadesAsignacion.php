<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Catálogo de Unidades de Asignación (config/unidades.php) y utilidades para
 * relacionar el texto que viene del Excel (ej. "UDEP2/PN") con el valor oficial
 * del combo (ej. "UDEP2/ PN").
 */
class UnidadesAsignacion
{
    /** @return array<int, string> */
    public static function todas(): array
    {
        return config('unidades', []);
    }

    public static function normalizar(?string $valor): string
    {
        return preg_replace('/[^A-Z0-9\/\-.]/', '', Str::upper(Str::ascii((string) $valor)));
    }

    /** Devuelve el valor oficial del catálogo que corresponde al texto recibido, o null. */
    public static function coincidir(?string $valor): ?string
    {
        $buscado = self::normalizar($valor);
        if ($buscado === '') {
            return null;
        }

        foreach (self::todas() as $unidad) {
            if (self::normalizar($unidad) === $buscado) {
                return $unidad;
            }
        }

        // Tolerar separadores distintos (DNPSC-PN vs DNPSC/PN)
        $sinSeparadores = str_replace(['/', '-', '.'], '', $buscado);
        foreach (self::todas() as $unidad) {
            if (str_replace(['/', '-', '.'], '', self::normalizar($unidad)) === $sinSeparadores) {
                return $unidad;
            }
        }

        return null;
    }
}
