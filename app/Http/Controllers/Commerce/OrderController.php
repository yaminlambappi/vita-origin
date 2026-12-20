<?php

namespace App\Http\Controllers\Commerce;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderItemLinkRequest;
use App\Models\Bundle;
use App\Models\CustomerCommunication;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\CustomerMailer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent($this->filtered($request)->with('customer:id,name,email'))
                ->editColumn('reference', fn (Order $order) => '<a href="' . route('orders.show', $order) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($order->reference) . '</a>'
                    . ($order->is_test ? ' <span class="badge badge-light-secondary">Test</span>' : '')
                    . ($order->needs_attention ? ' <span class="badge badge-light-danger">Needs attention</span>' : ''))
                ->addColumn('customer', fn (Order $order) => '<a href="' . route('customers.show', $order->customer_id) . '" class="text-gray-800 text-hover-primary">' . e($order->customer->email) . '</a>')
                ->editColumn('product_name', fn (Order $order) => e($order->product_name))
                ->editColumn('amount_cents', fn (Order $order) => e($order->formattedAmount()) . ($order->refunded_amount_cents > 0 ? '<div class="text-danger fs-7">−' . e(money($order->refunded_amount_cents, $order->currency)) . '</div>' : ''))
                ->editColumn('status', fn (Order $order) => $order->statusBadge())
                ->editColumn('purchased_at', fn (Order $order) => $order->purchased_at->format('d M Y H:i'))
                ->addColumn('action', fn (Order $order) => '<a href="' . route('orders.show', $order) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-eye"></i></a>')
                ->filterColumn('customer', fn ($query, $keyword) => $query->whereHas('customer', fn ($c) => $c->where('email', 'like', "%{$keyword}%")))
                ->rawColumns(['reference', 'customer', 'amount_cents', 'status', 'action'])
                ->make(true);
        }

        return view('commerce.orders.index', [
            'statuses' => Order::STATUSES,
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'items.product', 'items.bundle', 'discount', 'webhookEvents']);
        $communications = CustomerCommunication::query()
            ->where('related_type', $order->getMorphClass())
            ->where('related_id', $order->id)
            ->latest()
            ->get();

        return view('commerce.orders.show', [
            'order' => $order,
            'communications' => $communications,
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'bundles' => Bundle::orderBy('name')->get(['id', 'name']),
        ]);
    }

    #[PermissionAttr(description: 'Export orders as CSV')]
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['customer:id,name,email', 'items:id,order_id,name'])->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Purchased at', 'Customer email', 'Customer name', 'Product', 'Status', 'Currency', 'Amount', 'Refunded', 'Gumroad fee', 'Net', 'Discount code', 'Gumroad sale ID', 'Test', 'Verification', 'Country', 'Referrer']);

            $query->chunk(500, function ($orders) use ($out) {
                /** @var Order $order */
                foreach ($orders as $order) {
                    fputcsv($out, array_map([$this, 'csvSafe'], [
                        $order->reference,
                        $order->purchased_at->toDateTimeString(),
                        $order->customer->email,
                        $order->customer->name,
                        $order->product_name,
                        $order->status,
                        $order->currency,
                        number_format($order->amount_cents / 100, 2, '.', ''),
                        number_format($order->refunded_amount_cents / 100, 2, '.', ''),
                        number_format($order->gumroad_fee_cents / 100, 2, '.', ''),
                        number_format($order->netCents() / 100, 2, '.', ''),
                        $order->discount_code,
                        $order->gumroad_sale_id,
                        $order->is_test ? 'yes' : 'no',
                        $order->verification,
                        $order->ip_country,
                        $order->referrer,
                    ]));
                }
            });

            fclose($out);
        }, 'vita-origin-orders-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    #[PermissionAttr(description: 'Resend the purchase confirmation email')]
    public function resendConfirmation(Order $order, CustomerMailer $mailer): RedirectResponse
    {
        if (! $order->grantsAccess()) {
            flash()->error('Confirmations can only be sent for orders that grant access.');

            return back();
        }

        $order->forceFill(['confirmation_sent_at' => now()])->save();
        $mailer->sendPurchaseConfirmation($order);
        flash()->success('Purchase confirmation queued.');

        return back();
    }

    #[PermissionAttr(description: 'Revoke or restore download access for an order')]
    public function toggleAccess(Order $order): RedirectResponse
    {
        $order->forceFill(['access_revoked_at' => $order->access_revoked_at ? null : now()])->save();

        flash()->success($order->access_revoked_at ? 'Download access revoked for this order.' : 'Download access restored.');

        return back();
    }

    #[PermissionAttr(description: 'Link an unmapped order item to a product or bundle')]
    public function linkItem(OrderItemLinkRequest $request, Order $order, OrderItem $item): RedirectResponse
    {
        abort_unless($item->order_id === $order->id, 404);

        [$type, $id] = explode(':', $request->input('target'));
        $target = $type === 'product' ? Product::findOrFail($id) : Bundle::findOrFail($id);

        DB::transaction(function () use ($order, $item, $type, $target) {
            $item->update([
                'product_id' => $type === 'product' ? $target->id : null,
                'bundle_id' => $type === 'bundle' ? $target->id : null,
            ]);

            $order->update(['needs_attention' => $order->items()->whereNull('product_id')->whereNull('bundle_id')->exists()]);
        });

        flash()->success("Item linked to {$target->name}. The customer can now access it in their library.");

        return back();
    }

    private function filtered(Request $request): Builder
    {
        return Order::query()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->product, fn ($q, $product) => $q->whereHas('items', fn ($i) => $i->where('product_id', $product)))
            ->when($request->from, fn ($q, $from) => $q->whereDate('purchased_at', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('purchased_at', '<=', $to))
            ->when($request->test === 'only', fn ($q) => $q->where('is_test', true))
            ->when($request->test !== 'only' && $request->test !== 'include', fn ($q) => $q->where('is_test', false))
            ->when($request->attention, fn ($q) => $q->where('needs_attention', true));
    }

    /**
     * Prevent spreadsheet formula injection in exported values.
     */
    private function csvSafe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
