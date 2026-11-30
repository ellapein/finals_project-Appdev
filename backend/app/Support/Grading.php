<?php

namespace App\Support;

/**
 * Pure grading maths (no database, no framework) so it is easy to read, explain and test.
 */
class Grading
{
    /** Average rating (1–5) → percent. 5.0 = 100 %. */
    public static function peerPercent(float $average): float
    {
        return round(max(0.0, min(5.0, $average)) / 5 * 100, 2);
    }

    /**
     * Final percent = group × (100 − W)% + peer × W% + adjustment, kept between 0 and 100.
     * Returns null while the group grade or the peer score is still missing.
     */
    public static function finalPercent(?float $group, ?float $peer, int $weight, float $adjustment = 0.0): ?float
    {
        if ($group === null || $peer === null) {
            return null;
        }
        $w = max(0, min(100, $weight));
        $value = $group * (100 - $w) / 100 + $peer * $w / 100 + $adjustment;

        return round(max(0.0, min(100.0, $value)), 2);
    }

    /**
     * Percent → school grade equivalent.
     *
     * @param  array<int, array{min: int|float, grade: string}>  $scale
     * @return array{grade: string, result: string}|null
     */
    public static function equivalent(?float $percent, array $scale, string $failing = '5.00'): ?array
    {
        if ($percent === null) {
            return null;
        }
        usort($scale, fn (array $a, array $b) => $b['min'] <=> $a['min']);
        foreach ($scale as $step) {
            if ($percent >= $step['min']) {
                return ['grade' => $step['grade'], 'result' => 'Passed'];
            }
        }

        return ['grade' => $failing, 'result' => 'Failed'];
    }
}
