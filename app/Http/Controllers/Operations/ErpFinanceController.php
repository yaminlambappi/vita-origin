<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Shared\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;
use App\Models\OperationalExpense;
use App\Models\Partner;
use App\Models\PaymentTransaction;
use App\Models\PurchaseOrder;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Site;
use App\Models\SupplierInvoice;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ErpFinanceController extends Controller
{
    public function __construct(private readonly DocumentNumberGenerator $numbers) {}

    public function overview()
    {
        $fin = app(\App\Domain\Finance\FinancialReconciliationService::class)->reconcileFinancials();
        $salesRevenue = $fin['net_sales_revenue'];
        $totalReceipts = $fin['customer_receipts'];
        $receivables = $fin['receivables'];
        $payables = $fin['payables'];
        $operationalExpenses = $fin['operating_expenses'];
        $productionCosts = $fin['capitalized_production_costs'];
        $cogs = $fin['cogs'];
        $grossProfit = $fin['gross_profit'];
        $operatingProfit = $fin['operating_profit'];
        $closingCash = $fin['closing_cash'];
        $inventoryValuation = $fin['inventory_valuation'];

        $recentTransactions = PaymentTransaction::query()->with(['partner', 'salesOrder', 'purchaseOrder'])->latest()->limit(10)->get();

        return view('operations.erp.finance.overview', compact(
            'salesRevenue', 'totalReceipts', 'receivables', 'payables',
            'operationalExpenses', 'productionCosts', 'cogs', 'grossProfit', 'operatingProfit',
            'closingCash', 'inventoryValuation', 'recentTransactions'
        ));
    }

    public function revenue()
    {
        $invoices = SalesInvoice::query()->with(['salesOrder', 'customer'])->latest('invoice_date')->paginate(20);
        $orders = SalesOrder::query()->with('customer')->whereNotIn('status', ['cancelled', 'draft'])->latest('order_date')->limit(20)->get();

        return view('operations.erp.finance.revenue', compact('invoices', 'orders'));
    }

    public function payments()
    {
        $payments = PaymentTransaction::query()->with(['partner', 'salesOrder', 'salesInvoice', 'purchaseOrder', 'supplierInvoice'])->latest('payment_date')->paginate(25);

        return view('operations.erp.finance.payments', compact('payments'));
    }

    public function receivables()
    {
        $invoices = SalesInvoice::query()->with(['customer', 'salesOrder'])->where('balance_due', '>', 0)->orderBy('invoice_date')->get();
        $partners = Partner::query()->whereIn('partner_type', ['customer', 'dealer', 'distributor'])->where('outstanding_balance', '>', 0)->orderByDesc('outstanding_balance')->get();

        return view('operations.erp.finance.receivables', compact('invoices', 'partners'));
    }

    public function payables()
    {
        $supplierInvoices = SupplierInvoice::query()->with(['supplier', 'purchaseOrder'])->latest('invoice_date')->get();
        $purchaseOrders = PurchaseOrder::query()->with('supplier')->whereIn('status', ['approved', 'partially_received', 'received'])->latest()->get();
        $suppliers = Partner::query()->where('partner_type', 'supplier')->orderBy('name')->get();

        return view('operations.erp.finance.payables', compact('supplierInvoices', 'purchaseOrders', 'suppliers'));
    }

    public function storeSupplierInvoice(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'purchase_order_id' => ['required', 'exists:purchase_orders,id'],
            'supplier_invoice_no' => ['nullable', 'string', 'max:64'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date'],
            'grand_total' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $po = PurchaseOrder::query()->findOrFail($data['purchase_order_id']);
        $inv = DB::transaction(function () use ($po, $data, $request) {
            $amtFmt = number_format((float) $data['grand_total'], 2, '.', '');
            $created = SupplierInvoice::query()->create([
                'number' => $this->numbers->next('supplier_invoice', 'SINV'),
                'purchase_order_id' => $po->id,
                'supplier_id' => $po->supplier_id,
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => $amtFmt,
                'grand_total' => $amtFmt,
                'paid_amount' => 0,
                'balance_due' => $amtFmt,
                'status' => 'posted',
                'created_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($po->supplier_id) {
                $supplier = Partner::query()->whereKey($po->supplier_id)->lockForUpdate()->first();
                if ($supplier) {
                    $supplier->outstanding_balance = bcadd((string) $supplier->outstanding_balance, $amtFmt, 2);
                    $supplier->save();
                }
            }

            return $created;
        });

        flash()->success("Supplier invoice {$inv->number} recorded.");

        return back();
    }

    public function paySupplierInvoice(Request $request, SupplierInvoice $supplierInvoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:64'],
            'reference_number' => ['nullable', 'string', 'max:120'],
        ]);

        if (bccomp(number_format((float) $data['amount'], 2, '.', ''), (string) $supplierInvoice->balance_due, 2) > 0) {
            return back()->withErrors(['amount' => 'Supplier payment amount cannot exceed the open balance due on this invoice.']);
        }

        DB::transaction(function () use ($supplierInvoice, $data, $request) {
            $locked = SupplierInvoice::query()->whereKey($supplierInvoice->id)->lockForUpdate()->firstOrFail();
            $amt = number_format((float) $data['amount'], 2, '.', '');
            if (bccomp($amt, (string) $locked->balance_due, 2) > 0) {
                throw new \RuntimeException('Payment exceeds remaining balance due.');
            }

            PaymentTransaction::query()->create([
                'number' => $this->numbers->next('payment', 'PAY'),
                'transaction_type' => 'supplier_payment',
                'partner_id' => $locked->supplier_id,
                'purchase_order_id' => $locked->purchase_order_id,
                'supplier_invoice_id' => $locked->id,
                'amount' => $amt,
                'currency_code' => 'BDT',
                'payment_method' => $data['payment_method'],
                'reference_number' => $data['reference_number'] ?? null,
                'payment_date' => now()->toDateString(),
                'status' => 'completed',
                'recorded_by' => $request->user()->id,
            ]);

            $locked->paid_amount = bcadd((string) $locked->paid_amount, $amt, 2);
            $due = bcsub((string) $locked->grand_total, (string) $locked->paid_amount, 2);
            $locked->balance_due = bccomp($due, '0', 2) > 0 ? $due : '0.00';
            $locked->status = bccomp($locked->balance_due, '0', 2) <= 0 ? 'paid' : 'partially_paid';
            $locked->save();

            if ($locked->purchase_order_id) {
                $po = PurchaseOrder::query()->whereKey($locked->purchase_order_id)->lockForUpdate()->first();
                if ($po) {
                    $po->paid_total = bcadd((string) $po->paid_total, $amt, 2);
                    $po->payment_status = bccomp((string) $po->paid_total, (string) $locked->grand_total, 2) >= 0 ? 'paid' : 'partially_paid';
                    $po->save();
                }
            }

            if ($locked->supplier_id) {
                $supplier = Partner::query()->whereKey($locked->supplier_id)->lockForUpdate()->first();
                if ($supplier) {
                    $nextOut = bcsub((string) $supplier->outstanding_balance, $amt, 2);
                    $supplier->outstanding_balance = bccomp($nextOut, '0', 2) > 0 ? $nextOut : '0.00';
                    $supplier->save();
                }
            }
        });

        flash()->success('Supplier payment recorded.');

        return back();
    }

    public function expenses()
    {
        $expenses = OperationalExpense::query()->with(['category', 'warehouse', 'workOrder', 'creator'])->latest('expense_date')->paginate(20);
        $categories = ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $workOrders = WorkOrder::query()->latest()->limit(20)->get();

        return view('operations.erp.finance.expenses', compact('expenses', 'categories', 'warehouses', 'workOrders'));
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'expense_category_id' => ['required', 'exists:expense_categories,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'work_order_id' => ['nullable', 'exists:work_orders,id'],
            'vendor_name' => ['nullable', 'string', 'max:150'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:64'],
            'reference_number' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $path = $request->hasFile('attachment') ? $request->file('attachment')->store('expenses', 'local') : null;
        unset($data['attachment']);

        $exp = OperationalExpense::query()->create($data + [
            'number' => $this->numbers->next('expense', 'EXP'),
            'site_id' => Site::query()->value('id'),
            'currency_code' => 'BDT',
            'attachment_path' => $path,
            'status' => 'approved',
            'created_by' => $request->user()->id,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        if (! empty($exp->work_order_id)) {
            $wo = WorkOrder::query()->find($exp->work_order_id);
            if ($wo) {
                app(\App\Domain\Manufacturing\WorkOrderService::class)->recalculateCost($wo);
            }
        }

        flash()->success("Operational expense {$exp->number} recorded.");

        return back();
    }

    public function expenseCategories()
    {
        $categories = ExpenseCategory::query()->withCount('expenses')->withSum('expenses', 'amount')->orderBy('name')->get();

        return view('operations.erp.finance.expense-categories', compact('categories'));
    }

    public function storeExpenseCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:expense_categories,code'],
            'name' => ['required', 'string', 'max:150'],
            'cost_type' => ['required', 'in:raw_materials,packaging,manufacturing,utilities,transportation,warehouse,salaries,maintenance,marketing,administrative,miscellaneous'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        ExpenseCategory::query()->create($data + ['is_active' => true]);
        flash()->success('Expense category created.');

        return back();
    }

    public function productionCosts()
    {
        $workOrders = WorkOrder::query()->with(['outputItem', 'issues.item', 'outputs'])->latest()->paginate(20);

        return view('operations.erp.finance.production-costs', compact('workOrders'));
    }
}
