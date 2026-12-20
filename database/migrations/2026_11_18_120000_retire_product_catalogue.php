<?php

use App\Models\Menu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        $catalogue = Menu::query()->whereIn('title', [
            'Catalog', 'Products', 'Categories', 'Tags', 'Bundles', 'Collections',
            'Sales', 'Orders', 'Customers', 'Discount codes', 'Gumroad', 'Webhook events',
        ])->pluck('id');

        Menu::query()->whereIn('id', $catalogue)->orWhereIn('parent_menu_id', $catalogue)->update(['is_active' => 0]);
    }

    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            Menu::query()->whereIn('title', ['Catalog', 'Sales'])->update(['is_active' => 1]);
        }
    }
};
