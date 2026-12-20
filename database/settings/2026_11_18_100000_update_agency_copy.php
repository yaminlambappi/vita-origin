<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('general.tagline', fn () => 'Software development and applied AI for international clients.');
        $this->migrator->update('general.footer_text', fn () => 'Vita-Origin designs and builds software: web applications, APIs, and applied AI for clients in the US, UK, Europe, and beyond.');
    }
};
