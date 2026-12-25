<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Sales\PricingResolutionService;
use App\Domain\Sales\SalesOrderService;
use App\Http\Controllers\Controller;
use App\Models\BusinessConfiguration;
use App\Models\DeliveryZone;
use App\Models\Item;
use App\Models\Partner;
use App\Models\PaymentTransaction;
use App\Models\Role;
use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Models\Service;
use App\Models\StudioSetting;
use App\Models\User;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class DealerPortalController extends Controller
{
    public function __construct(
        private readonly PricingResolutionService $pricing,
        private readonly SalesOrderService $salesOrders,
    ) {}

    public function dealershipLanding()
    {
        $studio = StudioSetting::publicSettings();
        $copy = StudioSetting::publicCopy();
        $services = Service::published()->orderBy('sort_order')->get();
        $seo = Seo::make('Become a Dealer or Distributor | Vita-Origin', 'Apply for authorized Vita-Origin beverage dealership or sign in to the wholesale dealer portal.');

        return view('storefront.dealer.landing', compact('studio', 'copy', 'services', 'seo'));
    }

    public function showActivation(string $token)
    {
        $payload = BusinessConfiguration::getValue('dealer_activation_' . $token);
        abort_if(! is_array($payload) || empty($payload['partner_id']), 404, 'Invalid or expired dealer activation link.');

        $partner = Partner::query()->findOrFail($payload['partner_id']);
        $seo = Seo::make('Activate Dealer Account | Vita-Origin', 'Set your password and activate your wholesale dealer account.')->noindex(true);

        return view('storefront.dealer.activate', compact('token', 'partner', 'payload', 'seo'));
    }

    public function activateAccount(Request $request, string $token): RedirectResponse
    {
        $payload = BusinessConfiguration::getValue('dealer_activation_' . $token);
        abort_if(! is_array($payload) || empty($payload['partner_id']), 404, 'Invalid or expired dealer activation link.');

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $partner = Partner::query()->findOrFail($payload['partner_id']);
        if (! $partner->is_approved || ! $partner->is_active || $partner->status !== 'active') {
            abort(403, 'This dealer account is not approved for activation.');
        }

        $user = DB::transaction(function () use ($partner, $data) {
            $roleSlug = $partner->partner_type === 'distributor' ? 'distributor' : 'dealer';
            $role = Role::query()->firstOrCreate(
                ['slug' => $roleSlug],
                ['title' => ucfirst($roleSlug), 'is_active' => 1]
            );

            $email = strtolower($partner->email ?: ($partner->code . '@dealer.vita-origin.local'));
            $user = User::query()->where('email', $email)->first();

            if (! $user) {
                $user = User::query()->create([
                    'userid' => strtolower($partner->code) . '_' . Str::lower(Str::random(4)),
                    'name' => $partner->contact_person ?: $partner->name,
                    'email' => $email,
                    'phone' => $partner->phone,
                    'address' => $partner->address,
                    'password' => Hash::make($data['password']),
                    'is_active' => true,
                    'is_superuser' => false,
                    'can_access_admin_panel' => false,
                    'primary_role_id' => $role->id,
                ]);
            } else {
                $user->update([
                    'password' => Hash::make($data['password']),
                    'is_active' => true,
                    'primary_role_id' => $role->id,
                ]);
            }

            $user->roles()->syncWithoutDetaching([$role->id => ['is_primary' => true]]);
            $partner->update(['user_id' => $user->id]);

            return $user;
        });

        BusinessConfiguration::query()->where('config_key', 'dealer_activation_' . $token)->delete();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('storefront.dealer.dashboard')
            ->with('status', "Dealer account {$partner->code} activated! Welcome to the Vita-Origin Wholesale Portal.");
    }

    public function dashboard(Request $request)
    {
        $partner = $this->requireAuthorizedDealer($request);

        $search = trim((string) $request->query('q', ''));
        $family = (string) $request->query('family', '');

        $productsQuery = Item::query()
            ->with(['baseUom', 'category'])
            ->where('item_type', 'finished')
            ->where('is_sellable', true)
            ->where('is_active', true);

        if ($family !== '') {
            $productsQuery->where('product_family', $family);
        }
        if ($search !== '') {
            $term = '%' . $search . '%';
            $productsQuery->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term));
        }

        $catalogItems = $productsQuery->orderBy('product_family')->orderBy('name')->get()->map(function (Item $item) use ($partner) {
            $stock = $this->pricing->availableStockForItem($item);
            $priceBottle = $this->pricing->resolveLinePrice($item, 'bottle', 1, $partner);
            $priceCarton = $this->pricing->resolveLinePrice($item, 'carton', 1, $partner);
            $priceCase = $this->pricing->resolveLinePrice($item, 'case', 1, $partner);

            $item->setAttribute('stock_info', $stock);
            $item->setAttribute('b2b_unit_price', $priceBottle['unit_price']);
            $item->setAttribute('b2b_carton_price', $priceCarton['pack_price']);
            $item->setAttribute('b2b_case_price', $priceCase['pack_price']);

            return $item;
        });

        $orders = SalesOrder::query()
            ->with(['lines.item', 'shipments', 'invoices'])
            ->where('customer_id', $partner->id)
            ->latest('order_date')
            ->latest('id')
            ->paginate(15);

        $invoices = SalesInvoice::query()
            ->where('customer_id', $partner->id)
            ->latest('invoice_date')
            ->limit(15)
            ->get();

        $payments = PaymentTransaction::query()
            ->where('partner_id', $partner->id)
            ->latest('payment_date')
            ->limit(15)
            ->get();

        $zones = DeliveryZone::query()->where('is_active', true)->orderBy('name')->get();
        $minOrderQty = $this->pricing->minimumOrderQtyForPartner($partner);
        $availableCredit = max(0.0, (float) $partner->credit_limit - (float) $partner->outstanding_balance);

        $metrics = [
            'total_purchases' => (float) SalesOrder::query()->where('customer_id', $partner->id)->whereNotIn('status', ['cancelled', 'draft'])->sum('grand_total'),
            'pending_orders' => SalesOrder::query()->where('customer_id', $partner->id)->whereIn('status', ['pending', 'confirmed', 'processing'])->count(),
            'active_deliveries' => SalesOrder::query()->where('customer_id', $partner->id)->whereIn('status', ['partially_dispatched', 'dispatched'])->count(),
            'outstanding_balance' => (float) $partner->outstanding_balance,
            'credit_limit' => (float) $partner->credit_limit,
            'available_credit' => $availableCredit,
            'min_order_qty' => $minOrderQty,
        ];

        $seo = Seo::make('Wholesale Dealer Portal | Vita-Origin', 'Manage wholesale beverage orders, credit terms, deliveries, and invoices.')->noindex(true);

        return view('storefront.dealer.dashboard', compact(
            'partner', 'catalogItems', 'orders', 'invoices', 'payments', 'zones', 'metrics', 'seo'
        ));
    }

    public function placeWholesaleOrder(Request $request, PublicOrderingController $ordering): RedirectResponse
    {
        $partner = $this->requireAuthorizedDealer($request);

        $rawLines = collect($request->input('lines', []))
            ->filter(fn ($l) => (float) ($l['quantity'] ?? 0) > 0)
            ->values()
            ->all();

        if (empty($rawLines)) {
            throw ValidationException::withMessages(['lines' => 'Select at least one beverage product and quantity for your wholesale order.']);
        }

        $request->merge([
            'partner_id' => $partner->id,
            'lines' => $rawLines,
        ]);

        return $ordering->placeB2bOrder($request);
    }

    public function reorder(Request $request, SalesOrder $order, PublicOrderingController $ordering): RedirectResponse
    {
        $partner = $this->requireAuthorizedDealer($request);
        if ((int) $order->customer_id !== (int) $partner->id) {
            abort(403, 'Account isolation policy: you may only reorder from your own wholesale order history.');
        }

        $order->load('lines');
        $lines = [];
        foreach ($order->lines as $line) {
            $lines[] = [
                'item_id' => $line->item_id,
                'quantity' => max(1, (int) round((float) $line->qty_ordered)),
                'pack_unit' => 'bottle',
            ];
        }

        $request->merge([
            'partner_id' => $partner->id,
            'payment_method' => $order->payment_method ?: 'bank_transfer',
            'delivery_address' => $order->delivery_address ?: $partner->address,
            'lines' => $lines,
        ]);

        return $ordering->placeB2bOrder($request);
    }

    public function cancelOrder(Request $request, SalesOrder $order): RedirectResponse
    {
        $partner = $this->requireAuthorizedDealer($request);
        if ((int) $order->customer_id !== (int) $partner->id) {
            abort(403, 'Account isolation policy: you may only cancel your own wholesale orders.');
        }

        $this->salesOrders->cancel($order, $request->user()->id, $request->input('reason', 'Cancelled by dealer'));

        return back()->with('status', "Wholesale order {$order->number} cancelled.");
    }

    private function requireAuthorizedDealer(Request $request): Partner
    {
        $user = $request->user();
        abort_if(! $user, 401);

        $partner = Partner::query()->where('user_id', $user->id)->first();
        if (! $partner && $user->is_superuser) {
            $partner = Partner::query()->whereIn('partner_type', ['dealer', 'distributor'])->where('is_approved', true)->where('is_active', true)->first();
        }

        if (! $partner || ! in_array($partner->partner_type, ['dealer', 'distributor'], true)) {
            abort(403, 'This portal is restricted to approved Vita-Origin dealer and distributor accounts.');
        }

        if (! $partner->is_approved || ! $partner->is_active || $partner->status !== 'active') {
            abort(403, 'Your dealer account is currently suspended or pending approval.');
        }

        return $partner;
    }
}
