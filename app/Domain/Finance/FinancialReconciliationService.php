<?php

namespace App\Domain\Finance;

use App\Domain\Inventory\StockStatus;
use App\Models\OperationalExpense;
use App\Models\Partner;
use App\Models\PaymentTransaction;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\SalesOrderLine;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\SupplierInvoice;
use App\Models\WorkOrder;

class FinancialReconciliationService
{
    public function reconcileInventory(?int $itemId = null, ?int $warehouseId = null): array
    {
        $movementQuery = StockMovement::query()
            ->when($itemId, fn ($q) => $q->where('item_id', $itemId))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $balanceQuery = StockBalance::query()
            ->with('item')
            ->when($itemId, fn ($q) => $q->where('item_id', $itemId))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $reservationQuery = StockReservation::query()
            ->where('status', 'active')
            ->when($itemId, fn ($q) => $q->where('item_id', $itemId))
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId));

        $ledgerPhysical = number_format((float) $movementQuery->sum('quantity'), 6, '.', '');
        $balances = $balanceQuery->get();

        $projectedPhysical = '0.000000';
        $releasedPhysical = '0.000000';
        $projectedReserved = '0.000000';
        $quarantinePhysical = '0.000000';
        $damagedExpiredPhysical = '0.000000';
        $inTransitPhysical = '0.000000';
        $inventoryValuation = '0.00';

        foreach ($balances as $b) {
            $onHand = (string) $b->on_hand;
            $reserved = (string) $b->reserved;
            $projectedPhysical = bcadd($projectedPhysical, $onHand, 6);
            $projectedReserved = bcadd($projectedReserved, $reserved, 6);

            if ($b->stock_status === StockStatus::RELEASED) {
                $releasedPhysical = bcadd($releasedPhysical, $onHand, 6);
            } elseif ($b->stock_status === StockStatus::QUARANTINE) {
                $quarantinePhysical = bcadd($quarantinePhysical, $onHand, 6);
            } elseif (in_array($b->stock_status, [StockStatus::DAMAGED, StockStatus::EXPIRED, StockStatus::BLOCKED], true)) {
                $damagedExpiredPhysical = bcadd($damagedExpiredPhysical, $onHand, 6);
            } elseif ($b->stock_status === StockStatus::IN_TRANSIT) {
                $inTransitPhysical = bcadd($inTransitPhysical, $onHand, 6);
            }

            if (in_array($b->stock_status, [StockStatus::RELEASED, StockStatus::QUARANTINE, StockStatus::IN_TRANSIT], true) && bccomp($onHand, '0', 6) > 0) {
                $unitCost = number_format((float) ($b->item?->cost_price ?? 0), 4, '.', '');
                $inventoryValuation = bcadd($inventoryValuation, bcmul($onHand, $unitCost, 2), 2);
            }
        }

        $activeReservations = number_format((float) $reservationQuery->sum('quantity'), 6, '.', '');
        $availableReleased = bcsub($releasedPhysical, $projectedReserved, 6);
        $variance = bcsub($ledgerPhysical, $projectedPhysical, 6);

        return [
            'ledger_physical_stock' => (float) $ledgerPhysical,
            'projected_physical_stock' => (float) $projectedPhysical,
            'released_physical_stock' => (float) $releasedPhysical,
            'active_reservations' => (float) $activeReservations,
            'projected_reserved_stock' => (float) $projectedReserved,
            'available_stock' => (float) $availableReleased,
            'quarantine_stock' => (float) $quarantinePhysical,
            'damaged_expired_stock' => (float) $damagedExpiredPhysical,
            'in_transit_stock' => (float) $inTransitPhysical,
            'inventory_valuation' => (float) $inventoryValuation,
            'reconciliation_variance' => (float) $variance,
            'is_reconciled' => bccomp($variance, '0', 4) === 0 && bccomp($activeReservations, $projectedReserved, 4) === 0,
        ];
    }

    public function reconcileFinancials(?string $fromDate = null, ?string $toDate = null): array
    {
        $invoicesQ = SalesInvoice::query()->where('status', 'posted')
            ->when($fromDate, fn ($q) => $q->whereDate('invoice_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('invoice_date', '<=', $toDate));

        $invoicedOrderIds = (clone $invoicesQ)->pluck('sales_order_id')->filter()->all();
        $invoicedGross = number_format((float) $invoicesQ->sum('grand_total'), 2, '.', '');

        $uninvoicedOrdersGross = number_format((float) SalesOrder::query()
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->when(! empty($invoicedOrderIds), fn ($q) => $q->whereNotIn('id', $invoicedOrderIds))
            ->when($fromDate, fn ($q) => $q->whereDate('order_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('order_date', '<=', $toDate))
            ->sum('grand_total'), 2, '.', '');

        $grossSalesRevenue = bcadd($invoicedGross, $uninvoicedOrdersGross, 2);

        $returnsTotal = number_format((float) SalesReturn::query()->where('status', 'completed')
            ->when($fromDate, fn ($q) => $q->whereDate('return_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('return_date', '<=', $toDate))
            ->sum('total_amount'), 2, '.', '');

        $netSalesRevenue = bcsub($grossSalesRevenue, $returnsTotal, 2);
        if (bccomp($netSalesRevenue, '0', 2) < 0) {
            $netSalesRevenue = '0.00';
        }

        $netCogs = $this->calculateNetCogs($fromDate, $toDate);
        $grossProfit = bcsub($netSalesRevenue, $netCogs, 2);
        $capitalizedProductionCosts = number_format((float) WorkOrder::query()->sum('total_production_cost'), 2, '.', '');

        $operatingExpenses = number_format((float) OperationalExpense::query()
            ->whereIn('status', ['approved', 'paid'])
            ->whereNull('work_order_id')
            ->whereHas('category', fn ($q) => $q->whereNotIn('cost_type', ['raw_materials', 'packaging']))
            ->when($fromDate, fn ($q) => $q->whereDate('expense_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('expense_date', '<=', $toDate))
            ->sum('amount'), 2, '.', '');

        $allLoggedExpenses = number_format((float) OperationalExpense::query()->whereIn('status', ['approved', 'paid'])
            ->when($fromDate, fn ($q) => $q->whereDate('expense_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('expense_date', '<=', $toDate))
            ->sum('amount'), 2, '.', '');

        $operatingProfit = bcsub($grossProfit, $operatingExpenses, 2);

        $invoiceReceivables = number_format((float) SalesInvoice::query()->where('status', 'posted')->sum('balance_due'), 2, '.', '');
        $partnerReceivables = number_format((float) Partner::query()->whereIn('partner_type', ['customer', 'dealer', 'distributor'])->sum('outstanding_balance'), 2, '.', '');
        $receivables = bccomp($invoiceReceivables, '0', 2) > 0 ? $invoiceReceivables : $partnerReceivables;

        $payables = number_format((float) SupplierInvoice::query()->whereIn('status', ['posted', 'partially_paid'])->sum('balance_due'), 2, '.', '');
        $customerReceipts = number_format((float) PaymentTransaction::query()->where('transaction_type', 'customer_receipt')->where('status', 'completed')->sum('amount'), 2, '.', '');
        $supplierPayments = number_format((float) PaymentTransaction::query()->where('transaction_type', 'supplier_payment')->where('status', 'completed')->sum('amount'), 2, '.', '');

        return [
            'gross_sales_revenue' => (float) $grossSalesRevenue,
            'sales_returns_credits' => (float) $returnsTotal,
            'net_sales_revenue' => (float) $netSalesRevenue,
            'cogs' => (float) $netCogs,
            'gross_profit' => (float) $grossProfit,
            'capitalized_production_costs' => (float) $capitalizedProductionCosts,
            'operating_expenses' => (float) $operatingExpenses,
            'total_expenses_logged' => (float) $allLoggedExpenses,
            'operating_profit' => (float) $operatingProfit,
            'receivables' => (float) $receivables,
            'invoice_receivables' => (float) $invoiceReceivables,
            'partner_receivables' => (float) $partnerReceivables,
            'payables' => (float) $payables,
            'customer_receipts' => (float) $customerReceipts,
            'supplier_payments' => (float) $supplierPayments,
        ];
    }

    private function calculateNetCogs(?string $fromDate = null, ?string $toDate = null): string
    {
        $orderLines = SalesOrderLine::query()
            ->whereHas('salesOrder', fn ($q) => $q->whereNotIn('status', ['cancelled', 'draft'])
                ->when($fromDate, fn ($b) => $b->whereDate('order_date', '>=', $fromDate))
                ->when($toDate, fn ($b) => $b->whereDate('order_date', '<=', $toDate)))
            ->with('item')->get();

        $grossCogs = '0.00';
        foreach ($orderLines as $line) {
            $qty = bccomp((string) $line->qty_dispatched, '0', 6) > 0 ? (string) $line->qty_dispatched : (string) $line->qty_ordered;
            $unitCost = number_format((float) ($line->item?->cost_price ?? 0), 4, '.', '');
            $grossCogs = bcadd($grossCogs, bcmul($qty, $unitCost, 2), 2);
        }

        $restockedReturns = SalesReturnLine::query()
            ->whereHas('salesReturn', fn ($q) => $q->where('status', 'completed')
                ->when($fromDate, fn ($b) => $b->whereDate('return_date', '>=', $fromDate))
                ->when($toDate, fn ($b) => $b->whereDate('return_date', '<=', $toDate)))
            ->where('qty_restocked', '>', 0)->with('item')->get();

        $restockedCogsCredit = '0.00';
        foreach ($restockedReturns as $rLine) {
            $unitCost = number_format((float) ($rLine->item?->cost_price ?? 0), 4, '.', '');
            $restockedCogsCredit = bcadd($restockedCogsCredit, bcmul((string) $rLine->qty_restocked, $unitCost, 2), 2);
        }

        $netCogs = bcsub($grossCogs, $restockedCogsCredit, 2);

        return bccomp($netCogs, '0', 2) < 0 ? '0.00' : $netCogs;
    }
}
