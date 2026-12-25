<?php

namespace App\Support;

class FontAwesome
{
    /**
     * Map Keenicons / legacy admin icon tokens to Font Awesome Pro classes.
     *
     * @var array<string, string>
     */
    private const MENU = [
        'element-11' => 'fa-solid fa-gauge-high',
        'dashboard' => 'fa-solid fa-gauge-high',
        'website' => 'fa-solid fa-globe',
        'some-files' => 'fa-solid fa-globe',
        'orders' => 'fa-solid fa-cart-shopping',
        'inventory' => 'fa-solid fa-boxes-stacked',
        'parcel' => 'fa-solid fa-boxes-stacked',
        'warehouse' => 'fa-solid fa-warehouse',
        'cube-2' => 'fa-solid fa-warehouse',
        'purchase' => 'fa-solid fa-file-invoice-dollar',
        'production' => 'fa-solid fa-industry',
        'delivery' => 'fa-solid fa-truck-fast',
        'finance' => 'fa-solid fa-coins',
        'reports' => 'fa-solid fa-chart-line',
        'admin' => 'fa-solid fa-sliders',
        'code' => 'fa-solid fa-code',
        'message-text-2' => 'fa-solid fa-messages',
        'notepad-edit' => 'fa-solid fa-pen-to-square',
        'people' => 'fa-solid fa-users',
        'security-user' => 'fa-solid fa-user-shield',
        'abstract-14' => 'fa-solid fa-bars',
        'black-left-line' => 'fa-solid fa-chevron-left',
        'document' => 'fa-solid fa-file-lines',
        'arrow-up' => 'fa-solid fa-arrow-up',
        'cross' => 'fa-solid fa-xmark',
        'shield-tick' => 'fa-solid fa-shield-check',
        'information-5' => 'fa-solid fa-circle-exclamation',
        'information-2' => 'fa-solid fa-circle-info',
        'check-circle' => 'fa-solid fa-circle-check',
        'cross-circle' => 'fa-solid fa-circle-xmark',
    ];

    public static function menu(?string $icon): string
    {
        $key = trim((string) $icon);

        return self::MENU[$key] ?? 'fa-solid fa-circle';
    }

    public static function icon(?string $token, string $fallback = 'fa-solid fa-circle'): string
    {
        $key = trim((string) $token);

        return self::MENU[$key] ?? $fallback;
    }
}
