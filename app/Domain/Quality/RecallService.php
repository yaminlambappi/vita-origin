<?php

namespace App\Domain\Quality;

use App\Models\Lot;
use App\Models\LotGenealogy;
use App\Models\ShipmentLine;
use Illuminate\Support\Collection;

/**
 * Forward/backward lot genealogy for mock recalls.
 */
class RecallService
{
    /**
     * @return array{root: Lot, upstream: Collection<int, Lot>, downstream: Collection<int, Lot>, shipments: Collection<int, ShipmentLine>}
     */
    public function trace(Lot $lot): array
    {
        return [
            'root' => $lot->load('item'),
            'upstream' => $this->walkUpstream($lot),
            'downstream' => $this->walkDownstream($lot),
            'shipments' => ShipmentLine::query()
                ->with(['lot', 'shipment.salesOrder.customer'])
                ->whereIn('lot_id', $this->walkDownstream($lot)->pluck('id')->push($lot->id)->unique())
                ->get(),
        ];
    }

    /** @return Collection<int, Lot> */
    private function walkUpstream(Lot $lot): Collection
    {
        $found = collect();
        $frontier = [$lot->id];
        while ($frontier !== []) {
            $parents = LotGenealogy::query()->whereIn('child_lot_id', $frontier)->pluck('parent_lot_id')->all();
            $parents = array_values(array_diff($parents, $found->pluck('id')->all(), [$lot->id]));
            if ($parents === []) {
                break;
            }
            $lots = Lot::query()->with('item')->whereIn('id', $parents)->get();
            $found = $found->merge($lots);
            $frontier = $lots->pluck('id')->all();
        }

        return $found->unique('id')->values();
    }

    /** @return Collection<int, Lot> */
    private function walkDownstream(Lot $lot): Collection
    {
        $found = collect();
        $frontier = [$lot->id];
        while ($frontier !== []) {
            $children = LotGenealogy::query()->whereIn('parent_lot_id', $frontier)->pluck('child_lot_id')->all();
            $children = array_values(array_diff($children, $found->pluck('id')->all(), [$lot->id]));
            if ($children === []) {
                break;
            }
            $lots = Lot::query()->with('item')->whereIn('id', $children)->get();
            $found = $found->merge($lots);
            $frontier = $lots->pluck('id')->all();
        }

        return $found->unique('id')->values();
    }
}
