<?php

namespace App\Support;

/**
 * Generator QR Code SVG 100% offline (ISO/IEC 18004 Byte Mode, Version 1..4 EC Level L).
 * Mendukung hingga 78 byte (sangat cukup untuk kode nomor aset BAZNAS).
 */
class QrCodeSvg
{
    /**
     * Kapasitas Byte mode pada EC Level L & jumlah EC codewords per blok:
     * version => [size, totalDataCodewords, ecCodewords, alignmentCenter]
     */
    private const VERSIONS = [
        1 => ['size' => 21, 'data' => 19, 'ec' => 7, 'align' => null],
        2 => ['size' => 25, 'data' => 34, 'ec' => 10, 'align' => 18],
        3 => ['size' => 29, 'data' => 55, 'ec' => 15, 'align' => 22],
        4 => ['size' => 33, 'data' => 80, 'ec' => 20, 'align' => 26],
    ];

    public static function render(string $text): string
    {
        $bytes = substr($text, 0, 76);
        if ($bytes === '') {
            $bytes = 'BAZNAS';
        }

        $len = strlen($bytes);
        $version = 1;
        foreach (self::VERSIONS as $v => $meta) {
            if ($len + 2 <= $meta['data']) {
                $version = $v;

                break;
            }
        }

        $spec = self::VERSIONS[$version];
        $size = $spec['size'];
        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        // 1. Finder patterns + separators (top-left, top-right, bottom-left)
        self::placeFinder($matrix, $reserved, 0, 0, $size);
        self::placeFinder($matrix, $reserved, 0, $size - 7, $size);
        self::placeFinder($matrix, $reserved, $size - 7, 0, $size);

        // 2. Alignment pattern untuk v >= 2
        if ($spec['align'] !== null) {
            self::placeAlignment($matrix, $reserved, $spec['align'], $spec['align']);
        }

        // 3. Timing patterns
        for ($i = 8; $i < $size - 8; $i++) {
            $dark = ($i % 2) === 0;
            $matrix[6][$i] = $dark;
            $reserved[6][$i] = true;
            $matrix[$i][6] = $dark;
            $reserved[$i][6] = true;
        }

        // 4. Dark module + format info reservation
        $matrix[4 * $version + 9][8] = true;
        $reserved[4 * $version + 9][8] = true;
        for ($i = 0; $i <= 8; $i++) {
            if ($i !== 6) {
                $reserved[8][$i] = true;
                $reserved[$i][8] = true;
            }
        }
        for ($i = $size - 8; $i < $size; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }

        // 5. Encode data bits (Byte mode 0100 + 8-bit length + bytes + terminator + padding)
        $bits = '0100'.str_pad(decbin($len), 8, '0', STR_PAD_LEFT);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
        }

        $totalBits = $spec['data'] * 8;
        $bits .= str_repeat('0', min(4, max(0, $totalBits - strlen($bits))));
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        $padBytes = ['11101100', '00010001'];
        $pIdx = 0;
        while (strlen($bits) < $totalBits) {
            $bits .= $padBytes[$pIdx % 2];
            $pIdx++;
        }

        $dataCodewords = [];
        for ($i = 0; $i < $spec['data']; $i++) {
            $dataCodewords[] = bindec(substr($bits, $i * 8, 8));
        }

        $ecCodewords = self::reedSolomon($dataCodewords, $spec['ec']);
        $allCodewords = array_merge($dataCodewords, $ecCodewords);

        $stream = '';
        foreach ($allCodewords as $cw) {
            $stream .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        }

        // 6. Place data bits zig-zag + apply mask 0 ((row + col) % 2 == 0)
        $bitIdx = 0;
        $streamLen = strlen($stream);
        $col = $size - 1;
        $upward = true;
        while ($col > 0) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $size; $step++) {
                $r = $upward ? ($size - 1 - $step) : $step;
                foreach ([$col, $col - 1] as $c) {
                    if ($c >= 0 && ! $reserved[$r][$c]) {
                        $bit = $bitIdx < $streamLen ? ($stream[$bitIdx] === '1') : false;
                        $bitIdx++;
                        if ((($r + $c) % 2) === 0) {
                            $bit = ! $bit;
                        }
                        $matrix[$r][$c] = $bit;
                    }
                }
            }
            $col -= 2;
            $upward = ! $upward;
        }

        // 7. Format information untuk EC Level L (01) + Mask 0 (000) => 5-bit 01000 + BCH(15,5) ^ 0x5412 = 0x77C4 (111011111000100)
        $formatBits = '111011111000100';
        self::writeFormatBits($matrix, $formatBits, $size);

        $paths = '';
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $paths .= 'M'.($c + 2).','.($r + 2).'h1v1h-1z';
                }
            }
        }

        $viewSize = $size + 4;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$viewSize.' '.$viewSize.'" shape-rendering="crispEdges" class="w-full h-full">'
            .'<rect width="'.$viewSize.'" height="'.$viewSize.'" fill="#ffffff" />'
            .'<path d="'.$paths.'" fill="#111827" />'
            .'</svg>';
    }

    private static function placeFinder(array &$matrix, array &$reserved, int $row, int $col, int $size): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $row + $r;
                $cc = $col + $c;
                if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                    continue;
                }
                $inBox = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6);
                $dark = $inBox && (
                    $r === 0 || $r === 6 || $c === 0 || $c === 6
                    || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4)
                );
                $matrix[$rr][$cc] = $dark;
                $reserved[$rr][$cc] = true;
            }
        }
    }

    private static function placeAlignment(array &$matrix, array &$reserved, int $centerR, int $centerC): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $dark = max(abs($r), abs($c)) === 2 || ($r === 0 && $c === 0);
                $matrix[$centerR + $r][$centerC + $c] = $dark;
                $reserved[$centerR + $r][$centerC + $c] = true;
            }
        }
    }

    private static function writeFormatBits(array &$matrix, string $bits, int $size): void
    {
        // Top-left (0..7 horizontal, 8..14 vertical)
        $coords1 = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        // Bottom-left & Top-right
        $coords2 = [
            [$size - 1, 8], [$size - 2, 8], [$size - 3, 8], [$size - 4, 8], [$size - 5, 8], [$size - 6, 8], [$size - 7, 8],
            [8, $size - 8], [8, $size - 7], [8, $size - 6], [8, $size - 5], [8, $size - 4], [8, $size - 3], [8, $size - 2], [8, $size - 1],
        ];

        for ($i = 0; $i < 15; $i++) {
            $dark = $bits[$i] === '1';
            [$r1, $c1] = $coords1[$i];
            [$r2, $c2] = $coords2[$i];
            $matrix[$r1][$c1] = $dark;
            $matrix[$r2][$c2] = $dark;
        }
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private static function reedSolomon(array $data, int $ecCount): array
    {
        // Build GF(256) log/antilog tables dengan primitive poly 0x11D
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        $gfMul = static fn (int $a, int $b): int => ($a === 0 || $b === 0) ? 0 : $exp[$log[$a] + $log[$b]];

        // Generator polynomial derajat $ecCount
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = $exp[$i];
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= $gfMul($coef, $factor);
            }
            $gen = $next;
        }

        $rem = array_merge($data, array_fill(0, $ecCount, 0));
        $dataLen = count($data);
        for ($i = 0; $i < $dataLen; $i++) {
            $coef = $rem[$i];
            if ($coef !== 0) {
                for ($j = 1; $j <= $ecCount; $j++) {
                    $rem[$i + $j] ^= $gfMul($gen[$j], $coef);
                }
            }
        }

        return array_slice($rem, $dataLen);
    }
}
