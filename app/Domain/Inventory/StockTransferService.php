<?php

namespace App\Domain\Inventory;

use App\Domain\Shared\DocumentNumberGenerator;
use App\Models\Item;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockTransferService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly StockLedger $ledger,
    ) {}

    /**
     * @param  array{
     *   item_id: int,
     *   lot_id?: ?int,
     *   from_warehouse_id: int,
     *   to_warehouse_id: int,
     *   from_bin_id?: ?int,
     *   to_bin_id?: ?int,
     *   stock_status: string,
     *   quantity: numeric,
     *   created_by?: ?int,
     *   notes?: ?string,
     *   idempotency_key?: ?string
     * }  $data
     */
    public function transfer(array $data): StockTransfer
    {
        if ((int) $data['from_warehouse_id'] === (int) $data['to_warehouse_id']
            && ($data['from_bin_id'] ?? null) === ($data['to_bin_id'] ?? null)) {
            throw new InvalidArgumentException('Source and destination must differ.');
        }

        if (! empty($data['idempotency_key'])) {
            $existing = StockTransfer::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        $qty = number_format((float) $data['quantity'], 6, '.', '');
        if (bccomp($qty, '0', 6) <= 0) {
            throw new InvalidArgumentException('Transfer quantity must be positive.');
        }

        return DB::transaction(function () use ($data, $qty) {
            $item = Item::query()->findOrFail($data['item_id']);

            $transfer = StockTransfer::query()->create([
                'number' => $this->numbers->next('stock_transfer', 'TRF'),
                'item_id' => $data['item_id'],
                'lot_id' => $data['lot_id'] ?? null,
                'from_warehouse_id' => $data['from_warehouse_id'],
                'to_warehouse_id' => $data['to_warehouse_id'],
                'from_bin_id' => $data['from_bin_id'] ?? null,
                'to_bin_id' => $data['to_bin_id'] ?? null,
                'stock_status' => $data['stock_status'],
                'quantity' => $qty,
                'status' => 'posted',
                'created_by' => $data['created_by'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'notes' => $data['notes'] ?? null,
                'transferred_at' => now(),
            ]);

            $baseKey = $data['idempotency_key'] ?? ('trf-' . $transfer->id);

            $this->ledger->post([
                'movement_type' => 'transfer_out',
                'item_id' => $data['item_id'],
                'lot_id' => $data['lot_id'] ?? null,
                'warehouse_id' => $data['from_warehouse_id'],
                'bin_id' => $data['from_bin_id'] ?? null,
                'uom_id' => $item->base_uom_id,
                'quantity' => bcmul($qty, '-1', 6),
                'stock_status' => $data['stock_status'],
                'reference_type' => StockTransfer::class,
                'reference_id' => $transfer->id,
                'created_by' => $data['created_by'] ?? null,
                'idempotency_key' => $baseKey . ':out',
                'reason' => 'Transfer ' . $transfer->number,
            ]);

            $this->ledger->post([
                'movement_type' => 'transfer_in',
                'item_id' => $data['item_id'],
                'lot_id' => $data['lot_id'] ?? null,
                'warehouse_id' => $data['to_warehouse_id'],
                'bin_id' => $data['to_bin_id'] ?? null,
                'uom_id' => $item->base_uom_id,
                'quantity' => $qty,
                'stock_status' => $data['stock_status'],
                'reference_type' => StockTransfer::class,
                'reference_id' => $transfer->id,
                'created_by' => $data['created_by'] ?? null,
                'idempotency_key' => $baseKey . ':in',
                'reason' => 'Transfer ' . $transfer->number,
            ]);

            return $transfer;
        });
    }
}
