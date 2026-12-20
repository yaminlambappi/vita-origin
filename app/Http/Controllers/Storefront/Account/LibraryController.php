<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DownloadLog;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Services\Commerce\EntitlementService;
use App\Services\Commerce\ProductAssetService;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class LibraryController extends Controller
{
    public function __construct(private readonly EntitlementService $entitlements) {}

    public function index(Request $request)
    {
        $customer = $this->customer($request);
        $products = Product::query()
            ->whereIn('id', $this->entitlements->productIdsFor($customer))
            ->with(['media', 'assets' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $orders = $customer->orders()->with('items')->get();

        return view('storefront.account.library', [
            'customer' => $customer,
            'products' => $products,
            'orders' => $orders,
            'seo' => Seo::make('Your library')->noindex(),
        ]);
    }

    public function show(Request $request, string $slug)
    {
        $customer = $this->customer($request);
        $product = Product::where('slug', $slug)->firstOrFail();

        abort_unless($this->entitlements->canAccess($customer, $product), 404);

        $product->load(['media', 'versions', 'assets' => fn ($q) => $q->where('is_active', true)->with('version')]);

        $licenseKeys = $customer->orders()->grantingAccess()
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->get()
            ->pluck('license_key')
            ->filter()
            ->values();

        return view('storefront.account.product', [
            'customer' => $customer,
            'product' => $product,
            'licenseKeys' => $licenseKeys,
            'seo' => Seo::make($product->name . ' — your library')->noindex(),
        ]);
    }

    public function download(Request $request, ProductAsset $asset, ProductAssetService $assets): Response
    {
        $customer = $this->customer($request);

        // Same response for "doesn't exist" and "not yours", so asset IDs can't be probed.
        abort_unless($asset->is_active && $this->entitlements->canAccess($customer, $asset->product_id), 404);

        DownloadLog::create([
            'customer_id' => $customer->id,
            'product_asset_id' => $asset->id,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
        ]);
        $asset->increment('download_count');

        return $assets->downloadResponse($asset);
    }

    private function customer(Request $request): Customer
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        if ($customer->isBlocked()) {
            auth('customer')->logout();
            abort(403, 'This account has been disabled. Please contact support.');
        }

        return $customer;
    }
}
