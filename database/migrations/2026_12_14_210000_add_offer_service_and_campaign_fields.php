<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_offers', function (Blueprint $table) {
            if (! Schema::hasColumn('studio_offers', 'service_id')) {
                $table->foreignId('service_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('services')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('studio_offers', 'email_subject')) {
                $table->string('email_subject', 180)->nullable()->after('outcome');
            }
            if (! Schema::hasColumn('studio_offers', 'email_preview')) {
                $table->string('email_preview', 250)->nullable()->after('email_subject');
            }
            if (! Schema::hasColumn('studio_offers', 'email_body')) {
                $table->text('email_body')->nullable()->after('email_preview');
            }
            if (! Schema::hasColumn('studio_offers', 'campaign_cta_label')) {
                $table->string('campaign_cta_label', 80)->nullable()->after('email_body');
            }
            if (! Schema::hasColumn('studio_offers', 'campaign_utm')) {
                $table->string('campaign_utm', 120)->nullable()->after('campaign_cta_label');
            }
        });
    }

    public function down(): void
    {
        Schema::table('studio_offers', function (Blueprint $table) {
            if (Schema::hasColumn('studio_offers', 'service_id')) {
                $table->dropConstrainedForeignId('service_id');
            }
            foreach (['email_subject', 'email_preview', 'email_body', 'campaign_cta_label', 'campaign_utm'] as $column) {
                if (Schema::hasColumn('studio_offers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
