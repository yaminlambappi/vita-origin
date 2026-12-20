<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->foreignId('output_item_id')->constrained('items')->restrictOnDelete();
            $table->string('status', 32)->default('draft'); // draft|review|approved|effective|retired
            $table->text('notes')->nullable();
            $table->boolean('is_confidential')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('recipe_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_no');
            $table->string('status', 32)->default('draft');
            $table->decimal('batch_size', 18, 6);
            $table->foreignId('batch_uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->decimal('expected_yield_percent', 8, 4)->nullable();
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->json('snapshot')->nullable(); // frozen copy used by work orders
            $table->text('change_notes')->nullable();
            $table->timestamps();
            $table->unique(['recipe_id', 'version_no']);
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('recipe_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_version_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->unsignedInteger('line_no');
            $table->decimal('quantity', 18, 6);
            $table->decimal('scrap_percent', 8, 4)->default(0);
            $table->boolean('is_critical')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['recipe_version_id', 'line_no']);
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('recipe_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('output_item_id')->constrained('items')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete(); // FG receipt warehouse
            $table->string('status', 32)->default('draft'); // draft|approved|released|in_progress|completed|closed|cancelled
            $table->decimal('planned_qty', 18, 6);
            $table->decimal('completed_qty', 18, 6)->default(0);
            $table->decimal('scrap_qty', 18, 6)->default(0);
            $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->date('planned_start')->nullable();
            $table->date('planned_end')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->json('recipe_snapshot')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('work_order_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->decimal('quantity', 18, 6);
            $table->unsignedInteger('issued_by')->nullable();
            $table->timestamp('issued_at');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->foreign('issued_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('work_order_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->constrained('lots')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->decimal('good_qty', 18, 6);
            $table->decimal('reject_qty', 18, 6)->default(0);
            $table->string('stock_status', 32)->default('quarantine');
            $table->unsignedInteger('recorded_by')->nullable();
            $table->timestamp('recorded_at');
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('lot_genealogy', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_lot_id')->constrained('lots')->restrictOnDelete();
            $table->foreignId('child_lot_id')->constrained('lots')->restrictOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 18, 6)->nullable();
            $table->timestamps();
            $table->unique(['parent_lot_id', 'child_lot_id', 'work_order_id'], 'lot_genealogy_unique');
        });

        Schema::create('inspection_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('applies_to', 32); // incoming|in_process|finished|packaging|sanitation
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inspection_plan_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_plan_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('unit')->nullable();
            $table->decimal('min_value', 18, 6)->nullable(); // null until client-approved
            $table->decimal('max_value', 18, 6)->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['inspection_plan_id', 'code']);
        });

        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('inspection_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('lot_id')->constrained()->restrictOnDelete();
            $table->string('status', 32)->default('open'); // open|passed|failed|hold|cancelled
            $table->unsignedInteger('inspected_by')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('inspected_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('inspected_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('inspection_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inspection_plan_parameter_id')->nullable()->constrained()->nullOnDelete();
            $table->string('parameter_code', 64);
            $table->string('parameter_name');
            $table->string('result_value')->nullable();
            $table->string('result_status', 32)->default('recorded'); // recorded|pass|fail
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_results');
        Schema::dropIfExists('inspections');
        Schema::dropIfExists('inspection_plan_parameters');
        Schema::dropIfExists('inspection_plans');
        Schema::dropIfExists('lot_genealogy');
        Schema::dropIfExists('work_order_outputs');
        Schema::dropIfExists('work_order_issues');
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('recipe_components');
        Schema::dropIfExists('recipe_versions');
        Schema::dropIfExists('recipes');
    }
};
