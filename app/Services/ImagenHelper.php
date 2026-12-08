<?php

namespace App\Services;

use RuntimeException;

/**
 * Utilidades de imagen (GD): normaliza fotografías (DNI, tarjeta) a JPEG,
 * corrige la orientación EXIF, aplana la transparencia y limita el tamaño.
 */
class ImagenHelper
{
    public static function normalizarJpeg(string $binario, int $maxLado = 1600, int $calidad = 88): string
    {
        if (! function_exists('imagecreatefromstring')) {
            // Sin GD: solo se aceptan JPEG tal cual
            if (str_starts_with($binario, "\xFF\xD8")) {
                return $binario;
            }
            throw new RuntimeException('La extensión GD de PHP no está habilitada; no se pueden procesar imágenes PNG/WEBP.');
        }

        $img = @imagecreatefromstring($binario);
        if (! $img) {
            throw new RuntimeException('El archivo no es una imagen válida.');
        }

        $img = self::corregirOrientacion($img, $binario);

        $w = imagesx($img);
        $h = imagesy($img);
        $factor = min(1, $maxLado / max($w, $h));
        $nw = max(1, (int) round($w * $factor));
        $nh = max(1, (int) round($h * $factor));

        $salida = imagecreatetruecolor($nw, $nh);
        imagefill($salida, 0, 0, imagecolorallocate($salida, 255, 255, 255));
        imagealphablending($salida, true);
        imagecopyresampled($salida, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);

        ob_start();
        imagejpeg($salida, null, $calidad);
        imagedestroy($salida);

        return (string) ob_get_clean();
    }

    private static function corregirOrientacion(\GdImage $img, string $binario): \GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($binario, "\xFF\xD8")) {
            return $img;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($binario));
        $o = (int) ($exif['Orientation'] ?? 1);

        return match ($o) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
    }
}
