<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('item_categories')) {
            Schema::create('item_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')->nullable()->constrained('item_categories')->nullOnDelete();
                $table->string('name', 150);
                $table->string('slug', 160)->unique();
                $table->string('category_type', 32)->default('finished_good');
                $table->text('description')->nullable();
                $table->string('image_path', 500)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('items', function (Blueprint $table) {
            if (! Schema::hasColumn('items', 'barcode')) {
                $table->string('barcode', 64)->nullable()->unique()->after('sku');
                $table->foreignId('category_id')->nullable()->after('item_type')->constrained('item_categories')->nullOnDelete();
                $table->foreignId('service_id')->nullable()->after('category_id')->constrained('services')->nullOnDelete();
                $table->foreignId('parent_item_id')->nullable()->after('service_id')->constrained('items')->nullOnDelete();
                $table->string('variant_name', 120)->nullable()->after('name');
                $table->decimal('volume_ml', 12, 2)->nullable()->after('product_family');
                $table->string('packaging_type', 64)->nullable()->after('volume_ml');
                $table->unsignedInteger('units_per_carton')->default(1)->after('packaging_type');
                $table->unsignedInteger('units_per_case')->default(24)->after('units_per_carton');
                $table->decimal('retail_price', 18, 2)->default(0)->after('units_per_case');
                $table->decimal('wholesale_price', 18, 2)->default(0)->after('retail_price');
                $table->decimal('distributor_price', 18, 2)->default(0)->after('wholesale_price');
                $table->decimal('cost_price', 18, 2)->default(0)->after('distributor_price');
                $table->decimal('tax_rate', 8, 4)->default(0)->after('cost_price');
                $table->decimal('min_order_qty', 18, 6)->default(1)->after('tax_rate');
                $table->boolean('website_visible')->default(true)->after('is_sellable');
                $table->string('image_path', 500)->nullable()->after('website_visible');
                $table->text('description')->nullable()->after('image_path');
                $table->foreignId('preferred_supplier_id')->nullable()->after('is_purchasable')->constrained('partners')->nullOnDelete();
            }
        });

        Schema::table('warehouses', function (Blueprint $table) {
            if (! Schema::hasColumn('warehouses', 'warehouse_type')) {
                $table->string('warehouse_type', 32)->default('general')->after('name');
                $table->string('address', 500)->nullable()->after('warehouse_type');
                $table->string('manager_name', 150)->nullable()->after('address');
                $table->string('contact_phone', 50)->nullable()->after('manager_name');
                $table->string('contact_email', 150)->nullable()->after('contact_phone');
                $table->boolean('is_default')->default(false)->after('is_active');
            }
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            if (! Schema::hasColumn('stock_transfers', 'approved_by')) {
                $table->unsignedInteger('approved_by')->nullable()->after('created_by');
                $table->timestamp('approved_at')->nullable()->after('approved_by');
                $table->unsignedInteger('dispatched_by')->nullable()->after('approved_at');
                $table->timestamp('dispatched_at')->nullable()->after('dispatched_by');
                $table->unsignedInteger('received_by')->nullable()->after('dispatched_at');
                $table->timestamp('received_at')->nullable()->after('received_by');
            }
        });

        Schema::table('partners', function (Blueprint $table) {
            if (! Schema::hasColumn('partners', 'user_id')) {
                $table->unsignedInteger('user_id')->nullable()->after('id');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                $table->foreignId('parent_partner_id')->nullable()->after('user_id')->constrained('partners')->nullOnDelete();
                $table->string('contact_person', 150)->nullable()->after('name');
                $table->text('address')->nullable()->after('phone');
                $table->string('city', 100)->nullable()->after('address');
                $table->string('territory', 150)->nullable()->after('city');
                $table->string('distribution_capacity', 255)->nullable()->after('territory');
                $table->unsignedInteger('lead_time_days')->nullable()->after('distribution_capacity');
                $table->decimal('discount_percent', 8, 4)->default(0)->after('credit_limit');
                $table->string('price_tier', 32)->default('retail')->after('discount_percent');
                $table->string('status', 32)->default('active')->after('is_active');
                $table->decimal('outstanding_balance', 18, 2)->default(0)->after('status');
            }
        });

        $this->upCommercialAndOperations();
        $this->upFinanceAndCms();
    }

    private function upCommercialAndOperations(): void
    {
        if (! Schema::hasTable('dealership_applications')) {
            Schema::create('dealership_applications', function (Blueprint $table) {
                $table->id();
                $table->string('reference', 32)->unique();
                $table->string('applicant_type', 32)->default('dealer');
                $table->string('applicant_name', 150);
                $table->string('business_name', 180);
                $table->string('contact_number', 50);
                $table->string('email', 190)->index();
                $table->text('business_address');
                $table->string('city', 100)->nullable();
                $table->string('preferred_territory', 150);
                $table->string('business_experience', 150)->nullable();
                $table->string('distribution_capacity', 255)->nullable();
                $table->json('product_categories')->nullable();
                $table->string('supporting_document_path', 500)->nullable();
                $table->text('additional_info')->nullable();
                $table->string('status', 32)->default('submitted');
                $table->text('internal_notes')->nullable();
                $table->string('assigned_territory', 150)->nullable();
                $table->decimal('approved_credit_limit', 18, 2)->nullable();
                $table->string('approved_payment_terms', 120)->nullable();
                $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
                $table->unsignedInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
                $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('delivery_zones')) {
            Schema::create('delivery_zones', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('name', 150);
                $table->text('cities_covered')->nullable();
                $table->decimal('delivery_charge', 18, 2)->default(0);
                $table->decimal('free_delivery_min_amount', 18, 2)->nullable();
                $table->string('estimated_days', 64)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('delivery_personnel')) {
            Schema::create('delivery_personnel', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('name', 150);
                $table->string('phone', 50);
                $table->string('email', 150)->nullable();
                $table->string('vehicle_type', 64)->nullable();
                $table->string('vehicle_number', 64)->nullable();
                $table->string('license_number', 64)->nullable();
                $table->foreignId('assigned_zone_id')->nullable()->constrained('delivery_zones')->nullOnDelete();
                $table->string('status', 32)->default('available');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $this->upOrderAndShipmentColumns();
    }

    private function upOrderAndShipmentColumns(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_orders', 'order_channel')) {
                $table->string('order_channel', 32)->default('direct')->after('customer_id');
                $table->string('payment_status', 32)->default('unpaid')->after('status');
                $table->string('payment_method', 64)->nullable()->after('payment_status');
                $table->foreignId('warehouse_id')->nullable()->after('site_id')->constrained('warehouses')->nullOnDelete();
                $table->foreignId('delivery_zone_id')->nullable()->after('warehouse_id')->constrained('delivery_zones')->nullOnDelete();
                $table->string('customer_name', 150)->nullable()->after('payment_method');
                $table->string('customer_email', 190)->nullable()->after('customer_name');
                $table->string('customer_phone', 50)->nullable()->after('customer_email');
                $table->text('delivery_address')->nullable()->after('customer_phone');
                $table->string('delivery_city', 100)->nullable()->after('delivery_address');
                $table->decimal('subtotal', 18, 2)->default(0)->after('currency_code');
                $table->decimal('discount_total', 18, 2)->default(0)->after('subtotal');
                $table->decimal('tax_total', 18, 2)->default(0)->after('discount_total');
                $table->decimal('delivery_charge', 18, 2)->default(0)->after('tax_total');
                $table->decimal('grand_total', 18, 2)->default(0)->after('delivery_charge');
                $table->decimal('paid_total', 18, 2)->default(0)->after('grand_total');
                $table->string('tracking_token', 64)->nullable()->unique()->after('idempotency_key');
                $table->unsignedInteger('confirmed_by')->nullable()->after('created_by');
                $table->timestamp('confirmed_at')->nullable()->after('confirmed_by');
                $table->timestamp('cancelled_at')->nullable()->after('confirmed_at');
                $table->string('cancellation_reason', 255)->nullable()->after('cancelled_at');
            }
        });

        Schema::table('sales_order_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_order_lines', 'item_name')) {
                $table->string('item_name', 255)->nullable()->after('line_no');
                $table->string('sku_snapshot', 64)->nullable()->after('item_name');
                $table->string('packaging_snapshot', 120)->nullable()->after('sku_snapshot');
                $table->decimal('discount_amount', 18, 2)->default(0)->after('unit_price');
                $table->decimal('tax_rate', 8, 4)->default(0)->after('discount_amount');
                $table->decimal('tax_amount', 18, 2)->default(0)->after('tax_rate');
                $table->decimal('line_total', 18, 2)->default(0)->after('tax_amount');
                $table->decimal('qty_delivered', 18, 6)->default(0)->after('qty_dispatched');
                $table->decimal('qty_returned', 18, 6)->default(0)->after('qty_delivered');
            }
        });

        Schema::table('sales_invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_invoices', 'due_date')) {
                $table->date('due_date')->nullable()->after('invoice_date');
                $table->decimal('discount_total', 18, 2)->default(0)->after('subtotal');
                $table->decimal('delivery_charge', 18, 2)->default(0)->after('tax_total');
                $table->decimal('paid_amount', 18, 2)->default(0)->after('grand_total');
                $table->decimal('balance_due', 18, 2)->default(0)->after('paid_amount');
                $table->string('payment_status', 32)->default('unpaid')->after('status');
                $table->text('notes')->nullable()->after('idempotency_key');
            }
        });

        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'delivery_zone_id')) {
                $table->foreignId('delivery_zone_id')->nullable()->after('warehouse_id')->constrained('delivery_zones')->nullOnDelete();
                $table->foreignId('delivery_personnel_id')->nullable()->after('delivery_zone_id')->constrained('delivery_personnel')->nullOnDelete();
                $table->string('tracking_number', 64)->nullable()->unique()->after('number');
                $table->string('delivery_status', 32)->default('dispatched')->after('status');
                $table->string('recipient_name', 150)->nullable()->after('delivery_status');
                $table->string('recipient_phone', 50)->nullable()->after('recipient_name');
                $table->text('delivery_address')->nullable()->after('recipient_phone');
                $table->date('scheduled_date')->nullable()->after('dispatched_at');
                $table->timestamp('delivered_at')->nullable()->after('scheduled_date');
                $table->timestamp('failed_at')->nullable()->after('delivered_at');
                $table->text('failure_reason')->nullable()->after('failed_at');
                $table->text('proof_of_delivery_notes')->nullable()->after('failure_reason');
                $table->string('proof_of_delivery_path', 500)->nullable()->after('proof_of_delivery_notes');
                $table->decimal('cod_amount', 18, 2)->default(0)->after('proof_of_delivery_path');
                $table->decimal('cod_collected', 18, 2)->default(0)->after('cod_amount');
            }
        });
    }

    private function upFinanceAndCms(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_orders', 'subtotal')) {
                $table->decimal('subtotal', 18, 2)->default(0)->after('currency_code');
                $table->decimal('tax_total', 18, 2)->default(0)->after('subtotal');
                $table->decimal('grand_total', 18, 2)->default(0)->after('tax_total');
                $table->decimal('paid_total', 18, 2)->default(0)->after('grand_total');
                $table->string('payment_status', 32)->default('unpaid')->after('status');
            }
        });

        if (! Schema::hasTable('supplier_invoices')) {
            Schema::create('supplier_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('number', 32)->unique();
                $table->foreignId('purchase_order_id')->constrained()->restrictOnDelete();
                $table->foreignId('goods_receipt_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('supplier_id')->constrained('partners')->restrictOnDelete();
                $table->string('supplier_invoice_no', 64)->nullable();
                $table->date('invoice_date');
                $table->date('due_date')->nullable();
                $table->decimal('subtotal', 18, 2)->default(0);
                $table->decimal('tax_total', 18, 2)->default(0);
                $table->decimal('grand_total', 18, 2)->default(0);
                $table->decimal('paid_amount', 18, 2)->default(0);
                $table->decimal('balance_due', 18, 2)->default(0);
                $table->string('status', 32)->default('posted');
                $table->unsignedInteger('created_by')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('sales_returns')) {
            Schema::create('sales_returns', function (Blueprint $table) {
                $table->id();
                $table->string('number', 32)->unique();
                $table->foreignId('sales_order_id')->constrained()->restrictOnDelete();
                $table->foreignId('sales_invoice_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('customer_id')->constrained('partners')->restrictOnDelete();
                $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
                $table->string('status', 32)->default('requested');
                $table->string('condition_status', 32)->default('pending');
                $table->string('resolution_type', 32)->default('credit_note');
                $table->decimal('total_amount', 18, 2)->default(0);
                $table->text('reason');
                $table->text('inspection_notes')->nullable();
                $table->unsignedInteger('requested_by')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->unsignedInteger('inspected_by')->nullable();
                $table->date('return_date');
                $table->string('idempotency_key', 64)->nullable()->unique();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sales_return_lines')) {
            Schema::create('sales_return_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_return_id')->constrained()->cascadeOnDelete();
                $table->foreignId('sales_order_line_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('item_id')->constrained()->restrictOnDelete();
                $table->foreignId('lot_id')->nullable()->constrained('lots')->nullOnDelete();
                $table->foreignId('uom_id')->constrained('units_of_measure')->restrictOnDelete();
                $table->decimal('qty_returned', 18, 6);
                $table->decimal('qty_restocked', 18, 6)->default(0);
                $table->decimal('qty_written_off', 18, 6)->default(0);
                $table->decimal('unit_price', 18, 6)->default(0);
                $table->decimal('line_total', 18, 2)->default(0);
                $table->string('condition', 32)->default('good');
                $table->timestamps();
            });
        }

        $this->upPaymentsExpensesAndCms();
    }

    private function upPaymentsExpensesAndCms(): void
    {
        if (! Schema::hasTable('payment_transactions')) {
            Schema::create('payment_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('number', 32)->unique();
                $table->string('transaction_type', 32);
                $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
                $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
                $table->foreignId('sales_invoice_id')->nullable()->constrained('sales_invoices')->nullOnDelete();
                $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
                $table->foreignId('supplier_invoice_id')->nullable()->constrained('supplier_invoices')->nullOnDelete();
                $table->foreignId('sales_return_id')->nullable()->constrained('sales_returns')->nullOnDelete();
                $table->decimal('amount', 18, 2);
                $table->string('currency_code', 3)->default('BDT');
                $table->string('payment_method', 64)->default('cash');
                $table->string('reference_number', 120)->nullable();
                $table->date('payment_date');
                $table->string('status', 32)->default('completed');
                $table->text('notes')->nullable();
                $table->unsignedInteger('recorded_by')->nullable();
                $table->string('idempotency_key', 64)->nullable()->unique();
                $table->timestamps();
                $table->foreign('recorded_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('work_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('work_orders', 'batch_number')) {
                $table->string('batch_number', 64)->nullable()->after('number');
                $table->unsignedInteger('assigned_to')->nullable()->after('created_by');
                $table->decimal('material_cost', 18, 2)->default(0)->after('scrap_qty');
                $table->decimal('packaging_cost', 18, 2)->default(0)->after('material_cost');
                $table->decimal('overhead_cost', 18, 2)->default(0)->after('packaging_cost');
                $table->decimal('total_production_cost', 18, 2)->default(0)->after('overhead_cost');
                $table->decimal('unit_production_cost', 18, 4)->default(0)->after('total_production_cost');
                $table->text('wastage_reason')->nullable()->after('notes');
            }
        });

        Schema::table('inspections', function (Blueprint $table) {
            if (! Schema::hasColumn('inspections', 'inspection_type')) {
                $table->string('inspection_type', 32)->default('finished_goods')->after('number');
                $table->foreignId('work_order_id')->nullable()->after('lot_id')->constrained('work_orders')->nullOnDelete();
                $table->foreignId('goods_receipt_id')->nullable()->after('work_order_id')->constrained('goods_receipts')->nullOnDelete();
                $table->foreignId('sales_return_id')->nullable()->after('goods_receipt_id')->constrained('sales_returns')->nullOnDelete();
                $table->decimal('sample_size', 12, 2)->nullable()->after('status');
                $table->text('observations')->nullable()->after('notes');
                $table->string('attachment_path', 500)->nullable()->after('observations');
            }
        });

        if (! Schema::hasTable('expense_categories')) {
            Schema::create('expense_categories', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('name', 150);
                $table->string('cost_type', 32)->default('operational');
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('operational_expenses')) {
            Schema::create('operational_expenses', function (Blueprint $table) {
                $table->id();
                $table->string('number', 32)->unique();
                $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
                $table->foreignId('site_id')->nullable()->constrained('sites')->nullOnDelete();
                $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
                $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
                $table->string('vendor_name', 150)->nullable();
                $table->date('expense_date');
                $table->decimal('amount', 18, 2);
                $table->string('currency_code', 3)->default('BDT');
                $table->string('payment_method', 64)->default('cash');
                $table->string('reference_number', 120)->nullable();
                $table->text('description');
                $table->string('attachment_path', 500)->nullable();
                $table->string('status', 32)->default('approved');
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
                $table->foreign('approved_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        $this->upCmsAndNotifications();
    }

    private function upCmsAndNotifications(): void
    {
        if (! Schema::hasTable('cms_page_revisions')) {
            Schema::create('cms_page_revisions', function (Blueprint $table) {
                $table->id();
                $table->string('page_key', 100)->index();
                $table->string('section_key', 100)->nullable();
                $table->json('payload');
                $table->string('status', 32)->default('published');
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('media_assets')) {
            Schema::create('media_assets', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('title', 200);
                $table->string('alt_text', 255)->nullable();
                $table->string('file_name', 255);
                $table->string('disk', 32)->default('public');
                $table->string('path', 500);
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->unsignedInteger('width')->nullable();
                $table->unsignedInteger('height')->nullable();
                $table->string('category', 64)->default('general');
                $table->json('usage_map')->nullable();
                $table->unsignedInteger('uploaded_by')->nullable();
                $table->timestamps();
                $table->foreign('uploaded_by')->references('id')->on('users')->nullOnDelete();
            });
        }

        Schema::table('pages', function (Blueprint $table) {
            if (! Schema::hasColumn('pages', 'og_image_path')) {
                $table->string('og_image_path', 500)->nullable()->after('meta_description');
                $table->string('canonical_url', 500)->nullable()->after('og_image_path');
                $table->boolean('is_indexable')->default(true)->after('canonical_url');
                $table->json('sections')->nullable()->after('body');
                $table->json('draft_payload')->nullable()->after('sections');
                $table->timestamp('published_at')->nullable()->after('is_published');
            }
        });

        if (! Schema::hasTable('erp_notifications')) {
            Schema::create('erp_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('type', 64)->index();
                $table->string('severity', 32)->default('info');
                $table->string('title', 200);
                $table->text('message');
                $table->string('action_url', 500)->nullable();
                $table->string('reference_type', 64)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->unsignedInteger('user_id')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('business_configurations')) {
            Schema::create('business_configurations', function (Blueprint $table) {
                $table->id();
                $table->string('config_group', 64)->index();
                $table->string('config_key', 100)->unique();
                $table->json('config_value')->nullable();
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('business_configurations');
        Schema::dropIfExists('erp_notifications');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('cms_page_revisions');
        Schema::dropIfExists('operational_expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('sales_return_lines');
        Schema::dropIfExists('sales_returns');
        Schema::dropIfExists('supplier_invoices');
        Schema::dropIfExists('delivery_personnel');
        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('dealership_applications');
        Schema::dropIfExists('item_categories');
    }
};
