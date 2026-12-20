<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_daily_usage', function (Blueprint $table) {
            $table->date('day')->primary();
            $table->unsignedInteger('messages')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_daily_usage');
    }
};
