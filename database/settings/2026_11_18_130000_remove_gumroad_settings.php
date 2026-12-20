<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->deleteIfExists('integrations.gumroad_store_url');
        $this->migrator->update('general.tax_note', fn () => 'Quotes are in US dollars unless a proposal says otherwise.');
    }
};
