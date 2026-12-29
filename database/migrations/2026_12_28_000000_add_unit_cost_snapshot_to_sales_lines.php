<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales_order_lines') && ! Schema::hasColumn('sales_order_lines', 'unit_cost_snapshot')) {
            Schema::table('sales_order_lines', function (Blueprint $table) {
                $table->decimal('unit_cost_snapshot', 18, 4)->nullable()->after('unit_price');
            });
        }

        if (Schema::hasTable('sales_return_lines') && ! Schema::hasColumn('sales_return_lines', 'unit_cost_snapshot')) {
            Schema::table('sales_return_lines', function (Blueprint $table) {
                $table->decimal('unit_cost_snapshot', 18, 4)->nullable()->after('unit_price');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales_order_lines') && Schema::hasColumn('sales_order_lines', 'unit_cost_snapshot')) {
            Schema::table('sales_order_lines', function (Blueprint $table) {
                $table->dropColumn('unit_cost_snapshot');
            });
        }

        if (Schema::hasTable('sales_return_lines') && Schema::hasColumn('sales_return_lines', 'unit_cost_snapshot')) {
            Schema::table('sales_return_lines', function (Blueprint $table) {
                $table->dropColumn('unit_cost_snapshot');
            });
        }
    }
};
