<?php

namespace App\Domain\Quality;

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Models\Item;
use App\Models\Lot;
use App\Models\StockBalance;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * QA lot disposition. Production completion never implies release.
 * Thresholds / inspection plans are Phase 2; this posts the stock status change only.
 */
class LotReleaseService
{
    public function __construct(private readonly StockLedger $ledger) {}

    public function release(Lot $lot, int $warehouseId, int $userId, ?string $reason = null, ?string $idempotencyKey = null): Lot
    {
        return $this->dispose($lot, $warehouseId, StockStatus::QUARANTINE, StockStatus::RELEASED, $userId, $reason, $idempotencyKey);
    }

    public function block(Lot $lot, int $warehouseId, int $userId, string $reason, ?string $idempotencyKey = null): Lot
    {
        $from = $lot->status === StockStatus::RELEASED ? StockStatus::RELEASED : StockStatus::QUARANTINE;

        return $this->dispose($lot, $warehouseId, $from, StockStatus::BLOCKED, $userId, $reason, $idempotencyKey);
    }

    private function dispose(
        Lot $lot,
        int $warehouseId,
        string $from,
        string $to,
        int $userId,
        ?string $reason,
        ?string $idempotencyKey,
    ): Lot {
        return DB::transaction(function () use ($lot, $warehouseId, $from, $to, $userId, $reason, $idempotencyKey) {
            $locked = Lot::query()->whereKey($lot->id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->findOrFail($locked->item_id);

            $balance = StockBalance::query()
                ->where('item_id', $locked->item_id)
                ->where('lot_id', $locked->id)
                ->where('warehouse_id', $warehouseId)
                ->where('stock_status', $from)
                ->whereNull('bin_id')
                ->lockForUpdate()
                ->first();

            if (! $balance || bccomp((string) $balance->on_hand, '0', 6) <= 0) {
                throw new RuntimeException('No stock available in the source status for this lot/warehouse.');
            }

            if (bccomp((string) $balance->reserved, '0', 6) > 0) {
                throw new RuntimeException('Cannot change status while quantity is reserved.');
            }

            $this->ledger->changeStatus(
                lot: $locked,
                warehouseId: $warehouseId,
                fromStatus: $from,
                toStatus: $to,
                quantity: $balance->on_hand,
                uomId: $item->base_uom_id,
                binId: null,
                userId: $userId,
                reason: $reason ?? "Lot {$locked->lot_number} → {$to}",
                idempotencyKey: $idempotencyKey,
            );

            return $locked->fresh();
        });
    }
}
