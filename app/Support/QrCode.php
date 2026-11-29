<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Generator QR versi 1-3, level koreksi L, mask 0, mode byte.
 * Cukup untuk kode booking pendek dan tidak memerlukan layanan eksternal.
 */
final class QrCode
{
    /** @var array<int, array{size: int, data: int, ecc: int}> */
    private const VERSIONS = [
        1 => ['size' => 21, 'data' => 19, 'ecc' => 7],
        2 => ['size' => 25, 'data' => 34, 'ecc' => 10],
        3 => ['size' => 29, 'data' => 55, 'ecc' => 15],
    ];

    public static function svg(string $value, int $scale = 4, int $margin = 2): string
    {
        $matrix = self::matrix($value);
        $modules = count($matrix) + (2 * $margin);
        $pixels = $modules * $scale;
        $label = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        $svg = [
            '<svg xmlns="http://www.w3.org/2000/svg" width="'.$pixels.'" height="'.$pixels
                .'" viewBox="0 0 '.$pixels.' '.$pixels.'" role="img" aria-label="QR kode booking '.$label.'">',
            '<rect width="'.$pixels.'" height="'.$pixels.'" fill="#ffffff"/>',
        ];

        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $svg[] = '<rect x="'.(($x + $margin) * $scale).'" y="'.(($y + $margin) * $scale)
                        .'" width="'.$scale.'" height="'.$scale.'" fill="#0f172a"/>';
                }
            }
        }

        $svg[] = '</svg>';

        return implode('', $svg);
    }

    /** @return array<int, array<int, bool>> */
    public static function matrix(string $value): array
    {
        $bytes = array_values(unpack('C*', $value) ?: []);
        if ($bytes === []) {
            throw new InvalidArgumentException('Kode QR tidak boleh kosong.');
        }

        $version = null;
        foreach (self::VERSIONS as $number => $spec) {
            if ((4 + 8 + (count($bytes) * 8)) <= ($spec['data'] * 8)) {
                $version = $number;
                break;
            }
        }

        if ($version === null) {
            throw new InvalidArgumentException('Kode terlalu panjang untuk generator QR lokal.');
        }

        $spec = self::VERSIONS[$version];
        $data = self::dataCodewords($bytes, $spec['data']);
        $codewords = array_merge($data, self::reedSolomon($data, $spec['ecc']));
        $bits = implode('', array_map(
            fn (int $byte) => str_pad(decbin($byte), 8, '0', STR_PAD_LEFT),
            $codewords
        ));

        $size = $spec['size'];
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $reserved = array_fill(0, $size, array_fill(0, $size, false));

        $setFunction = function (int $x, int $y, bool $dark) use (&$modules, &$reserved, $size): void {
            if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) {
                return;
            }
            $modules[$y][$x] = $dark;
            $reserved[$y][$x] = true;
        };

        for ($i = 0; $i < $size; $i++) {
            $setFunction(6, $i, $i % 2 === 0);
            $setFunction($i, 6, $i % 2 === 0);
        }

        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$centerX, $centerY]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $distance = max(abs($dx), abs($dy));
                    $setFunction($centerX + $dx, $centerY + $dy, $distance !== 2 && $distance !== 4);
                }
            }
        }

        if ($version >= 2) {
            $center = $size - 7;
            if (! $reserved[$center][$center]) {
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $distance = max(abs($dx), abs($dy));
                        $setFunction($center + $dx, $center + $dy, $distance !== 1);
                    }
                }
            }
        }

        self::drawFormatBits($setFunction, $size);

        $bitIndex = 0;
        $right = $size - 1;
        $upward = true;
        $bitCount = strlen($bits);

        while ($right > 0) {
            if ($right === 6) {
                $right--;
            }

            for ($vertical = 0; $vertical < $size; $vertical++) {
                $y = $upward ? $size - 1 - $vertical : $vertical;

                for ($column = 0; $column < 2; $column++) {
                    $x = $right - $column;
                    if ($reserved[$y][$x]) {
                        continue;
                    }

                    $dark = $bitIndex < $bitCount ? $bits[$bitIndex] === '1' : false;
                    $bitIndex++;
                    if (($y + $x) % 2 === 0) {
                        $dark = ! $dark;
                    }
                    $modules[$y][$x] = $dark;
                }
            }

            $upward = ! $upward;
            $right -= 2;
        }

        return $modules;
    }

    /** @param array<int, int> $bytes */
    private static function dataCodewords(array $bytes, int $capacity): array
    {
        $bits = '0100'.str_pad(decbin(count($bytes)), 8, '0', STR_PAD_LEFT);
        foreach ($bytes as $byte) {
            $bits .= str_pad(decbin($byte), 8, '0', STR_PAD_LEFT);
        }

        $capacityBits = $capacity * 8;
        if (strlen($bits) > $capacityBits) {
            throw new InvalidArgumentException('Data QR melebihi kapasitas.');
        }

        $bits .= str_repeat('0', min(4, $capacityBits - strlen($bits)));
        while (strlen($bits) % 8 !== 0) {
            $bits .= '0';
        }

        $codewords = [];
        foreach (str_split($bits, 8) as $chunk) {
            $codewords[] = bindec($chunk);
        }

        $pad = [0xEC, 0x11];
        $index = 0;
        while (count($codewords) < $capacity) {
            $codewords[] = $pad[$index % 2];
            $index++;
        }

        return $codewords;
    }

    /** @param array<int, int> $data */
    private static function reedSolomon(array $data, int $degree): array
    {
        $generator = self::generatorPolynomial($degree);
        $result = array_fill(0, $degree, 0);

        foreach ($data as $byte) {
            $factor = $byte ^ $result[0];
            array_shift($result);
            $result[] = 0;

            for ($i = 0; $i < $degree; $i++) {
                $result[$i] ^= self::multiply($generator[$i], $factor);
            }
        }

        return $result;
    }

    /** @return array<int, int> */
    private static function generatorPolynomial(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::multiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::multiply($root, 0x02);
        }

        return $result;
    }

    private static function multiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1);
            if (($z & 0x100) !== 0) {
                $z ^= 0x11D;
            }
            $z &= 0xFF;
            if ((($y >> $i) & 1) === 1) {
                $z ^= $x;
            }
        }

        return $z;
    }

    /** @param callable(int, int, bool): void $setFunction */
    private static function drawFormatBits(callable $setFunction, int $size): void
    {
        $data = (1 << 3) | 0; // Level L (01) + mask 0 (000).
        $remainder = $data;
        for ($i = 0; $i < 10; $i++) {
            $remainder = ($remainder << 1) ^ ((($remainder >> 9) & 1) * 0x537);
        }
        $bits = (($data << 10) | $remainder) ^ 0x5412;
        $bit = fn (int $index) => (($bits >> $index) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $setFunction(8, $i, $bit($i));
        }
        $setFunction(8, 7, $bit(6));
        $setFunction(8, 8, $bit(7));
        $setFunction(7, 8, $bit(8));
        for ($i = 9; $i <= 14; $i++) {
            $setFunction(14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i <= 7; $i++) {
            $setFunction($size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i <= 14; $i++) {
            $setFunction(8, $size - 15 + $i, $bit($i));
        }
        $setFunction(8, $size - 8, true);
    }
}
