<?php

namespace App\Support;

class TenantThemePalettes
{
    public const DEFAULT = 'ocean';

    public static function all(): array
    {
        return [
            'ocean' => [
                'label' => 'Claro',
                'description' => 'Fondo claro con acento turquesa.',
                'primary' => '#38b2ac',
                'sidebar' => '#0f172a',
            ],
            'dark' => [
                'label' => 'Oscuro',
                'description' => 'Fondo oscuro con acento turquesa.',
                'primary' => '#38b2ac',
                'sidebar' => '#151a21',
            ],
        ];
    }

    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function normalize(?string $palette): string
    {
        return in_array($palette, self::keys(), true) ? $palette : self::DEFAULT;
    }
}
