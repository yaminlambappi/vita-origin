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
            ['sku' => 'ING-WATER-SRC', 'name' => 'Source water (demo)', 'item_type' => 'ingredient', 'product_family' => 'water', 'base_uom_id' => $litre->id, 'is_sellable' => false],
            ['sku' => 'ING-ELECTROLYTE', 'name' => 'Electrolyte blend (demo placeholder)', 'item_type' => 'ingredient', 'product_family' => 'electrolyte', 'base_uom_id' => $kg->id, 'is_sellable' => false],
            ['sku' => 'PKG-BOTTLE-500', 'name' => 'Bottle 500ml (demo)', 'item_type' => 'packaging', 'product_family' => null, 'base_uom_id' => $each->id, 'is_sellable' => false],
            ['sku' => 'FG-WATER-500', 'name' => 'Drinking water 500ml (demo)', 'item_type' => 'finished', 'product_family' => 'water', 'base_uom_id' => $each->id, 'is_sellable' => true, 'is_purchasable' => false],
            ['sku' => 'FG-ELEC-500', 'name' => 'Electrolyte drink 500ml (demo)', 'item_type' => 'finished', 'product_family' => 'electrolyte', 'base_uom_id' => $each->id, 'is_sellable' => true, 'is_purchasable' => false],
            ['sku' => 'FG-JUICE-500', 'name' => 'Fruit juice 500ml (demo)', 'item_type' => 'finished', 'product_family' => 'juice', 'base_uom_id' => $each->id, 'is_sellable' => true, 'is_purchasable' => false],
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
                'is_approved' => true,
                'is_active' => true,
                'currency_code' => config('vita.default_currency', 'BDT'),
            ]
        );
    }
}
