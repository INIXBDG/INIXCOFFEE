<?php

namespace App\Support\KPI;

class AchievementCalculator
{
    public const INVERSE_ROUTES = [
        'persentase gap kompetensi tim terhadap standar skill',
    ];

    public static function isInverse(?string $route): bool
    {
        return in_array(strtolower(trim((string) $route)), self::INVERSE_ROUTES, true);
    }

    /**
     *
     * @param bool|null
     *                           
     */
    public static function toAchievement(
        $raw,
        $tipeTarget,
        $nilaiTarget,
        ?string $route = null,
        ?bool $hasData = null,
        int $precision = 1
    ): float {
        $raw    = (float) $raw;
        $target = (float) $nilaiTarget;

        if (self::isInverse($route)) {
            if (!($hasData ?? $raw > 0)) {
                return 0.0;
            }
            if ($raw <= $target) {
                return 100.0;
            }
            return round(max(0, min(100, ($target / $raw) * 100)), $precision);
        }

        if ($target <= 0) {
            return round(max(0, min(100, $raw)), $precision);
        }

        return round(max(0, min(100, ($raw / $target) * 100)), $precision);
    }
}