<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->nullable();
            $table->string('email', 190)->unique();
            $table->string('gumroad_purchaser_id', 100)->nullable()->index();
            $table->string('status', 20)->default('active')->comment('active, blocked');
            $table->boolean('can_contact')->default(false)->comment('Marketing consent reported by Gumroad');
            $table->string('login_token_hash', 64)->nullable();
            $table->timestamp('login_token_expires_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('last_purchase_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique()->comment('Must match the Gumroad offer code');
            $table->string('description', 255)->nullable();
            $table->string('type', 10)->comment('percent, fixed');
            $table->unsignedInteger('value')->comment('Percent (1-100) or amount in cents');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->boolean('applies_to_all')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('discount_product', function (Blueprint $table) {
            $table->foreignId('discount_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['discount_id', 'product_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('source', 20)->default('gumroad');
            $table->string('gumroad_sale_id', 100)->nullable()->unique();
            $table->string('gumroad_order_number', 40)->nullable();
            $table->string('gumroad_product_id', 100)->nullable()->index();
            $table->string('gumroad_product_permalink', 100)->nullable();
            $table->string('product_name', 255);
            $table->char('currency', 3)->default('USD')->comment('Currency of the amount columns');
            $table->char('listed_currency', 3)->nullable()->comment('Currency the product was listed in');
            $table->unsignedInteger('amount_cents')->default(0);
            $table->unsignedInteger('gumroad_fee_cents')->default(0);
            $table->unsignedInteger('refunded_amount_cents')->default(0);
            $table->foreignId('discount_id')->nullable()->constrained()->nullOnDelete();
            $table->string('discount_code', 50)->nullable();
            $table->string('status', 20)->comment('paid, partially_refunded, refunded, disputed, chargeback');
            $table->boolean('is_test')->default(false);
            $table->string('verification', 20)->comment('api, signature, token');
            $table->timestamp('purchased_at');
            $table->timestamp('refunded_at')->nullable();
            $table->timestamp('disputed_at')->nullable();
            $table->timestamp('access_revoked_at')->nullable();
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->text('license_key')->nullable()->comment('Encrypted');
            $table->char('ip_country', 2)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('needs_attention')->default(false);
            $table->timestamps();

            $table->index(['status', 'purchased_at']);
            $table->index(['is_test', 'purchased_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bundle_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gumroad_product_id', 100)->nullable()->index();
            $table->string('name', 255);
            $table->unsignedInteger('unit_price_cents')->default(0);
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('discount_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discount_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['discount_id', 'order_id']);
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 30);
            $table->string('resource_name', 40);
            $table->string('external_id', 120)->nullable()->index();
            $table->char('idempotency_key', 64)->unique();
            $table->json('payload');
            $table->string('signature_status', 20)->comment('valid, invalid, stale, absent, not_applicable');
            $table->string('status', 20)->default('pending')->comment('pending, processed, failed, rejected, invalid, ignored');
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->text('error')->nullable();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['provider', 'status']);
        });

        Schema::create('download_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_asset_id')->constrained()->cascadeOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('customer_communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('email', 190)->index();
            $table->string('type', 40);
            $table->string('subject', 255);
            $table->string('status', 20)->default('queued')->comment('queued, sent, failed');
            $table->nullableMorphs('related');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_stats', function (Blueprint $table) {
            $table->id();
            $table->morphs('trackable');
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('checkout_clicks')->default(0);

            $table->unique(['trackable_type', 'trackable_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_stats');
        Schema::dropIfExists('customer_communications');
        Schema::dropIfExists('customer_notes');
        Schema::dropIfExists('download_logs');
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('discount_usages');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('discount_product');
        Schema::dropIfExists('discounts');
        Schema::dropIfExists('customers');
    }
};
