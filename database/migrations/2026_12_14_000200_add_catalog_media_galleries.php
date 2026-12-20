<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['studio_offers', 'services'] as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->json('media_gallery')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['studio_offers', 'services'] as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn('media_gallery'));
        }
    }
};
