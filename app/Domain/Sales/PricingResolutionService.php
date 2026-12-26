<?php

namespace App\Domain\Sales;

use App\Domain\Inventory\StockStatus;
use App\Models\BusinessConfiguration;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Partner;
use App\Models\Service;
use App\Models\StockBalance;
use App\Models\UnitOfMeasure;

class PricingResolutionService
{
    public function resolveItemForService(Service $service, ?string $variantCode = null): Item
    {
        $family = ($service->relationLoaded('category') ? $service->category?->slug : null) ?: $service->familySlug();

        $linked = Item::query()->where('service_id', $service->id)->where('is_active', true)->first();
        if ($linked) {
            return $linked;
        }

        $skuBySlug = [
            'drinking-water' => 'FG-WATER-500',
            'electrolyte-drink' => 'FG-ELEC-500',
            'fruit-juice' => 'FG-JUICE-500',
        ];
        if (isset($skuBySlug[$service->slug])) {
            $bySku = Item::query()->where('sku', $skuBySlug[$service->slug])->first();
            if ($bySku) {
                return $bySku;
            }
        }

        $byFamily = Item::query()
            ->where('product_family', $family)
            ->where('item_type', 'finished')
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if ($byFamily) {
            return $byFamily;
        }

        $uom = UnitOfMeasure::query()->firstOrCreate(
            ['code' => 'EA'],
            ['name' => 'Each (Bottle)', 'dimension' => 'count', 'decimal_places' => 0, 'is_active' => true]
        );

        $defaults = match ($family) {
            'electrolyte' => ['retail' => 45.00, 'wholesale' => 36.00, 'distributor' => 32.00, 'cost' => 21.00, 'vol' => 500],
            'juice' => ['retail' => 55.00, 'wholesale' => 44.00, 'distributor' => 39.00, 'cost' => 26.00, 'vol' => 500],
            default => ['retail' => 20.00, 'wholesale' => 16.00, 'distributor' => 14.00, 'cost' => 9.50, 'vol' => 500],
        };

        $sku = 'FG-' . strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $service->slug), 0, 10)) . '-' . $service->id;

        return Item::query()->firstOrCreate(
            ['sku' => $sku],
            [
                'name' => $service->name,
                'service_id' => $service->id,
                'item_type' => 'finished',
                'product_family' => in_array($family, ['water', 'electrolyte', 'juice'], true) ? $family : 'water',
                'base_uom_id' => $uom->id,
                'volume_ml' => $defaults['vol'],
                'packaging_type' => 'PET Bottle',
                'units_per_carton' => 12,
                'units_per_case' => 24,
                'retail_price' => $defaults['retail'],
                'wholesale_price' => $defaults['wholesale'],
                'distributor_price' => $defaults['distributor'],
                'cost_price' => $defaults['cost'],
                'min_order_qty' => 1,
                'reorder_point' => 80,
                'shelf_life_days' => 270,
                'track_lots' => true,
                'requires_inspection' => true,
                'is_sellable' => true,
                'is_purchasable' => false,
                'website_visible' => true,
                'is_active' => true,
            ]
        );
    }

    public function availableStockForItem(Item $item, ?int $warehouseId = null): array
    {
        if (! $item->is_active || ! $item->is_sellable) {
            return [
                'has_tracked_stock' => true,
                'available_qty' => 0.0,
                'quarantine_qty' => 0.0,
                'expired_or_blocked_qty' => 0.0,
                'is_purchasable' => false,
                'badge_label' => 'Unavailable',
                'badge_tone' => 'danger',
            ];
        }

        $balances = StockBalance::query()
            ->with('lot')
            ->where('item_id', $item->id)
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->get();

        $lotsCount = Lot::query()->where('item_id', $item->id)->count();
        $hasTrackedStock = $balances->isNotEmpty() || $lotsCount > 0;

        $availableQty = 0.0;
        $quarantineQty = 0.0;
        $expiredOrBlockedQty = 0.0;
        $today = now()->toDateString();

        foreach ($balances as $b) {
            $onHand = (float) $b->on_hand;
            $reserved = (float) $b->reserved;
            $net = max(0.0, $onHand - $reserved);

            $lotExpired = $b->lot && $b->lot->expires_on && $b->lot->expires_on->toDateString() < $today;
            $lotNotReleased = $b->lot && $b->lot->status !== StockStatus::RELEASED;

            if ($b->stock_status === StockStatus::RELEASED && ! $lotExpired && ! $lotNotReleased) {
                $availableQty += $net;
            } elseif ($b->stock_status === StockStatus::QUARANTINE || ($b->lot && $b->lot->status === StockStatus::QUARANTINE)) {
                $quarantineQty += $onHand;
            } else {
                $expiredOrBlockedQty += $onHand;
            }
        }

        $isPurchasable = ! $hasTrackedStock || $availableQty > 0;
        $reorderPoint = (float) ($item->reorder_point ?? 24);

        if (! $isPurchasable) {
            $label = $quarantineQty > 0 ? 'In QA Quarantine (Not Released)' : 'Out of Stock';
            $tone = 'danger';
        } elseif ($hasTrackedStock && $availableQty <= $reorderPoint) {
            $label = 'Low Stock (' . number_format($availableQty, 0) . ' bottles available)';
            $tone = 'warning';
        } else {
            $label = $hasTrackedStock
                ? 'In Stock (' . number_format($availableQty, 0) . ' bottles ready)'
                : 'In Stock · Ready for Dispatch';
            $tone = 'success';
        }

        return [
            'has_tracked_stock' => $hasTrackedStock,
            'available_qty' => round($availableQty, 2),
            'quarantine_qty' => round($quarantineQty, 2),
            'expired_or_blocked_qty' => round($expiredOrBlockedQty, 2),
            'is_purchasable' => $isPurchasable,
            'badge_label' => $label,
            'badge_tone' => $tone,
        ];
    }


    public function resolveLinePrice(Item $item, string $packUnit = 'bottle', float $packQty = 1, ?Partner $partner = null, ?string $variantCode = null): array
    {
        $packUnit = in_array($packUnit, ['bottle', 'carton', 'case'], true) ? $packUnit : 'bottle';
        $packQty = max(1.0, $packQty);

        $unitsPerCarton = (int) $item->units_per_carton > 1 ? (int) $item->units_per_carton : 12;
        $unitsPerCase = (int) $item->units_per_case > 1 ? (int) $item->units_per_case : 24;

        $multiplier = match ($packUnit) {
            'carton' => $unitsPerCarton,
            'case' => $unitsPerCase,
            default => 1,
        };

        $sizeFactor = match ($variantCode) {
            '250ml' => 0.75,
            '330ml' => 0.80,
            '1000ml' => 1.75,
            '1500ml' => 2.25,
            default => 1.00,
        };

        $baseQty = $packQty * $multiplier;
        $isApprovedB2b = $partner && $partner->is_approved && $partner->is_active && $partner->status === 'active'
            && in_array($partner->partner_type, ['dealer', 'distributor'], true);

        $regularRetailUnit = round((float) ($item->retail_price > 0 ? $item->retail_price : 20.00) * $sizeFactor, 2);

        if ($isApprovedB2b && $partner->partner_type === 'distributor') {
            $baseUnit = round((float) ($item->distributor_price > 0 ? $item->distributor_price : ($item->wholesale_price ?: $item->retail_price)) * $sizeFactor, 2);
            $priceTier = 'distributor';
        } elseif ($isApprovedB2b && $partner->partner_type === 'dealer') {
            $baseUnit = round((float) ($item->wholesale_price > 0 ? $item->wholesale_price : $item->retail_price) * $sizeFactor, 2);
            $priceTier = 'wholesale';
        } else {
            $baseUnit = $regularRetailUnit;
            $priceTier = 'retail';
        }

        $discountPercent = 0.0;
        if ($variantCode !== null && $priceTier === 'retail' && $packUnit === 'case') {
            $discountPercent = 5.0;
        } elseif ($variantCode !== null && $priceTier === 'wholesale' && $baseQty >= 240) {
            $discountPercent = 3.0;
        }

        $effectiveUnit = $discountPercent > 0
            ? round($baseUnit * (1 - ($discountPercent / 100)), 2)
            : $baseUnit;

        $lineGross = round($baseQty * $baseUnit, 2);
        $lineSubtotal = round($baseQty * $effectiveUnit, 2);
        $discountAmount = max(0.0, round($lineGross - $lineSubtotal, 2));
        $taxRate = (float) ($item->tax_rate ?? 0);
        $taxAmount = round($lineSubtotal * ($taxRate / 100), 2);
        $lineTotal = round($lineSubtotal + $taxAmount, 2);

        return [
            'item_id' => $item->id,
            'sku' => $item->sku,
            'variant_code' => $variantCode ?: ((int) ($item->volume_ml ?: 500) . 'ml'),
            'pack_unit' => $packUnit,
            'pack_multiplier' => $multiplier,
            'pack_qty' => $packQty,
            'base_qty' => $baseQty,
            'price_tier' => $priceTier,
            'regular_unit_price' => $baseUnit,
            'unit_price' => $effectiveUnit,
            'pack_price' => round($effectiveUnit * $multiplier, 2),
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'line_subtotal' => $lineSubtotal,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'line_total' => $lineTotal,
        ];
    }

    public function minimumOrderQtyForPartner(?Partner $partner, ?Item $item = null): int
    {
        if (! $partner || ! in_array($partner->partner_type, ['dealer', 'distributor'], true)) {
            return max(1, (int) ($item?->min_order_qty ?? 1));
        }

        if ($partner->partner_type === 'distributor') {
            return (int) BusinessConfiguration::getValue('distributor_min_order_qty', 120);
        }

        return (int) BusinessConfiguration::getValue('dealer_min_order_qty', 24);
    }
}