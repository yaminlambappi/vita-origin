<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_leads', function (Blueprint $table) {
            $table->string('offer_slug')->nullable();
            $table->string('offer_name')->nullable();
            $table->date('deadline')->nullable();
            $table->string('reference_url', 2048)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_leads', function (Blueprint $table) {
            $table->dropColumn(['offer_slug', 'offer_name', 'deadline', 'reference_url']);
        });
    }
};
