<?php

namespace App\Support;

/** Depth-sorted transverse cuts through the studio's parametric specimens. */
final class StudioPrint
{
    public static function paths(string $mode, string $seed): array
    {
        $phase = (crc32($seed) % 4096) * M_PI / 2048;
        $angle = -.29 + .12 * sin($phase);
        $layers = [];

        $cosView = cos($angle);
        $sinView = sin($angle);

        for ($i = 0; $i < 53; $i++) {
            $t = $i / 52;
            $z = 2 * $t - 1;
            $wave = sin(M_PI * $t);
            $twist = match ($mode) {
                'routing' => .22 + 1.10 * $t,
                'orbit' => 2.9 * $t,
                'signal' => 1.5 * $t,
                default => 1.85 * $t,
            };

            $cosTwist = cos($twist);
            $sinTwist = sin($twist);

            // Each cut has an aperture. Keeping the inner contour coarser than the
            // outer contour gives the cavity its own pitched, faceted linework.
            $path = '';
            foreach ([36, 20] as $ring => $samples) {
                $points = [];
                for ($j = 0; $j < $samples; $j++) {
                    $a = 2 * M_PI * $j / $samples;
                    $c = cos($a);
                    $s = sin($a);
                    [$x, $y, $offsetX, $offsetY] = match ($mode) {
                        'routing' => [
                            81 * self::signedRoot($c), 85 * self::signedRoot($s),
                            92 * $z, 13 * cos(3 * M_PI * $t + .2 * $phase),
                        ],
                        'orbit' => [
                            (88 + 32 * cos(3 * $a)) * $c, (88 + 32 * cos(3 * $a)) * $s,
                            50 * $z, 23 * sin(2 * M_PI * $t),
                        ],
                        'signal' => [
                            (48 + 32 * $wave + 8 * sin(6 * M_PI * $t)) * $c,
                            (62 + 26 * $wave) * $s,
                            143 * $z, 26 * sin(2.5 * M_PI * $t + .25 * $phase),
                        ],
                        'section' => [
                            (80 + 23 * cos(3 * $a + $phase)) * $c,
                            (76 + 22 * cos(3 * $a + $phase)) * $s,
                            72 * $z, -36 * $z,
                        ],
                        default => [
                            (110 - 48 * $t + 19 * cos(5 * $a + 3 * $t) + 14 * $wave) * $c,
                            (77 - 32 * $t + 19 * cos(5 * $a + 3 * $t)) * $s,
                            42 * $z, -37 * $z,
                        ],
                    };
                    if ($ring === 1) {
                        $x = .59 * $x + 7 * $wave;
                        $y = .63 * $y;
                    }
                    $u = $x * $cosTwist - $y * $sinTwist;
                    $v = $x * $sinTwist + $y * $cosTwist;
                    $u = $offsetX + $u * ($mode === 'signal' ? .44 : .88);
                    $v = $offsetY + .77 * $v;
                    $points[] = ((int) round(250 + .92 * ($u * $cosView - $v * $sinView))) . ',' .
                        ((int) round(120 + .83 * ($u * $sinView + $v * $cosView)));
                }
                $path .= 'M' . implode(' ', $points) . 'Z';
            }
            $layers[] = $path;
        }

        return $layers;
    }

    private static function signedRoot(float $value): float
    {
        return ($value < 0 ? -1 : 1) * sqrt(abs($value));
    }
}
