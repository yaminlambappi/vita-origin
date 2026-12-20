<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_categories', function (Blueprint $table) {
            $table->string('managed_by', 40)->nullable();
            $table->char('content_hash', 64)->nullable();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('tagline')->nullable();
            $table->text('problem')->nullable();
            $table->text('stakes')->nullable();
            $table->text('outcome')->nullable();
            $table->json('deliverables')->nullable();
            $table->json('process_steps')->nullable();
            $table->string('timeline')->nullable();
            $table->text('who_its_for')->nullable();
            $table->unsignedInteger('starting_price')->nullable();
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('price_bdt')->nullable();
            $table->string('billing_type', 40)->nullable();
            $table->unsignedInteger('monthly_price')->nullable();
            $table->string('price_note', 500)->nullable();
            $table->boolean('is_price_public')->default(true);
            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('demo_url')->nullable();
            $table->string('redirect_to')->nullable();
            $table->string('managed_by', 40)->nullable();
            $table->char('content_hash', 64)->nullable();
        });

        Schema::table('studio_offers', function (Blueprint $table) {
            $table->text('problem')->nullable();
            $table->text('stakes')->nullable();
            $table->text('outcome')->nullable();
            $table->string('redirect_to')->nullable();
            $table->string('managed_by', 40)->nullable();
            $table->char('content_hash', 64)->nullable();
        });

        Schema::table('offer_tiers', function (Blueprint $table) {
            $table->string('price_label')->nullable();
            $table->string('managed_by', 40)->nullable();
            $table->char('content_hash', 64)->nullable();
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique();
            $table->string('managed_by', 40)->nullable();
            $table->char('content_hash', 64)->nullable();
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->string('managed_by', 40)->nullable();
            $table->char('content_hash', 64)->nullable();
        });

        Schema::table('studio_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('founding_spots_remaining')->nullable();
            $table->string('content_version', 40)->nullable();
            $table->string('managed_by', 40)->nullable();
            $table->char('content_hash', 64)->nullable();
        });

        Schema::create('content_versions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('version', 40);
            $table->char('content_hash', 64);
            $table->timestamp('seeded_at')->nullable();
            $table->timestamps();
        });

        Schema::table('project_leads', function (Blueprint $table) {
            $table->string('phone', 40)->nullable();
            $table->string('source_page', 300)->nullable();
        });

        Schema::table('contact_enquiries', function (Blueprint $table) {
            $table->string('phone', 40)->nullable();
            $table->string('service_name')->nullable();
            $table->string('budget', 40)->nullable();
            $table->string('source_page', 300)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('contact_enquiries', function (Blueprint $table) {
            $table->dropColumn(['phone', 'service_name', 'budget', 'source_page']);
        });
        Schema::table('project_leads', function (Blueprint $table) {
            $table->dropColumn(['phone', 'source_page']);
        });
        Schema::dropIfExists('content_versions');
        Schema::table('studio_settings', function (Blueprint $table) {
            $table->dropColumn(['founding_spots_remaining', 'content_version', 'managed_by', 'content_hash']);
        });
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['managed_by', 'content_hash']);
        });
        Schema::table('faqs', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'managed_by', 'content_hash']);
        });
        Schema::table('offer_tiers', function (Blueprint $table) {
            $table->dropColumn(['price_label', 'managed_by', 'content_hash']);
        });
        Schema::table('studio_offers', function (Blueprint $table) {
            $table->dropColumn(['problem', 'stakes', 'outcome', 'redirect_to', 'managed_by', 'content_hash']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'tagline', 'problem', 'stakes', 'outcome', 'deliverables', 'process_steps', 'timeline', 'who_its_for',
                'starting_price', 'currency', 'price_bdt', 'billing_type', 'monthly_price', 'price_note', 'is_price_public',
                'cta_label', 'cta_url', 'icon', 'is_featured', 'demo_url', 'redirect_to', 'managed_by', 'content_hash',
            ]);
        });
        Schema::table('service_categories', function (Blueprint $table) {
            $table->dropColumn(['managed_by', 'content_hash']);
        });
    }
};
