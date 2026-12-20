<?php

namespace App\Http\Controllers\Commerce;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductVersionRequest;
use App\Jobs\SendProductUpdateNotifications;
use App\Models\Product;
use App\Models\ProductVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ProductVersionController extends Controller
{
    public function store(ProductVersionRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $product->versions()->create([
                'version' => $request->input('version'),
                'release_notes' => $request->input('release_notes'),
                'released_at' => $request->input('released_at') ?: now(),
            ]);

            if ($request->boolean('make_current')) {
                $product->update(['current_version' => $request->input('version')]);
            }
        });

        flash()->success('Version added.');

        return redirect()->to(route('products.show', $product) . '#versions');
    }

    public function update(ProductVersionRequest $request, Product $product, ProductVersion $version): RedirectResponse
    {
        abort_unless($version->product_id === $product->id, 404);

        DB::transaction(function () use ($request, $product, $version) {
            $previous = $version->version;
            $version->update($request->only(['version', 'release_notes', 'released_at']));

            if ($request->boolean('make_current') || $product->current_version === $previous) {
                $product->update(['current_version' => $version->version]);
            }
        });

        flash()->success('Version updated.');

        return redirect()->to(route('products.show', $product) . '#versions');
    }

    public function destroy(Product $product, ProductVersion $version): RedirectResponse
    {
        abort_unless($version->product_id === $product->id, 404);

        $version->delete();
        flash()->success('Version deleted. Files attached to it were kept.');

        return redirect()->to(route('products.show', $product) . '#versions');
    }

    #[PermissionAttr(description: 'Email product update announcements to customers')]
    public function notify(Product $product, ProductVersion $version): RedirectResponse
    {
        abort_unless($version->product_id === $product->id, 404);

        if ($version->notified_at !== null) {
            flash()->warning('Customers were already notified about this version on ' . $version->notified_at->format('d M Y H:i') . '.');

            return redirect()->to(route('products.show', $product) . '#versions');
        }

        SendProductUpdateNotifications::dispatch($version->id);
        flash()->success('Update notifications are being sent to every customer who owns this product.');

        return redirect()->to(route('products.show', $product) . '#versions');
    }
}
