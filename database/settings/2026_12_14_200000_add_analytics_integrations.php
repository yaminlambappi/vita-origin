<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        if (! $this->migrator->exists('integrations.gtm_container_id')) {
            $this->migrator->add('integrations.gtm_container_id', null);
        }

        if (! $this->migrator->exists('integrations.analytics_require_consent')) {
            $this->migrator->add('integrations.analytics_require_consent', false);
        }
    }
};
