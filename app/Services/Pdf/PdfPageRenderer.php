<?php

namespace App\Services\Pdf;

use RuntimeException;

/**
 * Renderizador mínimo de la PRIMERA página de un PDF a imagen (GD).
 *
 * Está pensado para las tarjetas de abastecimiento generadas por el sistema
 * emisor (PDF sencillo: imágenes + textos). Soporta:
 *  - Imágenes FlateDecode (RGB / escala de grises, con o sin predictor PNG) y DCTDecode (JPEG)
 *  - Máscaras de transparencia (SMask)
 *  - Textos (Tj, TJ, ', ") con fuentes estándar, dibujados con DejaVu (TTF)
 *  - Matrices de transformación (cm, Tm, Td, TD, T*) y pila gráfica (q / Q)
 */
class PdfPageRenderer
{
    /** @var array<int, string> */
    private array $objetos = [];

    private string $fontsDir;

    public function __construct(private string $pdf)
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('La extensión GD de PHP no está habilitada.');
        }
        $this->fontsDir = base_path('vendor/dompdf/dompdf/lib/fonts');
        $this->indexarObjetos();
    }

    /** Devuelve la primera página como JPEG (binario). */
    public function primeraPaginaJpeg(int $anchoPx = 1200, int $calidad = 90): string
    {
        $pagina = $this->primeraPagina();
        if ($pagina === null) {
            throw new RuntimeException('No se encontró ninguna página en el PDF.');
        }

        $dictPagina = $this->diccionario($pagina);
        $mediaBox = $this->mediaBox($pagina);
        [$x0, $y0, $x1, $y1] = $mediaBox;
        $anchoPt = max(1, $x1 - $x0);
        $altoPt = max(1, $y1 - $y0);
        $escala = $anchoPx / $anchoPt;
        $altoPx = (int) round($altoPt * $escala);

        $lienzo = imagecreatetruecolor($anchoPx, $altoPx);
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagealphablending($lienzo, true);

        $recursos = $this->recursos($pagina);
        $contenido = $this->contenidoPagina($dictPagina);

        $this->interpretar($contenido, $recursos, $lienzo, [
            'escala' => $escala, 'x0' => $x0, 'y1' => $y1,
        ]);

        ob_start();
        imagejpeg($lienzo, null, $calidad);
        imagedestroy($lienzo);

        return (string) ob_get_clean();
    }

    // ------------------------------------------------------------------
    // Estructura del PDF
    // ------------------------------------------------------------------

    private function indexarObjetos(): void
    {
        if (! preg_match_all('/(\d+)\s+\d+\s+obj\b/', $this->pdf, $m, PREG_OFFSET_CAPTURE)) {
            throw new RuntimeException('El archivo no parece ser un PDF válido.');
        }
        foreach ($m[1] as $i => [$num, $pos]) {
            $inicio = $m[0][$i][1] + strlen($m[0][$i][0]);
            $fin = strpos($this->pdf, 'endobj', $inicio);
            if ($fin === false) {
                continue;
            }
            $this->objetos[(int) $num] = substr($this->pdf, $inicio, $fin - $inicio);
        }
    }

    private function diccionario(string $cuerpo): string
    {
        $pos = $this->posStream($cuerpo);

        return $pos === null ? $cuerpo : substr($cuerpo, 0, $pos);
    }

    private function posStream(string $cuerpo): ?int
    {
        return preg_match('/>>\s*stream\r?\n/', $cuerpo, $m, PREG_OFFSET_CAPTURE)
            ? $m[0][1] + strlen($m[0][0]) : null;
    }

    private function streamCrudo(string $cuerpo): string
    {
        $pos = $this->posStream($cuerpo);
        if ($pos === null) {
            return '';
        }
        $dict = $this->diccionario($cuerpo);
        $largo = null;
        if (preg_match('/\/Length\s+(\d+)\s+(\d+)\s+R/', $dict, $r)) {
            $largo = (int) trim($this->objetos[(int) $r[1]] ?? '');
        } elseif (preg_match('/\/Length\s+(\d+)/', $dict, $r)) {
            $largo = (int) $r[1];
        }

        if ($largo && $pos + $largo <= strlen($cuerpo)) {
            return substr($cuerpo, $pos, $largo);
        }

        $fin = strrpos($cuerpo, 'endstream');

        return rtrim(substr($cuerpo, $pos, ($fin === false ? strlen($cuerpo) : $fin) - $pos), "\r\n");
    }

    private function streamDecodificado(string $cuerpo): string
    {
        $crudo = $this->streamCrudo($cuerpo);
        if (str_contains($this->diccionario($cuerpo), '/FlateDecode')) {
            return $this->inflar($crudo);
        }

        return $crudo;
    }

    private function inflar(string $datos): string
    {
        $r = @gzuncompress($datos);
        if ($r === false) {
            $r = @gzinflate(substr($datos, 2));
        }
        if ($r === false) {
            throw new RuntimeException('No se pudo descomprimir un flujo del PDF.');
        }

        return $r;
    }

    private function ref(string $texto, string $clave): ?int
    {
        return preg_match('/\/'.$clave.'\s+(\d+)\s+\d+\s+R/', $texto, $m) ? (int) $m[1] : null;
    }

    private function primeraPagina(): ?string
    {
        // Buscar el nodo raíz /Pages y descender por /Kids
        $raiz = null;
        foreach ($this->objetos as $num => $cuerpo) {
            $dict = $this->diccionario($cuerpo);
            if (preg_match('/\/Type\s*\/Catalog/', $dict) && ($p = $this->ref($dict, 'Pages')) !== null) {
                $raiz = $p;
                break;
            }
        }

        $actual = $raiz;
        for ($i = 0; $actual !== null && $i < 20; $i++) {
            $dict = $this->diccionario($this->objetos[$actual] ?? '');
            if (preg_match('/\/Type\s*\/Page\b(?!s)/', $dict)) {
                return $this->objetos[$actual];
            }
            $actual = preg_match('/\/Kids\s*\[\s*(\d+)\s+\d+\s+R/', $dict, $m) ? (int) $m[1] : null;
        }

        // Respaldo: primer objeto /Type /Page
        foreach ($this->objetos as $cuerpo) {
            if (preg_match('/\/Type\s*\/Page\b(?!s)/', $this->diccionario($cuerpo))) {
                return $cuerpo;
            }
        }

        return null;
    }

    /** @return array{0:float,1:float,2:float,3:float} */
    private function mediaBox(string $pagina): array
    {
        if (preg_match('/\/MediaBox\s*\[\s*([\d.\-]+)\s+([\d.\-]+)\s+([\d.\-]+)\s+([\d.\-]+)\s*\]/', $pagina, $m)) {
            return [(float) $m[1], (float) $m[2], (float) $m[3], (float) $m[4]];
        }

        return [0, 0, 612, 792];
    }

    /** @return array{xobjects: array<string,int>, fonts: array<string,int>} */
    private function recursos(string $pagina): array
    {
        $dict = $this->diccionario($pagina);
        $res = ($r = $this->ref($dict, 'Resources')) !== null
            ? $this->diccionario($this->objetos[$r] ?? '')
            : $dict;

        return [
            'xobjects' => $this->subdiccionarioRefs($res, 'XObject'),
            'fonts' => $this->subdiccionarioRefs($res, 'Font'),
        ];
    }

    /** @return array<string,int> */
    private function subdiccionarioRefs(string $dict, string $clave): array
    {
        $contenido = null;
        if (($r = $this->ref($dict, $clave)) !== null) {
            $contenido = $this->diccionario($this->objetos[$r] ?? '');
        } elseif (preg_match('/\/'.$clave.'\s*<<(.*?)>>/s', $dict, $m)) {
            $contenido = $m[1];
        }

        $refs = [];
        if ($contenido !== null && preg_match_all('/\/([^\s\/<>\[\]]+)\s+(\d+)\s+\d+\s+R/', $contenido, $mm, PREG_SET_ORDER)) {
            foreach ($mm as $x) {
                $refs[$x[1]] = (int) $x[2];
            }
        }

        return $refs;
    }

    private function contenidoPagina(string $dictPagina): string
    {
        $nums = [];
        if (preg_match('/\/Contents\s*\[(.*?)\]/s', $dictPagina, $m)) {
            preg_match_all('/(\d+)\s+\d+\s+R/', $m[1], $mm);
            $nums = array_map('intval', $mm[1]);
        } elseif (($r = $this->ref($dictPagina, 'Contents')) !== null) {
            $nums = [$r];
        }

        $contenido = '';
        foreach ($nums as $n) {
            if (isset($this->objetos[$n])) {
                $contenido .= $this->streamDecodificado($this->objetos[$n])."\n";
            }
        }

        return $contenido;
    }

    // ------------------------------------------------------------------
    // Intérprete del flujo de contenido
    // ------------------------------------------------------------------

    private function interpretar(string $contenido, array $recursos, \GdImage $lienzo, array $dev): void
    {
        $ctm = [1, 0, 0, 1, 0, 0];
        $pila = [];
        $tm = $tlm = [1, 0, 0, 1, 0, 0];
        $fuente = null;
        $tamano = 12;
        $interlineado = 0;
        $operandos = [];

        foreach ($this->tokens($contenido) as $tok) {
            if ($tok['t'] !== 'op') {
                $operandos[] = $tok;
                continue;
            }

            $op = $tok['v'];
            $num = fn (int $i) => (float) ($operandos[$i]['v'] ?? 0);

            switch ($op) {
                case 'q':
                    $pila[] = $ctm;
                    break;
                case 'Q':
                    $ctm = array_pop($pila) ?? [1, 0, 0, 1, 0, 0];
                    break;
                case 'cm':
                    if (count($operandos) >= 6) {
                        $ctm = $this->mult([$num(0), $num(1), $num(2), $num(3), $num(4), $num(5)], $ctm);
                    }
                    break;
                case 'BT':
                    $tm = $tlm = [1, 0, 0, 1, 0, 0];
                    break;
                case 'Tf':
                    $fuente = $operandos[0]['v'] ?? null;
                    $tamano = $num(1) ?: 12;
                    break;
                case 'TL':
                    $interlineado = $num(0);
                    break;
                case 'Tm':
                    $tm = $tlm = [$num(0), $num(1), $num(2), $num(3), $num(4), $num(5)];
                    break;
                case 'Td':
                case 'TD':
                    if ($op === 'TD') {
                        $interlineado = -$num(1);
                    }
                    $tlm = $this->mult([1, 0, 0, 1, $num(0), $num(1)], $tlm);
                    $tm = $tlm;
                    break;
                case 'T*':
                    $tlm = $this->mult([1, 0, 0, 1, 0, -$interlineado], $tlm);
                    $tm = $tlm;
                    break;
                case "'":
                case '"':
                case 'Tj':
                case 'TJ':
                    if ($op === "'" || $op === '"') {
                        $tlm = $this->mult([1, 0, 0, 1, 0, -$interlineado], $tlm);
                        $tm = $tlm;
                    }
                    $texto = $this->textoOperandos($operandos);
                    if ($texto !== '') {
                        $avance = $this->dibujarTexto($lienzo, $dev, $texto, $tamano, $this->mult($tm, $ctm),
                            $this->esNegrita($fuente, $recursos), $this->esSerif($fuente, $recursos));
                        $tm = $this->mult([1, 0, 0, 1, $avance, 0], $tm);
                    }
                    break;
                case 'Do':
                    $nombre = $operandos[0]['v'] ?? null;
                    if ($nombre !== null && isset($recursos['xobjects'][$nombre])) {
                        $this->dibujarXObject($lienzo, $dev, $recursos['xobjects'][$nombre], $ctm);
                    }
                    break;
            }

            $operandos = [];
        }
    }

    /** Producto de matrices PDF [a b c d e f] (A × B). */
    private function mult(array $a, array $b): array
    {
        return [
            $a[0] * $b[0] + $a[1] * $b[2],
            $a[0] * $b[1] + $a[1] * $b[3],
            $a[2] * $b[0] + $a[3] * $b[2],
            $a[2] * $b[1] + $a[3] * $b[3],
            $a[4] * $b[0] + $a[5] * $b[2] + $b[4],
            $a[4] * $b[1] + $a[5] * $b[3] + $b[5],
        ];
    }

    private function aPixel(array $dev, float $x, float $y): array
    {
        return [($x - $dev['x0']) * $dev['escala'], ($dev['y1'] - $y) * $dev['escala']];
    }

    /** @return \Generator<array{t:string,v:mixed}> */
    private function tokens(string $s): \Generator
    {
        $n = strlen($s);
        $i = 0;
        while ($i < $n) {
            $c = $s[$i];
            if (ctype_space($c)) {
                $i++;
                continue;
            }
            if ($c === '%') { // comentario
                while ($i < $n && $s[$i] !== "\n" && $s[$i] !== "\r") {
                    $i++;
                }
                continue;
            }
            if ($c === '/') {
                $j = $i + 1;
                while ($j < $n && ! ctype_space($s[$j]) && strpos('/[]<>()%{}', $s[$j]) === false) {
                    $j++;
                }
                yield ['t' => 'name', 'v' => substr($s, $i + 1, $j - $i - 1)];
                $i = $j;
                continue;
            }
            if ($c === '(') {
                $nivel = 1;
                $j = $i + 1;
                $buf = '';
                while ($j < $n && $nivel > 0) {
                    $ch = $s[$j];
                    if ($ch === '\\' && $j + 1 < $n) {
                        $sig = $s[$j + 1];
                        $map = ['n' => "\n", 'r' => "\r", 't' => "\t", 'b' => "\x08", 'f' => "\f", '(' => '(', ')' => ')', '\\' => '\\'];
                        if (isset($map[$sig])) {
                            $buf .= $map[$sig];
                            $j += 2;
                        } elseif (ctype_digit($sig)) {
                            $oct = '';
                            $k = $j + 1;
                            while ($k < $n && strlen($oct) < 3 && $s[$k] >= '0' && $s[$k] <= '7') {
                                $oct .= $s[$k++];
                            }
                            $buf .= chr(octdec($oct) & 0xFF);
                            $j = $k;
                        } else {
                            $j += 2;
                        }
                        continue;
                    }
                    if ($ch === '(') {
                        $nivel++;
                    } elseif ($ch === ')') {
                        $nivel--;
                        if ($nivel === 0) {
                            break;
                        }
                    }
                    $buf .= $ch;
                    $j++;
                }
                yield ['t' => 'str', 'v' => $buf];
                $i = $j + 1;
                continue;
            }
            if ($c === '<' && ($s[$i + 1] ?? '') === '<') {
                yield ['t' => 'dict', 'v' => '<<'];
                $i += 2;
                continue;
            }
            if ($c === '>' && ($s[$i + 1] ?? '') === '>') {
                yield ['t' => 'dict', 'v' => '>>'];
                $i += 2;
                continue;
            }
            if ($c === '<') {
                $j = strpos($s, '>', $i);
                $j = $j === false ? $n : $j;
                $hex = preg_replace('/[^0-9A-Fa-f]/', '', substr($s, $i + 1, $j - $i - 1));
                if (strlen($hex) % 2) {
                    $hex .= '0';
                }
                yield ['t' => 'str', 'v' => (string) hex2bin($hex)];
                $i = $j + 1;
                continue;
            }
            if ($c === '[' || $c === ']') {
                yield ['t' => $c, 'v' => $c];
                $i++;
                continue;
            }
            $j = $i;
            while ($j < $n && ! ctype_space($s[$j]) && strpos('/[]<>()%', $s[$j]) === false) {
                $j++;
            }
            if ($j === $i) {
                $i++;
                continue;
            }
            $palabra = substr($s, $i, $j - $i);
            yield is_numeric($palabra) ? ['t' => 'num', 'v' => (float) $palabra] : ['t' => 'op', 'v' => $palabra];
            $i = $j;
        }
    }

    private function textoOperandos(array $operandos): string
    {
        $texto = '';
        foreach ($operandos as $o) {
            if ($o['t'] === 'str') {
                $texto .= $o['v'];
            } elseif ($o['t'] === 'num' && $o['v'] < -200) {
                $texto .= ' '; // separación amplia dentro de TJ
            }
        }
        // Las fuentes estándar usan WinAnsiEncoding
        $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');

        return preg_match('/[\x00-\x08\x0E-\x1F]/', $texto) ? '' : $texto;
    }

    private function nombreFuente(?string $recurso, array $recursos): string
    {
        if ($recurso === null || ! isset($recursos['fonts'][$recurso])) {
            return '';
        }
        $dict = $this->diccionario($this->objetos[$recursos['fonts'][$recurso]] ?? '');

        return preg_match('/\/BaseFont\s*\/([^\s\/<>\[\]]+)/', $dict, $m) ? $m[1] : '';
    }

    private function esNegrita(?string $recurso, array $recursos): bool
    {
        return (bool) preg_match('/bold|black|heavy/i', $this->nombreFuente($recurso, $recursos));
    }

    private function esSerif(?string $recurso, array $recursos): bool
    {
        return (bool) preg_match('/times|serif|georgia|garamond|roman/i', $this->nombreFuente($recurso, $recursos));
    }

    /** Dibuja el texto y devuelve el avance horizontal en unidades de texto. */
    private function dibujarTexto(\GdImage $lienzo, array $dev, string $texto, float $tamano, array $trm, bool $negrita, bool $serif): float
    {
        $familia = $serif ? 'DejaVuSerif' : 'DejaVuSans';
        $archivo = $this->fontsDir.DIRECTORY_SEPARATOR.$familia.($negrita ? '-Bold' : '').'.ttf';
        if (! is_file($archivo)) {
            return 0;
        }

        $factor = sqrt($trm[2] ** 2 + $trm[3] ** 2) ?: 1;
        $alturaPx = $tamano * $factor * $dev['escala'];
        $puntosGd = $alturaPx * 72 / 96; // GD trabaja a 96 dpi
        [$px, $py] = $this->aPixel($dev, $trm[4], $trm[5]);

        $negro = imagecolorallocate($lienzo, 0, 0, 0);
        $caja = imagettftext($lienzo, $puntosGd, 0, (int) round($px), (int) round($py), $negro, $archivo, $texto);
        $anchoPx = $caja ? abs($caja[2] - $caja[0]) : 0;

        $escalaX = sqrt($trm[0] ** 2 + $trm[1] ** 2) ?: 1;

        return $anchoPx / ($dev['escala'] * $escalaX);
    }

    private function dibujarXObject(\GdImage $lienzo, array $dev, int $num, array $ctm): void
    {
        $cuerpo = $this->objetos[$num] ?? null;
        if ($cuerpo === null) {
            return;
        }
        $dict = $this->diccionario($cuerpo);
        if (! preg_match('/\/Subtype\s*\/Image/', $dict)) {
            return; // Form XObjects no requeridos para la tarjeta
        }

        $img = $this->decodificarImagen($cuerpo);
        if ($img === null) {
            return;
        }

        if (($sm = $this->ref($dict, 'SMask')) !== null && isset($this->objetos[$sm])) {
            $mascara = $this->decodificarImagen($this->objetos[$sm], true);
            if ($mascara !== null) {
                $img = $this->aplicarMascara($img, $mascara);
            }
        }

        // Esquinas del cuadrado unitario en espacio de dispositivo
        [$xa, $ya] = $this->aPixel($dev, $ctm[4] + $ctm[2], $ctm[5] + $ctm[3]); // (0,1) = esquina superior izquierda de la imagen
        [$xb, $yb] = $this->aPixel($dev, $ctm[4] + $ctm[0], $ctm[5] + $ctm[1]); // (1,0) = esquina inferior derecha

        if ($xb < $xa) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }
        if ($yb < $ya) {
            imageflip($img, IMG_FLIP_VERTICAL);
        }

        $dx = (int) round(min($xa, $xb));
        $dy = (int) round(min($ya, $yb));
        $dw = (int) round(abs($xb - $xa));
        $dh = (int) round(abs($yb - $ya));
        if ($dw > 0 && $dh > 0) {
            imagecopyresampled($lienzo, $img, $dx, $dy, 0, 0, $dw, $dh, imagesx($img), imagesy($img));
        }
        imagedestroy($img);
    }

    private function decodificarImagen(string $cuerpo, bool $comoMascara = false): ?\GdImage
    {
        $dict = $this->diccionario($cuerpo);
        $crudo = $this->streamCrudo($cuerpo);

        if (str_contains($dict, '/DCTDecode')) {
            return @imagecreatefromstring($crudo) ?: null;
        }
        if (! str_contains($dict, '/FlateDecode')) {
            return null;
        }

        preg_match('/\/Width\s+(\d+)/', $dict, $w);
        preg_match('/\/Height\s+(\d+)/', $dict, $h);
        preg_match('/\/BitsPerComponent\s+(\d+)/', $dict, $b);
        $ancho = (int) ($w[1] ?? 0);
        $alto = (int) ($h[1] ?? 0);
        if ($ancho <= 0 || $alto <= 0 || (int) ($b[1] ?? 8) !== 8) {
            return null;
        }

        $canales = ($comoMascara || str_contains($dict, '/DeviceGray')) ? 1 : 3;
        if (preg_match('/\/ColorSpace\s+(\d+)\s+\d+\s+R/', $dict, $cs)) {
            $csDict = $this->objetos[(int) $cs[1]] ?? '';
            if (preg_match('/\/N\s+1\b/', $csDict) || str_contains($csDict, 'DeviceGray')) {
                $canales = 1;
            }
        }
        if (str_contains($dict, '/Indexed')) {
            return null;
        }

        $predictor = 1;
        $parms = $dict;
        if (($dp = $this->ref($dict, 'DecodeParms')) !== null) {
            $parms = $this->objetos[$dp] ?? '';
        }
        if (preg_match('/\/Predictor\s+(\d+)/', $parms, $p)) {
            $predictor = (int) $p[1];
        }

        if ($predictor >= 10) {
            // Los datos ya vienen filtrados por filas como en PNG: se envuelven tal cual
            $idat = $crudo;
        } else {
            $datos = $this->inflar($crudo);
            $filaBytes = $ancho * $canales;
            if (strlen($datos) < $filaBytes * $alto) {
                return null;
            }
            $filas = '';
            for ($y = 0; $y < $alto; $y++) {
                $filas .= "\0".substr($datos, $y * $filaBytes, $filaBytes);
            }
            $idat = gzcompress($filas);
        }

        $chunk = fn (string $tipo, string $d) => pack('N', strlen($d)).$tipo.$d.pack('N', crc32($tipo.$d));
        $png = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $ancho, $alto, 8, $canales === 1 ? 0 : 2, 0, 0, 0))
            .$chunk('IDAT', $idat)
            .$chunk('IEND', '');

        $img = @imagecreatefromstring($png);
        if (! $img) {
            return null;
        }
        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }

        return $img;
    }

    private function aplicarMascara(\GdImage $img, \GdImage $mascara): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        if (imagesx($mascara) !== $w || imagesy($mascara) !== $h) {
            $esc = imagecreatetruecolor($w, $h);
            imagecopyresampled($esc, $mascara, 0, 0, 0, 0, $w, $h, imagesx($mascara), imagesy($mascara));
            imagedestroy($mascara);
            $mascara = $esc;
        }

        $salida = imagecreatetruecolor($w, $h);
        imagealphablending($salida, false);
        imagesavealpha($salida, true);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $a = imagecolorat($mascara, $x, $y) & 0xFF; // gris
                $rgb = imagecolorat($img, $x, $y) & 0xFFFFFF;
                imagesetpixel($salida, $x, $y, ((127 - ($a >> 1)) << 24) | $rgb);
            }
        }

        imagedestroy($img);
        imagedestroy($mascara);
        imagealphablending($salida, true);

        return $salida;
    }
}
