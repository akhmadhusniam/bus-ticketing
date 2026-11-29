<?php

namespace App\Support;

final class Vehicle
{
    public static function label(?string $manufacturer, ?string $model, int|string|null $year): string
    {
        $name = trim((($manufacturer ?: '') . ' ' . ($model ?: '')));
        $year = ($year === null || $year === '') ? null : (int) $year;

        if ($name === '') {
            return $year === null ? '' : (string) $year;
        }

        return $year === null ? $name : $name . ' · ' . $year;
    }
}
