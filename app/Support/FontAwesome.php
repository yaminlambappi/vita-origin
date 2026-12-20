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
        'element-11' => 'fa-solid fa-grid-2',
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
