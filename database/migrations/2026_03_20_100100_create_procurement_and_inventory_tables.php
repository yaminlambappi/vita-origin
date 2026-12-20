<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('partners')->restrictOnDelete();
            $table->string('status', 32)->default('draft'); // draft|submitted|approved|partially_received|received|cancelled|closed
            $table->string('currency_code', 3)->default('BDT');
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->unsignedInteger('requested_by')->nullable();
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('purchase_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->unsignedInteger('line_no');
            $table->decimal('qty_ordered', 18, 6);
            $table->decimal('qty_received', 18, 6)->default(0);
            $table->decimal('unit_price', 18, 6)->default(0);
            $table->decimal('tax_rate', 8, 4)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['purchase_order_id', 'line_no']);
        });

        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('purchase_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('received_by')->nullable();
            $table->string('status', 32)->default('posted'); // draft|posted|cancelled
            $table->timestamp('received_at');
            $table->string('supplier_reference')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreign('received_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('goods_receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goods_receipt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('purchase_order_line_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->foreignId('bin_id')->nullable()->constrained('warehouse_bins')->nullOnDelete();
            $table->decimal('qty_received', 18, 6);
            $table->decimal('qty_accepted', 18, 6)->nullable();
            $table->decimal('qty_rejected', 18, 6)->default(0);
            $table->string('lot_number')->nullable();
            $table->date('manufactured_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->timestamps();
        });

        Schema::create('lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->string('lot_number');
            $table->string('status', 32)->default('quarantine'); // quarantine|released|blocked|expired|consumed
            $table->date('manufactured_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->foreignId('source_receipt_line_id')->nullable()->constrained('goods_receipt_lines')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['item_id', 'lot_number']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('movement_type', 32); // receipt|issue|transfer_out|transfer_in|adjustment|reserve|release|reverse
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('bin_id')->nullable()->constrained('warehouse_bins')->nullOnDelete();
            $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->decimal('quantity', 18, 6); // signed: + in, - out
            $table->string('stock_status', 32)->default('quarantine');
            $table->string('reference_type', 64)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('reversed_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $table->unsignedInteger('created_by')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->text('reason')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['item_id', 'warehouse_id', 'lot_id', 'stock_status']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('bin_id')->nullable()->constrained('warehouse_bins')->nullOnDelete();
            $table->string('stock_status', 32);
            $table->decimal('on_hand', 18, 6)->default(0);
            $table->decimal('reserved', 18, 6)->default(0);
            $table->timestamps();
            $table->unique(['item_id', 'lot_id', 'warehouse_id', 'bin_id', 'stock_status'], 'stock_balances_unique_key');
        });

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('bin_id')->nullable()->constrained('warehouse_bins')->nullOnDelete();
            $table->string('stock_status', 32)->default('released');
            $table->decimal('quantity', 18, 6);
            $table->string('status', 32)->default('active'); // active|released|consumed|cancelled
            $table->string('reference_type', 64)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->restrictOnDelete();
            $table->foreignId('from_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('to_warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('from_bin_id')->nullable()->constrained('warehouse_bins')->nullOnDelete();
            $table->foreignId('to_bin_id')->nullable()->constrained('warehouse_bins')->nullOnDelete();
            $table->string('stock_status', 32);
            $table->decimal('quantity', 18, 6);
            $table->string('status', 32)->default('posted');
            $table->unsignedInteger('created_by')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->text('notes')->nullable();
            $table->timestamp('transferred_at');
            $table->timestamps();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('number', 32)->unique();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->foreignId('lot_id')->nullable()->constrained('lots')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->foreignId('bin_id')->nullable()->constrained('warehouse_bins')->nullOnDelete();
            $table->string('stock_status', 32);
            $table->decimal('quantity_delta', 18, 6);
            $table->string('reason');
            $table->string('status', 32)->default('pending'); // pending|approved|rejected|posted
            $table->unsignedInteger('requested_by')->nullable();
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->timestamps();
            $table->foreign('requested_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('lots');
        Schema::dropIfExists('goods_receipt_lines');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
    }
};
