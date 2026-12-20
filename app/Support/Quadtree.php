<?php

namespace App\Support;

/**
 * Deterministic quadtree subdivision of a 100 x 100 field.
 *
 * Used for the "resolve" mask laid over images: each leaf is a cell that
 * clears in a seeded order, the way a progressive image settles.
 */
class Quadtree
{
    /**
     * @return list<array{0: float, 1: float, 2: float, 3: float, 4: int}> x, y, width, height, order
     */
    public static function cells(string $seed, int $depth = 4): array
    {
        $leaves = [];
        self::split($seed, 0.0, 0.0, 100.0, 0, max(1, min($depth, 6)), $leaves);

        $order = range(0, count($leaves) - 1);
        usort($order, fn (int $a, int $b) => self::noise($seed, 'order', $a) <=> self::noise($seed, 'order', $b));

        foreach ($order as $rank => $index) {
            $leaves[$index][4] = $rank;
        }

        return $leaves;
    }

    private static function split(string $seed, float $x, float $y, float $size, int $level, int $depth, array &$leaves): void
    {
        $chance = [1.0, 0.92, 0.62, 0.38, 0.22, 0.12][$level] ?? 0.0;
        if ($level < $depth && self::noise($seed, "{$x}:{$y}", $level) < $chance) {
            $half = $size / 2;
            self::split($seed, $x, $y, $half, $level + 1, $depth, $leaves);
            self::split($seed, $x + $half, $y, $half, $level + 1, $depth, $leaves);
            self::split($seed, $x, $y + $half, $half, $level + 1, $depth, $leaves);
            self::split($seed, $x + $half, $y + $half, $half, $level + 1, $depth, $leaves);

            return;
        }

        $leaves[] = [round($x, 3), round($y, 3), round($size, 3), round($size, 3), 0];
    }

    private static function noise(string $seed, string $key, int $salt): float
    {
        return hexdec(substr(hash('crc32b', "{$seed}|{$key}|{$salt}"), 0, 6)) / 0xFFFFFF;
    }
}
