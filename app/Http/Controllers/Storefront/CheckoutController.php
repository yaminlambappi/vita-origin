<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\DailyStat;
use App\Models\Product;
use App\Services\Commerce\CheckoutUrl;
use App\Services\Commerce\DiscountService;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Sends buyers to Gumroad checkout. Nothing here creates or confirms an order:
 * orders are recorded only from verified Gumroad notifications.
 */
class CheckoutController extends Controller
{
    public function product(Request $request, string $slug, DiscountService $discounts): RedirectResponse
    {
        return $this->redirectToGumroad($request, Product::where('slug', $slug)->firstOrFail(), $discounts);
    }

    public function bundle(Request $request, string $slug, DiscountService $discounts): RedirectResponse
    {
        return $this->redirectToGumroad($request, Bundle::where('slug', $slug)->firstOrFail(), $discounts);
    }

    public function thankYou()
    {
        $seo = Seo::make('Thank you')->noindex();

        return view('storefront.thank-you', compact('seo'));
    }

    private function redirectToGumroad(Request $request, Product|Bundle $item, DiscountService $discounts): RedirectResponse
    {
        abort_unless($item->isPublished(), 404);

        if (! $item->isPurchasable()) {
            return redirect($item->url())->with('error', 'This product is not available for purchase right now.');
        }

        $pricing = $discounts->evaluate($request->string('code')->limit(50)->toString(), $item);
        $url = CheckoutUrl::for($item, $pricing['discount']);

        if (! $url) {
            return redirect($item->url())->with('error', 'This product is not available for purchase right now.');
        }

        DailyStat::record($item, 'checkout_clicks');

        return redirect()->away($url);
    }
}
