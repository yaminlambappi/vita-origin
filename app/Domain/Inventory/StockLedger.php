<?php

namespace App\Domain\Inventory;

use App\Models\Lot;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class StockLedger
{
    /**
     * Post an immutable stock movement and update the balance projection.
     *
     * @param  array{
     *   movement_type: string,
     *   item_id: int,
     *   warehouse_id: int,
     *   uom_id: int,
     *   quantity: string|float|int,
     *   stock_status: string,
     *   lot_id?: ?int,
     *   bin_id?: ?int,
     *   reference_type?: ?string,
     *   reference_id?: ?int,
     *   created_by?: ?int,
     *   idempotency_key?: ?string,
     *   reason?: ?string,
     *   occurred_at?: \DateTimeInterface|string|null,
     *   allow_negative?: bool
     * }  $payload
     */
    public function post(array $payload): StockMovement
    {
        $quantity = $this->decimal($payload['quantity'] ?? null);
        if ($quantity === '0.000000' || bccomp($quantity, '0', 6) === 0) {
            throw new InvalidArgumentException('Stock movement quantity cannot be zero.');
        }

        if (! in_array($payload['stock_status'], StockStatus::all(), true)) {
            throw new InvalidArgumentException('Invalid stock status.');
        }

        if (! empty($payload['idempotency_key'])) {
            $existing = StockMovement::query()->where('idempotency_key', $payload['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($payload, $quantity) {
            $balance = $this->lockBalance(
                (int) $payload['item_id'],
                $payload['lot_id'] ?? null,
                (int) $payload['warehouse_id'],
                $payload['bin_id'] ?? null,
                (string) $payload['stock_status'],
            );

            $allowNegative = (bool) ($payload['allow_negative'] ?? config('vita.stock.allow_negative_available'));
            $nextOnHand = bcadd($balance->on_hand, $quantity, 6);

            if (! $allowNegative && bccomp($nextOnHand, '0', 6) < 0) {
                throw new RuntimeException('Insufficient on-hand stock for this movement.');
            }

            if (! $allowNegative && bccomp(bcsub($nextOnHand, $balance->reserved, 6), '0', 6) < 0 && bccomp($quantity, '0', 6) < 0) {
                // Outbound movement must leave available (on_hand - reserved) non-negative.
                throw new RuntimeException('Insufficient available stock for this movement.');
            }

            $balance->on_hand = $nextOnHand;
            $balance->save();

            return StockMovement::query()->create([
                'uuid' => (string) Str::uuid(),
                'movement_type' => $payload['movement_type'],
                'item_id' => $payload['item_id'],
                'lot_id' => $payload['lot_id'] ?? null,
                'warehouse_id' => $payload['warehouse_id'],
                'bin_id' => $payload['bin_id'] ?? null,
                'uom_id' => $payload['uom_id'],
                'quantity' => $quantity,
                'stock_status' => $payload['stock_status'],
                'reference_type' => $payload['reference_type'] ?? null,
                'reference_id' => $payload['reference_id'] ?? null,
                'created_by' => $payload['created_by'] ?? null,
                'idempotency_key' => $payload['idempotency_key'] ?? null,
                'reason' => $payload['reason'] ?? null,
                'occurred_at' => $payload['occurred_at'] ?? now(),
            ]);
        });
    }

    /**
     * Reverse a posted movement by posting an opposite immutable entry.
     */
    public function reverse(StockMovement $movement, ?int $userId = null, ?string $reason = null, ?string $idempotencyKey = null): StockMovement
    {
        if ($movement->reversed_movement_id) {
            throw new RuntimeException('Movement has already been reversed.');
        }

        if (StockMovement::query()->where('reversed_movement_id', $movement->id)->exists()) {
            throw new RuntimeException('A reversal already exists for this movement.');
        }

        return DB::transaction(function () use ($movement, $userId, $reason, $idempotencyKey) {
            $locked = StockMovement::query()->whereKey($movement->id)->lockForUpdate()->firstOrFail();

            $reversal = $this->post([
                'movement_type' => 'reverse',
                'item_id' => $locked->item_id,
                'lot_id' => $locked->lot_id,
                'warehouse_id' => $locked->warehouse_id,
                'bin_id' => $locked->bin_id,
                'uom_id' => $locked->uom_id,
                'quantity' => bcmul($locked->quantity, '-1', 6),
                'stock_status' => $locked->stock_status,
                'reference_type' => $locked->reference_type,
                'reference_id' => $locked->reference_id,
                'created_by' => $userId,
                'idempotency_key' => $idempotencyKey,
                'reason' => $reason ?? 'Reversal of movement #' . $locked->id,
                'allow_negative' => true,
            ]);

            $locked->reversed_movement_id = $reversal->id;
            $locked->save();

            return $reversal;
        });
    }

    /**
     * Change lot stock status (e.g. quarantine → released) by transferring quantity between status buckets.
     */
    public function changeStatus(
        Lot $lot,
        int $warehouseId,
        string $fromStatus,
        string $toStatus,
        string|float|int $quantity,
        int $uomId,
        ?int $binId = null,
        ?int $userId = null,
        ?string $reason = null,
        ?string $idempotencyKey = null,
    ): void {
        if ($fromStatus === $toStatus) {
            throw new InvalidArgumentException('From and to stock status must differ.');
        }

        $qty = $this->decimal($quantity);
        if (bccomp($qty, '0', 6) <= 0) {
            throw new InvalidArgumentException('Status change quantity must be positive.');
        }

        DB::transaction(function () use ($lot, $warehouseId, $fromStatus, $toStatus, $qty, $uomId, $binId, $userId, $reason, $idempotencyKey) {
            $this->post([
                'movement_type' => 'issue',
                'item_id' => $lot->item_id,
                'lot_id' => $lot->id,
                'warehouse_id' => $warehouseId,
                'bin_id' => $binId,
                'uom_id' => $uomId,
                'quantity' => bcmul($qty, '-1', 6),
                'stock_status' => $fromStatus,
                'reference_type' => Lot::class,
                'reference_id' => $lot->id,
                'created_by' => $userId,
                'idempotency_key' => $idempotencyKey ? $idempotencyKey . ':out' : null,
                'reason' => $reason,
            ]);

            $this->post([
                'movement_type' => 'receipt',
                'item_id' => $lot->item_id,
                'lot_id' => $lot->id,
                'warehouse_id' => $warehouseId,
                'bin_id' => $binId,
                'uom_id' => $uomId,
                'quantity' => $qty,
                'stock_status' => $toStatus,
                'reference_type' => Lot::class,
                'reference_id' => $lot->id,
                'created_by' => $userId,
                'idempotency_key' => $idempotencyKey ? $idempotencyKey . ':in' : null,
                'reason' => $reason,
            ]);

            if ($toStatus === StockStatus::RELEASED || $toStatus === StockStatus::BLOCKED || $toStatus === StockStatus::EXPIRED) {
                $lot->status = $toStatus;
                $lot->save();
            }
        });
    }

    /**
     * Reserve available released stock. Concurrent callers serialize on the balance row.
     */
    public function reserve(array $payload): StockReservation
    {
        $quantity = $this->decimal($payload['quantity'] ?? null);
        if (bccomp($quantity, '0', 6) <= 0) {
            throw new InvalidArgumentException('Reservation quantity must be positive.');
        }

        if (! empty($payload['idempotency_key'])) {
            $existing = StockReservation::query()->where('idempotency_key', $payload['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($payload, $quantity) {
            $status = $payload['stock_status'] ?? StockStatus::RELEASED;
            $balance = $this->lockBalance(
                (int) $payload['item_id'],
                $payload['lot_id'] ?? null,
                (int) $payload['warehouse_id'],
                $payload['bin_id'] ?? null,
                $status,
            );

            $available = bcsub($balance->on_hand, $balance->reserved, 6);
            if (bccomp($available, $quantity, 6) < 0) {
                throw new RuntimeException('Insufficient available stock to reserve.');
            }

            $balance->reserved = bcadd($balance->reserved, $quantity, 6);
            $balance->save();

            /** @var \App\Domain\Shared\DocumentNumberGenerator $numbers */
            $numbers = app(\App\Domain\Shared\DocumentNumberGenerator::class);

            return StockReservation::query()->create([
                'number' => $numbers->next('stock_reservation', 'RSV'),
                'item_id' => $payload['item_id'],
                'lot_id' => $payload['lot_id'] ?? null,
                'warehouse_id' => $payload['warehouse_id'],
                'bin_id' => $payload['bin_id'] ?? null,
                'stock_status' => $status,
                'quantity' => $quantity,
                'status' => 'active',
                'reference_type' => $payload['reference_type'] ?? null,
                'reference_id' => $payload['reference_id'] ?? null,
                'created_by' => $payload['created_by'] ?? null,
                'idempotency_key' => $payload['idempotency_key'] ?? null,
                'expires_at' => $payload['expires_at'] ?? null,
            ]);
        });
    }

    public function releaseReservation(StockReservation $reservation, ?int $userId = null): StockReservation
    {
        return DB::transaction(function () use ($reservation, $userId) {
            $locked = StockReservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'active') {
                return $locked;
            }

            $balance = $this->lockBalance(
                $locked->item_id,
                $locked->lot_id,
                $locked->warehouse_id,
                $locked->bin_id,
                $locked->stock_status,
            );

            $balance->reserved = bcsub($balance->reserved, $locked->quantity, 6);
            if (bccomp($balance->reserved, '0', 6) < 0) {
                throw new RuntimeException('Reserved quantity projection is inconsistent.');
            }
            $balance->save();

            $locked->status = 'released';
            $locked->save();

            return $locked;
        });
    }

    public function onHand(int $itemId, int $warehouseId, ?int $lotId = null, string $status = StockStatus::RELEASED, ?int $binId = null): string
    {
        $balance = StockBalance::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('stock_status', $status)
            ->when($lotId === null, fn ($q) => $q->whereNull('lot_id'), fn ($q) => $q->where('lot_id', $lotId))
            ->when($binId === null, fn ($q) => $q->whereNull('bin_id'), fn ($q) => $q->where('bin_id', $binId))
            ->first();

        return $balance ? (string) $balance->on_hand : '0.000000';
    }

    public function available(int $itemId, int $warehouseId, ?int $lotId = null, ?int $binId = null, string $status = StockStatus::RELEASED): string
    {
        $balance = StockBalance::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('stock_status', $status)
            ->when($lotId === null, fn ($q) => $q->whereNull('lot_id'), fn ($q) => $q->where('lot_id', $lotId))
            ->when($binId === null, fn ($q) => $q->whereNull('bin_id'), fn ($q) => $q->where('bin_id', $binId))
            ->first();

        if (! $balance) {
            return '0.000000';
        }

        return bcsub($balance->on_hand, $balance->reserved, 6);
    }

    private function lockBalance(int $itemId, ?int $lotId, int $warehouseId, ?int $binId, string $status): StockBalance
    {
        $query = StockBalance::query()
            ->where('item_id', $itemId)
            ->where('warehouse_id', $warehouseId)
            ->where('stock_status', $status)
            ->when($lotId === null, fn ($q) => $q->whereNull('lot_id'), fn ($q) => $q->where('lot_id', $lotId))
            ->when($binId === null, fn ($q) => $q->whereNull('bin_id'), fn ($q) => $q->where('bin_id', $binId));

        $balance = $query->lockForUpdate()->first();

        if ($balance) {
            return $balance;
        }

        try {
            return StockBalance::query()->create([
                'item_id' => $itemId,
                'lot_id' => $lotId,
                'warehouse_id' => $warehouseId,
                'bin_id' => $binId,
                'stock_status' => $status,
                'on_hand' => '0.000000',
                'reserved' => '0.000000',
            ]);
        } catch (\Throwable) {
            $balance = $query->lockForUpdate()->first();
            if (! $balance) {
                throw new RuntimeException('Unable to lock stock balance row.');
            }

            return $balance;
        }
    }

    private function decimal(mixed $value): string
    {
        if ($value === null || $value === '') {
            throw new InvalidArgumentException('Quantity is required.');
        }

        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Quantity must be numeric.');
        }

        return number_format((float) $value, 6, '.', '');
    }
}
