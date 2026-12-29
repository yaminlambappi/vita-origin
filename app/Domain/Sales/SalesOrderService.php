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
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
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

            $orderSubtotal = '0.00';
            foreach (array_values($data['lines']) as $i => $line) {
                $item = Item::query()->find($line['item_id']);
                $qtyOrd = $this->decimal($line['qty_ordered']);
                $uPrice = $this->decimal($line['unit_price'] ?? 0);
                $lineTotal = bcmul($qtyOrd, $uPrice, 2);
                $orderSubtotal = bcadd($orderSubtotal, $lineTotal, 2);
                $costSnap = $item && (float) $item->cost_price > 0
                    ? number_format((float) $item->cost_price, 4, '.', '')
                    : null;

                SalesOrderLine::query()->create([
                    'sales_order_id' => $order->id,
                    'item_id' => $line['item_id'],
                    'uom_id' => $line['uom_id'],
                    'line_no' => $i + 1,
                    'item_name' => $item?->name,
                    'sku_snapshot' => $item?->sku,
                    'qty_ordered' => $qtyOrd,
                    'unit_price' => $uPrice,
                    'unit_cost_snapshot' => $costSnap,
                    'line_total' => $lineTotal,
                ]);
            }

            $order->subtotal = $orderSubtotal;
            $order->grand_total = $orderSubtotal;
            $order->save();

            return $order->load('lines');
        });
    }

    public function confirmAndReserve(SalesOrder $order, int $warehouseId, ?int $userId = null): SalesOrder
    {
        return DB::transaction(function () use ($order, $warehouseId, $userId) {
            $locked = SalesOrder::query()->with('lines')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['draft', 'pending'], true)) {
                throw new RuntimeException('Only draft or pending sales orders can be confirmed.');
            }

            foreach ($locked->lines as $line) {
                $remaining = $this->decimal($line->qty_ordered);
                // FEFO: pick earliest expiry among released, non-expired lots.
                $lots = Lot::query()
                    ->where('item_id', $line->item_id)
                    ->where('status', StockStatus::RELEASED)
                    ->where(function ($q) {
                        $q->whereNull('expires_on')
                            ->orWhereDate('expires_on', '>=', now()->toDateString());
                    })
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
            $locked->warehouse_id = $locked->warehouse_id ?: $warehouseId;
            $locked->confirmed_by = $userId;
            $locked->confirmed_at = now();
            $locked->save();

            return $locked->fresh('lines');
        });
    }

    public function cancel(SalesOrder $order, ?int $userId = null, ?string $reason = null): SalesOrder
    {
        return DB::transaction(function () use ($order, $userId, $reason) {
            $locked = SalesOrder::query()->with('lines')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (in_array($locked->status, ['dispatched', 'delivered', 'completed', 'cancelled'], true)) {
                throw new RuntimeException('Cannot cancel an order in status ' . $locked->status . '.');
            }

            foreach ($locked->lines as $line) {
                $reservations = StockReservation::query()
                    ->where('reference_type', SalesOrderLine::class)
                    ->where('reference_id', $line->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->get();

                foreach ($reservations as $res) {
                    $this->ledger->releaseReservation($res, $userId);
                }

                $line->qty_reserved = '0.000000';
                $line->save();
            }

            $hadInvoice = SalesInvoice::query()->where('sales_order_id', $locked->id)->where('status', 'posted')->exists();
            if (! $hadInvoice && $locked->customer_id && $locked->payment_method === 'credit_terms' && in_array($locked->order_channel, ['dealer', 'distributor'], true)) {
                $partner = \App\Models\Partner::query()->whereKey($locked->customer_id)->lockForUpdate()->first();
                if ($partner) {
                    $nextOut = bcsub((string) $partner->outstanding_balance, (string) $locked->grand_total, 2);
                    $partner->outstanding_balance = bccomp($nextOut, '0', 2) > 0 ? $nextOut : '0.00';
                    $partner->save();
                }
            }

            $locked->status = 'cancelled';
            $locked->cancelled_at = now();
            $locked->cancellation_reason = $reason ?? 'Order cancelled';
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
                if ($lot->expires_on && $lot->expires_on->lt(now()->startOfDay())) {
                    throw new RuntimeException('Expired lot cannot be dispatched.');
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

                $woOutput = \App\Models\WorkOrderOutput::query()->with('workOrder')->where('lot_id', $lot->id)->latest('id')->first();
                $batchUnitCost = $woOutput?->workOrder && (float) $woOutput->workOrder->unit_production_cost > 0
                    ? (float) $woOutput->workOrder->unit_production_cost
                    : (float) ($item->cost_price ?? 0);
                if ($batchUnitCost > 0) {
                    $line->unit_cost_snapshot = number_format($batchUnitCost, 4, '.', '');
                }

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
            if (! in_array($locked->status, ['dispatched', 'partially_dispatched', 'delivered', 'completed', 'closed'], true)) {
                throw new RuntimeException('Invoice requires dispatched quantities.');
            }

            $existingInvoices = SalesInvoice::query()
                ->with('lines')
                ->where('sales_order_id', $locked->id)
                ->where('status', 'posted')
                ->lockForUpdate()
                ->get();

            $invoicedByItem = [];
            foreach ($existingInvoices as $extInv) {
                foreach ($extInv->lines as $extLine) {
                    $invoicedByItem[$extLine->item_id] = bcadd($invoicedByItem[$extLine->item_id] ?? '0.000000', (string) $extLine->quantity, 6);
                }
            }

            $subtotal = '0.00';
            $billableLines = [];
            foreach ($locked->lines as $line) {
                $alreadyInvoiced = $invoicedByItem[$line->item_id] ?? '0.000000';
                $billableQty = bcsub((string) $line->qty_dispatched, $alreadyInvoiced, 6);
                if (bccomp($billableQty, '0', 6) <= 0) {
                    continue;
                }
                $lineTotal = bcmul($billableQty, (string) $line->unit_price, 2);
                $subtotal = bcadd($subtotal, $lineTotal, 2);
                $billableLines[] = ['line' => $line, 'qty' => $billableQty, 'line_total' => $lineTotal];
                $invoicedByItem[$line->item_id] = bcadd($alreadyInvoiced, $billableQty, 6);
            }

            if (empty($billableLines)) {
                throw new RuntimeException('All dispatched quantities for this order have already been invoiced.');
            }

            $isFirstInvoice = $existingInvoices->isEmpty();
            $discountTotal = $isFirstInvoice ? number_format((float) ($locked->discount_total ?? 0), 2, '.', '') : '0.00';
            $taxTotal = $isFirstInvoice ? number_format((float) ($locked->tax_total ?? 0), 2, '.', '') : '0.00';
            $deliveryCharge = $isFirstInvoice ? number_format((float) ($locked->delivery_charge ?? 0), 2, '.', '') : '0.00';
            $grandTotal = bcadd(bcadd(bcsub($subtotal, $discountTotal, 2), $taxTotal, 2), $deliveryCharge, 2);
            if (bccomp($grandTotal, '0', 2) < 0) {
                $grandTotal = '0.00';
            }

            $invoice = SalesInvoice::query()->create([
                'number' => $this->numbers->next('sales_invoice', 'INV'),
                'sales_order_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'status' => 'posted',
                'payment_status' => 'unpaid',
                'currency_code' => $locked->currency_code,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'delivery_charge' => $deliveryCharge,
                'grand_total' => $grandTotal,
                'paid_amount' => '0.00',
                'balance_due' => $grandTotal,
                'invoice_date' => now()->toDateString(),
                'created_by' => $userId,
                'idempotency_key' => $idempotencyKey,
            ]);

            $preChargedAtB2bOrder = $locked->payment_method === 'credit_terms'
                && in_array($locked->order_channel, ['dealer', 'distributor'], true);

            if ($locked->customer_id && ! $preChargedAtB2bOrder) {
                $partner = \App\Models\Partner::query()->whereKey($locked->customer_id)->lockForUpdate()->first();
                if ($partner) {
                    $partner->outstanding_balance = bcadd((string) $partner->outstanding_balance, $grandTotal, 2);
                    $partner->save();
                }
            }

            foreach ($billableLines as $bl) {
                $line = $bl['line'];
                $item = Item::query()->find($line->item_id);
                SalesInvoiceLine::query()->create([
                    'sales_invoice_id' => $invoice->id,
                    'item_id' => $line->item_id,
                    'description' => $item?->name,
                    'quantity' => $bl['qty'],
                    'unit_price' => $line->unit_price,
                    'line_total' => $bl['line_total'],
                ]);
            }

            return $invoice;
        });
    }

    public function recordPayment(SalesOrder $order, array $data): \App\Models\PaymentTransaction
    {
        if (! empty($data['idempotency_key'])) {
            $existing = \App\Models\PaymentTransaction::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($order, $data) {
            $locked = SalesOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $amount = number_format((float) $data['amount'], 2, '.', '');
            if (bccomp($amount, '0', 2) <= 0) {
                throw new InvalidArgumentException('Payment amount must be positive.');
            }

            $invoice = isset($data['sales_invoice_id'])
                ? SalesInvoice::query()->whereKey($data['sales_invoice_id'])->lockForUpdate()->first()
                : SalesInvoice::query()->where('sales_order_id', $locked->id)->lockForUpdate()->first();

            $payment = \App\Models\PaymentTransaction::query()->create([
                'number' => $this->numbers->next('payment', 'PAY'),
                'transaction_type' => 'customer_receipt',
                'partner_id' => $locked->customer_id,
                'sales_order_id' => $locked->id,
                'sales_invoice_id' => $invoice?->id,
                'amount' => $amount,
                'currency_code' => $locked->currency_code ?: 'BDT',
                'payment_method' => $data['payment_method'] ?? ($locked->payment_method ?: 'cash'),
                'reference_number' => $data['reference_number'] ?? null,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $data['recorded_by'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $locked->paid_total = bcadd((string) $locked->paid_total, $amount, 2);
            $orderTarget = bccomp((string) $locked->grand_total, '0', 2) > 0
                ? (string) $locked->grand_total
                : (string) ($invoice?->grand_total ?? '0.00');
            if (bccomp($orderTarget, '0', 2) > 0) {
                $locked->payment_status = bccomp((string) $locked->paid_total, $orderTarget, 2) >= 0 ? 'paid' : 'partially_paid';
            } else {
                $locked->payment_status = 'paid';
            }
            $locked->save();

            if ($invoice) {
                $invoice->paid_amount = bcadd((string) $invoice->paid_amount, $amount, 2);
                $due = bcsub((string) $invoice->grand_total, (string) $invoice->paid_amount, 2);
                $invoice->balance_due = bccomp($due, '0', 2) > 0 ? $due : '0.00';
                $invoice->payment_status = bccomp($invoice->balance_due, '0', 2) <= 0 ? 'paid' : 'partially_paid';
                $invoice->save();
            }

            if ($locked->customer_id) {
                $partner = \App\Models\Partner::query()->whereKey($locked->customer_id)->lockForUpdate()->first();
                if ($partner) {
                    $nextOut = bcsub((string) $partner->outstanding_balance, $amount, 2);
                    $partner->outstanding_balance = bccomp($nextOut, '0', 2) > 0 ? $nextOut : '0.00';
                    $partner->save();
                }
            }

            return $payment;
        });
    }

    public function processReturn(SalesOrder $order, array $data): SalesReturn
    {
        if (! empty($data['idempotency_key'])) {
            $existing = SalesReturn::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('lines');
            }
        }

        return DB::transaction(function () use ($order, $data) {
            $locked = SalesOrder::query()->with('lines')->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $warehouseId = (int) ($data['warehouse_id'] ?? $locked->warehouse_id);
            $invoice = SalesInvoice::query()->where('sales_order_id', $locked->id)->lockForUpdate()->first();

            $returnDoc = SalesReturn::query()->create([
                'number' => $this->numbers->next('sales_return', 'RET'),
                'sales_order_id' => $locked->id,
                'sales_invoice_id' => $invoice?->id,
                'customer_id' => $locked->customer_id,
                'warehouse_id' => $warehouseId,
                'status' => 'completed',
                'condition_status' => $data['condition_status'] ?? 'restockable',
                'resolution_type' => $data['resolution_type'] ?? 'credit_note',
                'total_amount' => '0.00',
                'reason' => $data['reason'] ?? 'Customer return',
                'inspection_notes' => $data['inspection_notes'] ?? null,
                'requested_by' => $data['user_id'] ?? null,
                'approved_by' => $data['user_id'] ?? null,
                'inspected_by' => $data['user_id'] ?? null,
                'return_date' => $data['return_date'] ?? now()->toDateString(),
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $totalReturnAmount = '0.00';

            foreach ($data['lines'] as $lineInput) {
                $orderLine = $locked->lines->firstWhere('id', (int) ($lineInput['sales_order_line_id'] ?? 0))
                    ?? $locked->lines->firstWhere('item_id', (int) $lineInput['item_id']);
                $qty = $this->decimal($lineInput['qty_returned']);
                if (bccomp($qty, '0', 6) <= 0) {
                    throw new InvalidArgumentException('Return quantity must be positive.');
                }

                if ($orderLine) {
                    $maxEligible = bccomp((string) $orderLine->qty_dispatched, '0', 6) > 0
                        ? (string) $orderLine->qty_dispatched
                        : (string) $orderLine->qty_ordered;
                    $remainingReturnable = bcsub($maxEligible, (string) $orderLine->qty_returned, 6);
                    if (bccomp($qty, $remainingReturnable, 6) > 0) {
                        throw new RuntimeException('Return quantity cannot exceed remaining fulfilled/ordered quantity.');
                    }
                }

                $condition = $lineInput['condition'] ?? 'good';
                $unitPrice = (string) ($lineInput['unit_price'] ?? $orderLine?->unit_price ?? '0.00');
                $lineTotal = bcmul($qty, $unitPrice, 2);
                $totalReturnAmount = bcadd($totalReturnAmount, $lineTotal, 2);

                $isRestockable = $condition === 'good';
                $stockStatus = match ($condition) {
                    'good' => StockStatus::RELEASED,
                    'expired' => StockStatus::EXPIRED,
                    default => StockStatus::DAMAGED,
                };

                $item = Item::query()->findOrFail($lineInput['item_id']);
                $uomId = $orderLine?->uom_id ?? $item->base_uom_id;
                $costSnap = $orderLine && (float) ($orderLine->unit_cost_snapshot ?? 0) > 0
                    ? (string) $orderLine->unit_cost_snapshot
                    : number_format((float) ($item->cost_price ?? 0), 4, '.', '');

                SalesReturnLine::query()->create([
                    'sales_return_id' => $returnDoc->id,
                    'sales_order_line_id' => $orderLine?->id,
                    'item_id' => $item->id,
                    'lot_id' => $lineInput['lot_id'] ?? null,
                    'uom_id' => $uomId,
                    'qty_returned' => $qty,
                    'qty_restocked' => $isRestockable ? $qty : '0.000000',
                    'qty_written_off' => $isRestockable ? '0.000000' : $qty,
                    'unit_price' => $unitPrice,
                    'unit_cost_snapshot' => $costSnap,
                    'line_total' => $lineTotal,
                    'condition' => $condition,
                ]);

                $this->ledger->post([
                    'movement_type' => 'receipt',
                    'item_id' => $item->id,
                    'lot_id' => $lineInput['lot_id'] ?? null,
                    'warehouse_id' => $warehouseId,
                    'uom_id' => $uomId,
                    'quantity' => $qty,
                    'stock_status' => $stockStatus,
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $returnDoc->id,
                    'created_by' => $data['user_id'] ?? null,
                    'idempotency_key' => 'ret-' . $returnDoc->id . '-item-' . $item->id . '-' . ($lineInput['lot_id'] ?? 'nolot'),
                    'reason' => 'Sales return ' . $returnDoc->number . ' (' . $condition . ')',
                ]);

                if ($orderLine) {
                    $orderLine->qty_returned = bcadd((string) $orderLine->qty_returned, $qty, 6);
                    $orderLine->save();
                }
            }

            $returnDoc->total_amount = $totalReturnAmount;
            $returnDoc->save();

            $allReturned = $locked->lines->every(fn (SalesOrderLine $l) => bccomp((string) $l->qty_returned, (string) $l->qty_dispatched, 6) >= 0 && bccomp((string) $l->qty_dispatched, '0', 6) > 0);
            $locked->status = $allReturned ? 'returned' : 'partially_returned';
            $isRefund = ($data['resolution_type'] ?? 'credit_note') === 'refund';

            if ($isRefund) {
                $locked->payment_status = $allReturned ? 'refunded' : 'partially_refunded';
                $refundCashAmt = min((float) $totalReturnAmount, (float) $locked->paid_total);
                $unpaidCreditReduction = max(0.0, (float) $totalReturnAmount - $refundCashAmt);

                if ($refundCashAmt > 0) {
                    \App\Models\PaymentTransaction::query()->create([
                        'number' => $this->numbers->next('payment', 'REF'),
                        'transaction_type' => 'customer_refund',
                        'partner_id' => $locked->customer_id,
                        'sales_order_id' => $locked->id,
                        'sales_invoice_id' => $invoice?->id,
                        'sales_return_id' => $returnDoc->id,
                        'amount' => number_format($refundCashAmt, 2, '.', ''),
                        'currency_code' => $locked->currency_code ?: 'BDT',
                        'payment_method' => $locked->payment_method ?: 'cash',
                        'payment_date' => $data['return_date'] ?? now()->toDateString(),
                        'status' => 'completed',
                        'notes' => 'Refund for return ' . $returnDoc->number,
                        'recorded_by' => $data['user_id'] ?? null,
                    ]);
                    $locked->paid_total = number_format(max(0.0, (float) $locked->paid_total - $refundCashAmt), 2, '.', '');
                    if ($invoice) {
                        $invoice->paid_amount = number_format(max(0.0, (float) $invoice->paid_amount - $refundCashAmt), 2, '.', '');
                    }
                }
                $arReduction = number_format($unpaidCreditReduction, 2, '.', '');
            } else {
                $arReduction = $totalReturnAmount;
            }
            $locked->save();

            if ($invoice) {
                $nextDue = bcsub((string) $invoice->balance_due, $arReduction, 2);
                $invoice->balance_due = bccomp($nextDue, '0', 2) > 0 ? $nextDue : '0.00';
                if ($isRefund) {
                    $invoice->payment_status = $allReturned ? 'refunded' : 'partially_refunded';
                } elseif (bccomp($invoice->balance_due, '0', 2) <= 0 && bccomp((string) $invoice->paid_amount, '0', 2) > 0) {
                    $invoice->payment_status = 'paid';
                }
                $invoice->save();
            }

            if ($locked->customer_id && bccomp($arReduction, '0', 2) > 0) {
                $partner = \App\Models\Partner::query()->whereKey($locked->customer_id)->lockForUpdate()->first();
                if ($partner) {
                    $nextOut = bcsub((string) $partner->outstanding_balance, $arReduction, 2);
                    $partner->outstanding_balance = bccomp($nextOut, '0', 2) > 0 ? $nextOut : '0.00';
                    $partner->save();
                }
            }

            return $returnDoc->load('lines');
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
