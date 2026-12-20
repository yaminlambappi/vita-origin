<?php

namespace App\Domain\Sales;

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Models\Item;
use App\Models\Lot;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceLine;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\Shipment;
use App\Models\ShipmentLine;
use App\Models\StockReservation;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class SalesOrderService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly StockLedger $ledger,
    ) {}

    /**
     * @param  array{
     *   organization_id: int,
     *   site_id: int,
     *   customer_id: int,
     *   order_date: string,
     *   created_by?: ?int,
     *   currency_code?: string,
     *   notes?: ?string,
     *   idempotency_key?: ?string,
     *   lines: list<array{item_id:int,uom_id:int,qty_ordered:numeric,unit_price?:numeric}>
     * }  $data
     */
    public function createDraft(array $data): SalesOrder
    {
        if (empty($data['lines'])) {
            throw new InvalidArgumentException('Sales order requires lines.');
        }

        if (! empty($data['idempotency_key'])) {
            $existing = SalesOrder::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('lines');
            }
        }

        return DB::transaction(function () use ($data) {
            $order = SalesOrder::query()->create([
                'number' => $this->numbers->next('sales_order', 'SO'),
                'organization_id' => $data['organization_id'],
                'site_id' => $data['site_id'],
                'customer_id' => $data['customer_id'],
                'status' => 'draft',
                'currency_code' => $data['currency_code'] ?? config('vita.default_currency', 'BDT'),
                'order_date' => $data['order_date'],
                'created_by' => $data['created_by'] ?? null,
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            foreach (array_values($data['lines']) as $i => $line) {
                SalesOrderLine::query()->create([
                    'sales_order_id' => $order->id,
                    'item_id' => $line['item_id'],
                    'uom_id' => $line['uom_id'],
                    'line_no' => $i + 1,
                    'qty_ordered' => $this->decimal($line['qty_ordered']),
                    'unit_price' => $this->decimal($line['unit_price'] ?? 0),
                ]);
            }

            return $order->load('lines');
        });
    }

    public function confirmAndReserve(SalesOrder $order, int $warehouseId, int $userId): SalesOrder
    {
        return DB::transaction(function () use ($order, $warehouseId, $userId) {
            $locked = SalesOrder::query()->with('lines')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft') {
                throw new RuntimeException('Only draft sales orders can be confirmed.');
            }

            foreach ($locked->lines as $line) {
                $remaining = $this->decimal($line->qty_ordered);
                // FEFO: pick earliest expiry among released lots.
                $lots = Lot::query()
                    ->where('item_id', $line->item_id)
                    ->where('status', StockStatus::RELEASED)
                    ->orderByRaw('expires_on IS NULL, expires_on ASC')
                    ->lockForUpdate()
                    ->get();

                foreach ($lots as $lot) {
                    if (bccomp($remaining, '0', 6) <= 0) {
                        break;
                    }
                    $available = $this->ledger->available($line->item_id, $warehouseId, $lot->id);
                    if (bccomp($available, '0', 6) <= 0) {
                        continue;
                    }
                    $take = bccomp($available, $remaining, 6) > 0 ? $remaining : $available;
                    $this->ledger->reserve([
                        'item_id' => $line->item_id,
                        'lot_id' => $lot->id,
                        'warehouse_id' => $warehouseId,
                        'quantity' => $take,
                        'stock_status' => StockStatus::RELEASED,
                        'reference_type' => SalesOrderLine::class,
                        'reference_id' => $line->id,
                        'created_by' => $userId,
                        'idempotency_key' => 'so-' . $locked->id . '-line-' . $line->id . '-lot-' . $lot->id,
                    ]);
                    $line->qty_reserved = bcadd((string) $line->qty_reserved, $take, 6);
                    $remaining = bcsub($remaining, $take, 6);
                }

                if (bccomp($remaining, '0', 6) > 0) {
                    throw new RuntimeException("Insufficient released stock for item {$line->item_id}.");
                }
                $line->save();
            }

            $locked->status = 'confirmed';
            $locked->save();

            return $locked->fresh('lines');
        });
    }

    /**
     * Partial dispatch consuming reservations against released lots only.
     *
     * @param  array{
     *   warehouse_id: int,
     *   dispatched_by?: ?int,
     *   idempotency_key?: ?string,
     *   lines: list<array{sales_order_line_id:int,lot_id:int,quantity:numeric}>
     * }  $data
     */
    public function dispatch(SalesOrder $order, array $data): Shipment
    {
        if (empty($data['lines'])) {
            throw new InvalidArgumentException('Dispatch requires lines.');
        }

        if (! empty($data['idempotency_key'])) {
            $existing = Shipment::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('lines');
            }
        }

        return DB::transaction(function () use ($order, $data) {
            $locked = SalesOrder::query()->with('lines')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['confirmed', 'partially_dispatched'], true)) {
                throw new RuntimeException('Sales order is not open for dispatch.');
            }

            $shipment = Shipment::query()->create([
                'number' => $this->numbers->next('shipment', 'SHP'),
                'sales_order_id' => $locked->id,
                'warehouse_id' => $data['warehouse_id'],
                'status' => 'posted',
                'dispatched_at' => now(),
                'dispatched_by' => $data['dispatched_by'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            foreach ($data['lines'] as $incoming) {
                $line = $locked->lines->firstWhere('id', (int) $incoming['sales_order_line_id']);
                if (! $line) {
                    throw new InvalidArgumentException('Dispatch line does not belong to this order.');
                }

                $qty = $this->decimal($incoming['quantity']);
                $lot = Lot::query()->lockForUpdate()->findOrFail($incoming['lot_id']);
                if ($lot->status !== StockStatus::RELEASED) {
                    throw new RuntimeException('Only released, non-blocked lots may be dispatched.');
                }
                if ((int) $lot->item_id !== (int) $line->item_id) {
                    throw new InvalidArgumentException('Lot/item mismatch on dispatch.');
                }

                $open = bcsub((string) $line->qty_ordered, (string) $line->qty_dispatched, 6);
                if (bccomp($qty, $open, 6) > 0) {
                    throw new RuntimeException('Dispatch quantity exceeds open ordered quantity.');
                }

                // Consume matching reservation if present.
                $reservation = StockReservation::query()
                    ->where('reference_type', SalesOrderLine::class)
                    ->where('reference_id', $line->id)
                    ->where('lot_id', $lot->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if ($reservation) {
                    if (bccomp((string) $reservation->quantity, $qty, 6) < 0) {
                        throw new RuntimeException('Dispatch exceeds reserved quantity for this lot.');
                    }
                    // Release reservation then issue stock (net: on_hand down, reserved down).
                    $this->ledger->releaseReservation($reservation, $data['dispatched_by'] ?? null);
                    if (bccomp((string) $reservation->quantity, $qty, 6) > 0) {
                        // Re-reserve leftover.
                        $this->ledger->reserve([
                            'item_id' => $line->item_id,
                            'lot_id' => $lot->id,
                            'warehouse_id' => $data['warehouse_id'],
                            'quantity' => bcsub((string) $reservation->quantity, $qty, 6),
                            'reference_type' => SalesOrderLine::class,
                            'reference_id' => $line->id,
                            'created_by' => $data['dispatched_by'] ?? null,
                            'idempotency_key' => 'so-re-' . $locked->id . '-' . $line->id . '-' . $lot->id . '-' . $shipment->id,
                        ]);
                    }
                }

                $item = Item::query()->findOrFail($line->item_id);
                $this->ledger->post([
                    'movement_type' => 'issue',
                    'item_id' => $line->item_id,
                    'lot_id' => $lot->id,
                    'warehouse_id' => $data['warehouse_id'],
                    'uom_id' => $line->uom_id,
                    'quantity' => bcmul($qty, '-1', 6),
                    'stock_status' => StockStatus::RELEASED,
                    'reference_type' => Shipment::class,
                    'reference_id' => $shipment->id,
                    'created_by' => $data['dispatched_by'] ?? null,
                    'idempotency_key' => ($data['idempotency_key'] ?? ('shp-' . $shipment->id)) . ':line:' . $line->id . ':lot:' . $lot->id,
                    'reason' => 'Shipment ' . $shipment->number,
                ]);

                ShipmentLine::query()->create([
                    'shipment_id' => $shipment->id,
                    'sales_order_line_id' => $line->id,
                    'item_id' => $line->item_id,
                    'lot_id' => $lot->id,
                    'uom_id' => $line->uom_id,
                    'quantity' => $qty,
                ]);

                $line->qty_dispatched = bcadd((string) $line->qty_dispatched, $qty, 6);
                $line->save();
            }

            $locked->load('lines');
            $fully = $locked->lines->every(fn (SalesOrderLine $l) => bccomp((string) $l->qty_dispatched, (string) $l->qty_ordered, 6) >= 0);
            $locked->status = $fully ? 'dispatched' : 'partially_dispatched';
            $locked->save();

            return $shipment->load('lines');
        });
    }

    public function invoice(SalesOrder $order, int $userId, ?string $idempotencyKey = null): SalesInvoice
    {
        if ($idempotencyKey) {
            $existing = SalesInvoice::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($order, $userId, $idempotencyKey) {
            $locked = SalesOrder::query()->with('lines')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['dispatched', 'partially_dispatched', 'closed'], true)) {
                throw new RuntimeException('Invoice requires dispatched quantities.');
            }

            $subtotal = '0.00';
            foreach ($locked->lines as $line) {
                if (bccomp((string) $line->qty_dispatched, '0', 6) <= 0) {
                    continue;
                }
                $lineTotal = bcmul((string) $line->qty_dispatched, (string) $line->unit_price, 2);
                $subtotal = bcadd($subtotal, $lineTotal, 2);
            }

            $invoice = SalesInvoice::query()->create([
                'number' => $this->numbers->next('sales_invoice', 'INV'),
                'sales_order_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'status' => 'posted',
                'currency_code' => $locked->currency_code,
                'subtotal' => $subtotal,
                'tax_total' => '0.00', // tax rules blocked until client confirmation
                'grand_total' => $subtotal,
                'invoice_date' => now()->toDateString(),
                'created_by' => $userId,
                'idempotency_key' => $idempotencyKey,
            ]);

            foreach ($locked->lines as $line) {
                if (bccomp((string) $line->qty_dispatched, '0', 6) <= 0) {
                    continue;
                }
                $item = Item::query()->find($line->item_id);
                SalesInvoiceLine::query()->create([
                    'sales_invoice_id' => $invoice->id,
                    'item_id' => $line->item_id,
                    'description' => $item?->name,
                    'quantity' => $line->qty_dispatched,
                    'unit_price' => $line->unit_price,
                    'line_total' => bcmul((string) $line->qty_dispatched, (string) $line->unit_price, 2),
                ]);
            }

            return $invoice;
        });
    }

    private function decimal(mixed $value): string
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Numeric value required.');
        }

        return number_format((float) $value, 6, '.', '');
    }
}
