<?php

namespace App\Http\Controllers\Commerce;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GumroadMappingRequest;
use App\Models\Bundle;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\WebhookEvent;
use App\Services\Gumroad\GumroadApiException;
use App\Services\Gumroad\GumroadClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class GumroadController extends Controller
{
    #[PermissionAttr(description: 'View Gumroad configuration and product mapping')]
    public function index(GumroadClient $client)
    {
        $gumroadProducts = [];
        $apiError = null;

        if ($client->isConfigured()) {
            try {
                $gumroadProducts = Cache::remember('gumroad:products', now()->addMinutes(10), fn () => collect($client->listProducts())
                    ->map(fn ($p) => ['id' => $p['id'] ?? null, 'name' => $p['name'] ?? '', 'url' => $p['short_url'] ?? ($p['url'] ?? null), 'published' => (bool) ($p['published'] ?? false)])
                    ->filter(fn ($p) => $p['id'])
                    ->values()
                    ->all());
            } catch (GumroadApiException $e) {
                $apiError = $e->getMessage();
            }
        }

        $token = config('services.gumroad.webhook_token');

        return view('commerce.gumroad.index', [
            'webhookUrl' => $token ? route('webhooks.gumroad', ['token' => $token]) : null,
            'config' => [
                'access_token' => $client->isConfigured(),
                'webhook_token' => filled($token),
                'signing_secret' => filled(config('services.gumroad.signing_secret')),
                'seller_id' => config('services.gumroad.seller_id'),
            ],
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'status', 'gumroad_product_id', 'gumroad_url']),
            'bundles' => Bundle::query()->orderBy('name')->get(['id', 'name', 'status', 'gumroad_product_id', 'gumroad_url']),
            'gumroadProducts' => $gumroadProducts,
            'apiError' => $apiError,
            'unmappedOrders' => Order::where('needs_attention', true)->count(),
            'recentEvents' => WebhookEvent::latest()->limit(5)->get(),
        ]);
    }

    #[PermissionAttr(description: 'Update Gumroad product mapping')]
    public function updateMapping(GumroadMappingRequest $request): RedirectResponse
    {
        $linked = DB::transaction(function () use ($request) {
            foreach (['products' => Product::class, 'bundles' => Bundle::class] as $key => $model) {
                foreach ($request->input($key, []) as $id => $mapping) {
                    $record = $model::find($id);
                    if (! $record) {
                        continue;
                    }

                    $record->update([
                        'gumroad_product_id' => trim((string) ($mapping['gumroad_product_id'] ?? '')) ?: null,
                        'gumroad_url' => trim((string) ($mapping['gumroad_url'] ?? '')) ?: null,
                    ]);
                }
            }

            return $this->linkUnmappedOrderItems();
        });

        flash()->success('Mapping saved.' . ($linked ? " {$linked} previously unmapped order item(s) were linked." : ''));

        return redirect()->route('gumroad.index');
    }

    #[PermissionAttr(description: 'Test the Gumroad API connection')]
    public function test(GumroadClient $client): RedirectResponse
    {
        try {
            $user = $client->getUser();
            Cache::forget('gumroad:products');
            flash()->success('Connected to Gumroad as ' . ($user['name'] ?? $user['email'] ?? 'your account') . (isset($user['user_id']) ? " (seller ID {$user['user_id']})" : '') . '.');
        } catch (GumroadApiException $e) {
            flash()->error($e->getMessage());
        }

        return redirect()->route('gumroad.index');
    }

    private function linkUnmappedOrderItems(): int
    {
        $linked = 0;

        OrderItem::query()->whereNull('product_id')->whereNull('bundle_id')->whereNotNull('gumroad_product_id')
            ->each(function (OrderItem $item) use (&$linked) {
                $product = Product::where('gumroad_product_id', $item->gumroad_product_id)->first();
                $bundle = $product ? null : Bundle::where('gumroad_product_id', $item->gumroad_product_id)->first();

                if ($product || $bundle) {
                    $item->update(['product_id' => $product?->id, 'bundle_id' => $bundle?->id]);
                    $linked++;

                    Order::whereKey($item->order_id)
                        ->whereDoesntHave('items', fn ($q) => $q->whereNull('product_id')->whereNull('bundle_id'))
                        ->update(['needs_attention' => false]);
                }
            });

        return $linked;
    }
}
