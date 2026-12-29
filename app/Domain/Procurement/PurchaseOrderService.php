<?php

namespace App\Domain\Procurement;

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptLine;
use App\Models\Item;
use App\Models\Lot;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class PurchaseOrderService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly StockLedger $ledger,
    ) {}

    /**
     * @param  array{
     *   organization_id: int,
     *   site_id: int,
     *   supplier_id: int,
     *   order_date: string,
     *   expected_date?: ?string,
     *   currency_code?: string,
     *   requested_by?: ?int,
     *   notes?: ?string,
     *   idempotency_key?: ?string,
     *   lines: list<array{item_id:int,uom_id:int,qty_ordered:numeric,unit_price?:numeric,tax_rate?:numeric,description?:?string}>
     * }  $data
     */
    public function createDraft(array $data): PurchaseOrder
    {
        if (empty($data['lines'])) {
            throw new InvalidArgumentException('A purchase order requires at least one line.');
        }

        if (! empty($data['idempotency_key'])) {
            $existing = PurchaseOrder::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('lines');
            }
        }

        return DB::transaction(function () use ($data) {
            $po = PurchaseOrder::query()->create([
                'number' => $this->numbers->next('purchase_order', 'PO'),
                'organization_id' => $data['organization_id'],
                'site_id' => $data['site_id'],
                'supplier_id' => $data['supplier_id'],
                'status' => 'draft',
                'currency_code' => $data['currency_code'] ?? config('vita.default_currency', 'BDT'),
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'requested_by' => $data['requested_by'] ?? null,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $poSubtotal = '0.00';
            $poTaxTotal = '0.00';

            foreach (array_values($data['lines']) as $index => $line) {
                $qtyOrd = $this->decimal($line['qty_ordered']);
                $uPrice = $this->decimal($line['unit_price'] ?? 0);
                $tRate = $this->decimal($line['tax_rate'] ?? 0, 4);
                $lineSub = bcmul($qtyOrd, $uPrice, 2);
                $lineTax = bcmul($lineSub, bcdiv($tRate, '100', 6), 2);
                $poSubtotal = bcadd($poSubtotal, $lineSub, 2);
                $poTaxTotal = bcadd($poTaxTotal, $lineTax, 2);

                PurchaseOrderLine::query()->create([
                    'purchase_order_id' => $po->id,
                    'item_id' => $line['item_id'],
                    'uom_id' => $line['uom_id'],
                    'line_no' => $index + 1,
                    'qty_ordered' => $qtyOrd,
                    'qty_received' => '0.000000',
                    'unit_price' => $uPrice,
                    'tax_rate' => $tRate,
                    'description' => $line['description'] ?? null,
                ]);
            }

            $po->subtotal = $poSubtotal;
            $po->tax_total = $poTaxTotal;
            $po->grand_total = bcadd($poSubtotal, $poTaxTotal, 2);
            $po->save();

            return $po->load('lines');
        });
    }

    public function submit(PurchaseOrder $purchaseOrder): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder) {
            $po = PurchaseOrder::query()->whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if ($po->status !== 'draft') {
                throw new RuntimeException('Only draft purchase orders can be submitted.');
            }
            if ($po->lines()->count() === 0) {
                throw new RuntimeException('Cannot submit an empty purchase order.');
            }
            $po->status = 'submitted';
            $po->save();

            return $po->fresh('lines');
        });
    }

    public function approve(PurchaseOrder $purchaseOrder, int $approverId): PurchaseOrder
    {
        return DB::transaction(function () use ($purchaseOrder, $approverId) {
            $po = PurchaseOrder::query()->whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if (! in_array($po->status, ['draft', 'submitted'], true)) {
                throw new RuntimeException('Purchase order cannot be approved in its current status.');
            }
            if (config('vita.procurement.require_po_authorization') && $po->requested_by && (int) $po->requested_by === $approverId) {
                // Soft segregation: same user may not approve their own PO when authorization is required.
                // Superusers can still be modeled via a dedicated policy later.
                throw new RuntimeException('Requester cannot approve their own purchase order.');
            }
            $po->status = 'approved';
            $po->approved_by = $approverId;
            $po->approved_at = now();
            $po->save();

            return $po->fresh('lines');
        });
    }

    /**
     * Partial or full goods receipt into quarantine (default).
     *
     * @param  array{
     *   warehouse_id: int,
     *   received_by?: ?int,
     *   received_at?: mixed,
     *   supplier_reference?: ?string,
     *   notes?: ?string,
     *   idempotency_key?: ?string,
     *   lines: list<array{
     *     purchase_order_line_id: int,
     *     qty_received: numeric,
     *     bin_id?: ?int,
     *     lot_number?: ?string,
     *     manufactured_on?: ?string,
     *     expires_on?: ?string
     *   }>
     * }  $data
     */
    public function receive(PurchaseOrder $purchaseOrder, array $data): GoodsReceipt
    {
        if (empty($data['lines'])) {
            throw new InvalidArgumentException('Receipt requires at least one line.');
        }

        if (! empty($data['idempotency_key'])) {
            $existing = GoodsReceipt::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('lines');
            }
        }

        return DB::transaction(function () use ($purchaseOrder, $data) {
            $po = PurchaseOrder::query()->with('lines')->whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if (! in_array($po->status, ['approved', 'partially_received'], true)) {
                throw new RuntimeException('Only approved purchase orders can be received.');
            }

            $receipt = GoodsReceipt::query()->create([
                'number' => $this->numbers->next('goods_receipt', 'GRN'),
                'purchase_order_id' => $po->id,
                'warehouse_id' => $data['warehouse_id'],
                'received_by' => $data['received_by'] ?? null,
                'status' => 'posted',
                'received_at' => $data['received_at'] ?? now(),
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $stockStatus = config('vita.stock.default_receipt_status', StockStatus::QUARANTINE);

            foreach ($data['lines'] as $incoming) {
                /** @var PurchaseOrderLine $line */
                $line = $po->lines->firstWhere('id', (int) $incoming['purchase_order_line_id']);
                if (! $line) {
                    throw new InvalidArgumentException('Receipt line does not belong to this purchase order.');
                }

                $qty = $this->decimal($incoming['qty_received']);
                if (bccomp($qty, '0', 6) <= 0) {
                    throw new InvalidArgumentException('Received quantity must be positive.');
                }

                $remaining = bcsub($line->qty_ordered, $line->qty_received, 6);
                if (bccomp($qty, $remaining, 6) > 0) {
                    throw new RuntimeException("Received quantity exceeds remaining ordered quantity for line {$line->line_no}.");
                }

                $item = Item::query()->whereKey($line->item_id)->lockForUpdate()->firstOrFail();
                $preReceiptOnHand = (float) \App\Models\StockBalance::query()
                    ->where('item_id', $item->id)
                    ->whereIn('stock_status', [StockStatus::RELEASED, StockStatus::QUARANTINE, StockStatus::IN_TRANSIT])
                    ->sum('on_hand');
                $lotNumber = $incoming['lot_number'] ?? ($item->track_lots ? $receipt->number . '-L' . $line->line_no : null);

                $receiptLine = GoodsReceiptLine::query()->create([
                    'goods_receipt_id' => $receipt->id,
                    'purchase_order_line_id' => $line->id,
                    'item_id' => $line->item_id,
                    'uom_id' => $line->uom_id,
                    'bin_id' => $incoming['bin_id'] ?? null,
                    'qty_received' => $qty,
                    'qty_accepted' => null,
                    'qty_rejected' => '0.000000',
                    'lot_number' => $lotNumber,
                    'manufactured_on' => $incoming['manufactured_on'] ?? null,
                    'expires_on' => $incoming['expires_on'] ?? null,
                ]);

                $lotId = null;
                if ($item->track_lots) {
                    $lot = Lot::query()->firstOrCreate(
                        ['item_id' => $item->id, 'lot_number' => $lotNumber],
                        [
                            'status' => $stockStatus,
                            'manufactured_on' => $incoming['manufactured_on'] ?? null,
                            'expires_on' => $incoming['expires_on'] ?? null,
                            'supplier_id' => $po->supplier_id,
                            'source_receipt_line_id' => $receiptLine->id,
                        ]
                    );
                    $lotId = $lot->id;
                }

                $this->ledger->post([
                    'movement_type' => 'receipt',
                    'item_id' => $line->item_id,
                    'lot_id' => $lotId,
                    'warehouse_id' => $data['warehouse_id'],
                    'bin_id' => $incoming['bin_id'] ?? null,
                    'uom_id' => $line->uom_id,
                    'quantity' => $qty,
                    'stock_status' => $stockStatus,
                    'reference_type' => GoodsReceipt::class,
                    'reference_id' => $receipt->id,
                    'created_by' => $data['received_by'] ?? null,
                    'idempotency_key' => ($data['idempotency_key'] ?? ('grn-' . $receipt->id)) . ':line:' . $line->id,
                    'reason' => 'Goods receipt ' . $receipt->number,
                    'occurred_at' => $data['received_at'] ?? now(),
                ]);

                $line->qty_received = bcadd($line->qty_received, $qty, 6);
                $line->save();

                if ((float) $line->unit_price > 0) {
                    $incomingCost = (float) $line->unit_price;
                    $receivedQty = (float) $qty;
                    $oldCost = (float) ($item->cost_price ?? 0);
                    if ($preReceiptOnHand <= 0.0001 || $oldCost <= 0.0001) {
                        $item->cost_price = number_format($incomingCost, 2, '.', '');
                    } else {
                        $weighted = (($preReceiptOnHand * $oldCost) + ($receivedQty * $incomingCost)) / ($preReceiptOnHand + $receivedQty);
                        $item->cost_price = number_format($weighted, 2, '.', '');
                    }
                    $item->save();
                }
            }

            $po->load('lines');
            $fullyReceived = $po->lines->every(fn (PurchaseOrderLine $l) => bccomp($l->qty_received, $l->qty_ordered, 6) >= 0);
            $po->status = $fullyReceived ? 'received' : 'partially_received';
            $po->save();

            return $receipt->load('lines');
        });
    }

    private function decimal(mixed $value, int $scale = 6): string
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Numeric value required.');
        }

        return number_format((float) $value, $scale, '.', '');
    }
}
