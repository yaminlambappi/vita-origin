<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\Site;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Models\WarehouseBin;
use Illuminate\Database\Seeder;

/**
 * Synthetic master data for development only. Marked demo — never use in production.
 */
class OperationsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organization::query()->firstOrCreate(
            ['code' => 'VITA'],
            [
                'name' => 'Vita-Origin',
                'legal_name' => null, // pending client confirmation
                'currency_code' => config('vita.default_currency', 'BDT'),
                'timezone' => config('app.timezone', 'Asia/Dhaka'),
                'is_active' => true,
            ]
        );

        $site = Site::query()->firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'MAIN'],
            [
                'name' => 'Main site (demo)',
                'site_type' => 'factory',
                'is_active' => true,
            ]
        );

        $whRaw = Warehouse::query()->firstOrCreate(
            ['site_id' => $site->id, 'code' => 'RAW'],
            ['name' => 'Raw materials (demo)', 'is_active' => true]
        );
        $whFg = Warehouse::query()->firstOrCreate(
            ['site_id' => $site->id, 'code' => 'FG'],
            ['name' => 'Finished goods (demo)', 'is_active' => true]
        );
        Warehouse::query()->firstOrCreate(
            ['site_id' => $site->id, 'code' => 'DIST-DHK'],
            ['name' => 'Dhaka Distribution Hub (demo)', 'is_active' => true]
        );

        WarehouseBin::query()->firstOrCreate(
            ['warehouse_id' => $whRaw->id, 'code' => 'A-01'],
            ['name' => 'Aisle A / Bin 01', 'is_active' => true]
        );
        WarehouseBin::query()->firstOrCreate(
            ['warehouse_id' => $whFg->id, 'code' => 'FG-01'],
            ['name' => 'FG staging', 'is_active' => true]
        );

        $uoms = [
            ['code' => 'EA', 'name' => 'Each', 'dimension' => 'count', 'decimal_places' => 0],
            ['code' => 'L', 'name' => 'Litre', 'dimension' => 'volume', 'decimal_places' => 3],
            ['code' => 'ML', 'name' => 'Millilitre', 'dimension' => 'volume', 'decimal_places' => 0],
            ['code' => 'KG', 'name' => 'Kilogram', 'dimension' => 'mass', 'decimal_places' => 3],
            ['code' => 'CS', 'name' => 'Case', 'dimension' => 'count', 'decimal_places' => 0],
        ];
        foreach ($uoms as $uom) {
            UnitOfMeasure::query()->firstOrCreate(['code' => $uom['code']], $uom + ['is_active' => true]);
        }

        $litre = UnitOfMeasure::query()->where('code', 'L')->firstOrFail();
        $each = UnitOfMeasure::query()->where('code', 'EA')->firstOrFail();
        $kg = UnitOfMeasure::query()->where('code', 'KG')->firstOrFail();

        $items = [
            ['sku' => 'ING-WATER-SRC', 'name' => 'Source water (demo)', 'item_type' => 'ingredient', 'product_family' => 'water', 'base_uom_id' => $litre->id, 'is_sellable' => false, 'cost_price' => 2.00, 'reorder_point' => 500],
            ['sku' => 'ING-ELECTROLYTE', 'name' => 'Electrolyte blend (demo placeholder)', 'item_type' => 'ingredient', 'product_family' => 'electrolyte', 'base_uom_id' => $kg->id, 'is_sellable' => false, 'cost_price' => 120.00, 'reorder_point' => 25],
            ['sku' => 'PKG-BOTTLE-500', 'name' => 'Bottle 500ml (demo)', 'item_type' => 'packaging', 'product_family' => null, 'base_uom_id' => $each->id, 'is_sellable' => false, 'cost_price' => 4.50, 'reorder_point' => 200],
            ['sku' => 'FG-WATER-500', 'name' => 'Drinking water 500ml (demo)', 'item_type' => 'finished', 'product_family' => 'water', 'base_uom_id' => $each->id, 'is_sellable' => true, 'is_purchasable' => false, 'volume_ml' => 500, 'packaging_type' => 'PET Bottle', 'units_per_carton' => 12, 'units_per_case' => 24, 'retail_price' => 20.00, 'wholesale_price' => 16.00, 'distributor_price' => 14.00, 'cost_price' => 9.50, 'reorder_point' => 100, 'shelf_life_days' => 365],
            ['sku' => 'FG-ELEC-500', 'name' => 'Electrolyte drink 500ml (demo)', 'item_type' => 'finished', 'product_family' => 'electrolyte', 'base_uom_id' => $each->id, 'is_sellable' => true, 'is_purchasable' => false, 'volume_ml' => 500, 'packaging_type' => 'Sport Cap Bottle', 'units_per_carton' => 12, 'units_per_case' => 24, 'retail_price' => 45.00, 'wholesale_price' => 36.00, 'distributor_price' => 32.00, 'cost_price' => 21.00, 'reorder_point' => 80, 'shelf_life_days' => 270],
            ['sku' => 'FG-JUICE-500', 'name' => 'Fruit juice 500ml (demo)', 'item_type' => 'finished', 'product_family' => 'juice', 'base_uom_id' => $each->id, 'is_sellable' => true, 'is_purchasable' => false, 'volume_ml' => 500, 'packaging_type' => 'Chilled Grab Bottle', 'units_per_carton' => 12, 'units_per_case' => 24, 'retail_price' => 55.00, 'wholesale_price' => 44.00, 'distributor_price' => 39.00, 'cost_price' => 26.00, 'reorder_point' => 80, 'shelf_life_days' => 180],
        ];

        foreach ($items as $item) {
            Item::query()->firstOrCreate(
                ['sku' => $item['sku']],
                $item + [
                    'track_lots' => true,
                    'requires_inspection' => true,
                    'is_active' => true,
                    'is_purchasable' => $item['is_purchasable'] ?? true,
                    'notes' => 'DEMO fixture — replace with client-approved master data.',
                ]
            );
        }

        Partner::query()->firstOrCreate(
            ['code' => 'SUP-DEMO-01'],
            [
                'name' => 'Demo Packaging Supplier',
                'partner_type' => 'supplier',
                'is_approved' => true,
                'is_active' => true,
                'currency_code' => config('vita.default_currency', 'BDT'),
            ]
        );

        Partner::query()->firstOrCreate(
            ['code' => 'CUS-DEMO-01'],
            [
                'name' => 'Demo Distributor',
                'partner_type' => 'distributor',
                'price_tier' => 'distributor',
                'credit_limit' => 500000.00,
                'payment_terms' => 'Net 30',
                'territory' => 'Dhaka North',
                'is_approved' => true,
                'is_active' => true,
                'currency_code' => config('vita.default_currency', 'BDT'),
            ]
        );

        Partner::query()->firstOrCreate(
            ['code' => 'DLR-DEMO-01'],
            [
                'name' => 'Demo Wholesale Dealer',
                'partner_type' => 'dealer',
                'price_tier' => 'wholesale',
                'credit_limit' => 150000.00,
                'payment_terms' => 'Net 15',
                'territory' => 'Dhanmondi & Mohammadpur',
                'is_approved' => true,
                'is_active' => true,
                'currency_code' => config('vita.default_currency', 'BDT'),
            ]
        );

        if (\Illuminate\Support\Facades\Schema::hasTable('item_categories')) {
            foreach ([
                ['slug' => 'drinking-water', 'name' => 'Drinking Water', 'category_type' => 'finished_good', 'sort_order' => 1],
                ['slug' => 'electrolyte-beverages', 'name' => 'Electrolyte Beverages', 'category_type' => 'finished_good', 'sort_order' => 2],
                ['slug' => 'fruit-juices', 'name' => 'Fruit Juices', 'category_type' => 'finished_good', 'sort_order' => 3],
                ['slug' => 'raw-ingredients', 'name' => 'Raw Ingredients & Concentrates', 'category_type' => 'raw_material', 'sort_order' => 4],
                ['slug' => 'packaging-materials', 'name' => 'Bottles, Caps, Labels & Cartons', 'category_type' => 'packaging', 'sort_order' => 5],
            ] as $cat) {
                \App\Models\ItemCategory::query()->firstOrCreate(['slug' => $cat['slug']], $cat + ['is_active' => true]);
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('delivery_zones')) {
            $zone = \App\Models\DeliveryZone::query()->firstOrCreate(
                ['code' => 'DHK-METRO'],
                ['name' => 'Dhaka Metro Zone', 'cities_covered' => 'Dhaka City', 'delivery_charge' => 80.00, 'free_delivery_min_amount' => 2000.00, 'estimated_days' => '1–2 business days', 'is_active' => true]
            );
            \App\Models\DeliveryZone::query()->firstOrCreate(
                ['code' => 'REG-BD'],
                ['name' => 'Regional Distribution Zone', 'cities_covered' => 'Chattogram, Sylhet, Rajshahi, Khulna', 'delivery_charge' => 250.00, 'free_delivery_min_amount' => 10000.00, 'estimated_days' => '2–4 business days', 'is_active' => true]
            );
            \App\Models\DeliveryPersonnel::query()->firstOrCreate(
                ['code' => 'DRV-01'],
                ['name' => 'Karim Uddin (Demo Driver)', 'phone' => '+8801700000001', 'vehicle_type' => 'Covered Van 3-Ton', 'vehicle_number' => 'DHAKA-METRO-GA-11-2233', 'assigned_zone_id' => $zone->id, 'status' => 'available', 'is_active' => true]
            );
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('expense_categories')) {
            foreach ([
                ['code' => 'EXP-RAW', 'name' => 'Raw materials', 'cost_type' => 'raw_materials'],
                ['code' => 'EXP-PKG', 'name' => 'Packaging', 'cost_type' => 'packaging'],
                ['code' => 'EXP-MFG', 'name' => 'Manufacturing', 'cost_type' => 'manufacturing'],
                ['code' => 'EXP-UTL', 'name' => 'Electricity and utilities', 'cost_type' => 'utilities'],
                ['code' => 'EXP-TRN', 'name' => 'Transportation', 'cost_type' => 'transportation'],
                ['code' => 'EXP-WHS', 'name' => 'Warehouse expenses', 'cost_type' => 'warehouse'],
                ['code' => 'EXP-SAL', 'name' => 'Salaries', 'cost_type' => 'salaries'],
                ['code' => 'EXP-MNT', 'name' => 'Maintenance', 'cost_type' => 'maintenance'],
                ['code' => 'EXP-MKT', 'name' => 'Marketing', 'cost_type' => 'marketing'],
                ['code' => 'EXP-ADM', 'name' => 'Administrative expenses', 'cost_type' => 'administrative'],
                ['code' => 'EXP-MSC', 'name' => 'Miscellaneous expenses', 'cost_type' => 'miscellaneous'],
            ] as $ec) {
                \App\Models\ExpenseCategory::query()->firstOrCreate(['code' => $ec['code']], $ec + ['is_active' => true]);
            }
        }
    }
}
