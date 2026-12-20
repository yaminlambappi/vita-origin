<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio_offers', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 150)->unique();
            $table->string('title');
            foreach (['summary', 'audience', 'exclusions'] as $field) {
                $table->text($field);
            }
            foreach (['features', 'steps', 'faqs'] as $field) {
                $table->json($field);
            }
            $table->string('demo_category');
            $table->string('artwork')->default('harmonic-knot.webp');
            $table->string('media_path')->nullable();
            $table->string('media_type')->nullable();
            $table->string('media_alt')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('offer_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_offer_id')->constrained()->cascadeOnDelete();
            $table->string('booking_key', 100)->unique();
            $table->string('name');
            $table->string('format')->nullable();
            $table->text('summary');
            $table->unsignedInteger('price');
            $table->unsignedInteger('monthly')->nullable();
            $table->boolean('from')->default(false);
            $table->string('delivery');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_tiers');
        Schema::dropIfExists('studio_offers');
    }
};
