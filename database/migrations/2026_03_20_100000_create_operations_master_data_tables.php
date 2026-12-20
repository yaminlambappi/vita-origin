<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('currency_code', 3)->default('BDT');
            $table->string('timezone')->default('Asia/Dhaka');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('site_type', 32)->default('factory'); // factory|warehouse|office|depot
            $table->string('address_line')->nullable();
            $table->string('city')->nullable();
            $table->string('country_code', 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'code']);
        });

        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->restrictOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['site_id', 'code']);
        });

        Schema::create('warehouse_bins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->restrictOnDelete();
            $table->string('code', 64);
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['warehouse_id', 'code']);
        });

        Schema::create('units_of_measure', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name');
            $table->string('dimension', 32)->default('quantity'); // quantity|volume|mass|count
            $table->unsignedTinyInteger('decimal_places')->default(3);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64)->unique();
            $table->string('name');
            $table->string('item_type', 32); // ingredient|packaging|consumable|wip|finished|spare|byproduct|other
            $table->string('product_family', 32)->nullable(); // water|electrolyte|juice|other
            $table->foreignId('base_uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->boolean('track_lots')->default(true);
            $table->boolean('requires_inspection')->default(true);
            $table->unsignedInteger('shelf_life_days')->nullable();
            $table->decimal('reorder_point', 18, 6)->nullable();
            $table->decimal('safety_stock', 18, 6)->nullable();
            $table->unsignedInteger('lead_time_days')->nullable();
            $table->string('storage_conditions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_sellable')->default(false);
            $table->boolean('is_purchasable')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('item_uom_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->foreignId('to_uom_id')->constrained('units_of_measure')->restrictOnDelete();
            $table->decimal('factor', 24, 12); // multiply from qty by factor to get to qty
            $table->timestamps();
            $table->unique(['item_id', 'from_uom_id', 'to_uom_id']);
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('partner_type', 32); // supplier|customer|distributor|carrier
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('tax_id')->nullable();
            $table->string('payment_terms')->nullable();
            $table->decimal('credit_limit', 18, 2)->nullable();
            $table->string('currency_code', 3)->nullable();
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('document_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('prefix', 32);
            $table->unsignedBigInteger('next_number')->default(1);
            $table->unsignedTinyInteger('pad_length')->default(6);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('item_uom_conversions');
        Schema::dropIfExists('items');
        Schema::dropIfExists('units_of_measure');
        Schema::dropIfExists('warehouse_bins');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('sites');
        Schema::dropIfExists('organizations');
    }
};
