<?php

namespace App\Http\Controllers\Storefront;

use App\Domain\Sales\PricingResolutionService;
use App\Domain\Sales\SalesOrderService;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\BusinessConfiguration;
use App\Models\Partner;
use App\Models\Role;
use App\Models\SalesOrder;
use App\Models\User;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class CustomerAccountController extends Controller
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly SalesOrderService $salesOrders,
        private readonly PricingResolutionService $pricing,
    ) {}

    public function showRegister()
    {
        $seo = Seo::make('Create Customer Account | Vita-Origin', 'Register a customer account for fast beverage ordering and order tracking.')->noindex(true);

        return view('storefront.account.register', compact('seo'));
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $guestCart = session('vita_cart', []);

        $user = DB::transaction(function () use ($data) {
            $customerRole = Role::query()->firstOrCreate(
                ['slug' => 'customer'],
                ['title' => 'Customer', 'is_active' => 1]
            );

            $user = User::query()->create([
                'userid' => 'cus_' . Str::lower(Str::random(8)),
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
                'password' => Hash::make($data['password']),
                'is_active' => true,
                'is_superuser' => false,
                'can_access_admin_panel' => false,
                'primary_role_id' => $customerRole->id,
            ]);
            $user->roles()->syncWithoutDetaching([$customerRole->id => ['is_primary' => true]]);

            Partner::query()->updateOrCreate(
                ['email' => $data['email'], 'partner_type' => 'customer'],
                [
                    'code' => $this->numbers->next('customer_partner', 'CUS'),
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'address' => $data['address'] ?? null,
                    'city' => $data['city'] ?? 'Dhaka',
                    'price_tier' => 'retail',
                    'currency_code' => 'BDT',
                    'is_approved' => true,
                    'is_active' => true,
                    'status' => 'active',
                ]
            );

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if (! empty($guestCart)) {
            session(['vita_cart' => $guestCart]);
            BusinessConfiguration::setValue('user_carts', 'cart_user_' . $user->id, $guestCart, $user->id);
        }

        return redirect()->route('storefront.account.index')
            ->with('status', 'Welcome to Vita-Origin! Your customer account is ready.');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $partner = $this->resolveCustomerPartner($user);

        $orders = SalesOrder::query()
            ->with(['lines.item', 'shipments', 'invoices', 'returns'])
            ->where(function ($q) use ($user, $partner) {
                $q->where('created_by', $user->id);
                if ($partner) {
                    $q->orWhere('customer_id', $partner->id);
                }
            })
            ->latest('order_date')
            ->latest('id')
            ->paginate(15);

        $seo = Seo::make('My Account | Vita-Origin', 'Manage your profile, delivery address, and beverage orders.')->noindex(true);

        return view('storefront.account.index', compact('user', 'partner', 'orders', 'seo'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        $user->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
        ]);

        $partner = $this->resolveCustomerPartner($user);
        $partner?->update([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'city' => $data['city'] ?? $partner->city,
        ]);

        return back()->with('status', 'Profile and saved delivery address updated.');
    }

    public function reorder(Request $request, SalesOrder $order): RedirectResponse
    {
        $this->authorizeCustomerOrder($request->user(), $order);

        $rawCart = session('vita_cart', []);
        foreach ($order->lines as $line) {
            $item = $line->item;
            if (! $item || ! $item->is_active || ! $item->is_sellable) {
                continue;
            }
            $stock = $this->pricing->availableStockForItem($item);
            if (! $stock['is_purchasable']) {
                continue;
            }
            $key = $item->id . ':bottle';
            $qty = max(1, (int) round((float) $line->qty_ordered));
            $rawCart[$key] = [
                'item_id' => $item->id,
                'item_name' => $item->name,
                'pack_unit' => 'bottle',
                'variant_code' => null,
                'pack_qty' => ($rawCart[$key]['pack_qty'] ?? 0) + $qty,
                'base_qty' => ($rawCart[$key]['base_qty'] ?? 0) + $qty,
            ];
        }

        session(['vita_cart' => $rawCart]);
        BusinessConfiguration::setValue('user_carts', 'cart_user_' . $request->user()->id, $rawCart, $request->user()->id);

        return redirect()->route('storefront.cart')
            ->with('status', "Items from order {$order->number} have been added to your cart.");
    }

    public function cancelOrder(Request $request, SalesOrder $order): RedirectResponse
    {
        $this->authorizeCustomerOrder($request->user(), $order);
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $this->salesOrders->cancel($order, $request->user()->id, $data['reason'] ?? 'Cancelled by customer');

        return back()->with('status', "Order {$order->number} has been cancelled and any reserved stock released.");
    }

    public function requestReturn(Request $request, SalesOrder $order): RedirectResponse
    {
        $this->authorizeCustomerOrder($request->user(), $order);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'condition' => ['required', 'in:good,damaged,expired'],
        ]);

        $order->load('lines');
        $linesPayload = [];
        foreach ($order->lines as $line) {
            $qty = (float) ($line->qty_dispatched > 0 ? $line->qty_dispatched : $line->qty_ordered);
            if ($qty > 0) {
                $linesPayload[] = [
                    'sales_order_line_id' => $line->id,
                    'item_id' => $line->item_id,
                    'qty_returned' => $qty,
                    'condition' => $data['condition'],
                ];
            }
        }

        if (! empty($linesPayload)) {
            $this->salesOrders->processReturn($order, [
                'warehouse_id' => $order->warehouse_id,
                'reason' => $data['reason'],
                'resolution_type' => 'credit_note',
                'user_id' => $request->user()->id,
                'lines' => $linesPayload,
            ]);
        }

        return back()->with('status', "Return request recorded for order {$order->number}.");
    }

    private function resolveCustomerPartner(User $user): ?Partner
    {
        return Partner::query()->where('user_id', $user->id)->first()
            ?? Partner::query()->where('email', strtolower($user->email))->where('partner_type', 'customer')->first();
    }

    private function authorizeCustomerOrder(User $user, SalesOrder $order): void
    {
        if ($user->is_superuser) {
            return;
        }
        $partner = $this->resolveCustomerPartner($user);
        $ownsByUser = $order->created_by && (int) $order->created_by === (int) $user->id;
        $ownsByPartner = $partner && $order->customer_id && (int) $order->customer_id === (int) $partner->id;

        if (! $ownsByUser && ! $ownsByPartner) {
            abort(403, 'You may only access and manage your own customer orders.');
        }
    }
}
