<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductAssetRequest;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Services\Commerce\ProductAssetService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class ProductAssetController extends Controller
{
    public function __construct(private readonly ProductAssetService $assets) {}

    public function store(ProductAssetRequest $request, Product $product): RedirectResponse
    {
        $this->assets->store($product, $request->file('file'), [
            'type' => $request->input('type'),
            'title' => $request->input('title'),
            'product_version_id' => $request->input('product_version_id'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) $request->input('sort_order', 0),
        ], auth()->id());

        flash()->success('File uploaded securely.');

        return redirect()->to(route('products.show', $product) . '#files');
    }

    public function update(ProductAssetRequest $request, Product $product, ProductAsset $asset): RedirectResponse
    {
        $this->ensureBelongs($product, $asset);

        $asset->update([
            'type' => $request->input('type'),
            'title' => $request->input('title'),
            'product_version_id' => $request->input('product_version_id'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) $request->input('sort_order', $asset->sort_order),
        ]);

        if ($request->hasFile('file')) {
            $this->assets->replace($asset, $request->file('file'));
        }

        flash()->success('File updated.');

        return redirect()->to(route('products.show', $product) . '#files');
    }

    public function destroy(Product $product, ProductAsset $asset): RedirectResponse
    {
        $this->ensureBelongs($product, $asset);
        $asset->delete();

        flash()->success('File deleted.');

        return redirect()->to(route('products.show', $product) . '#files');
    }

    public function download(Product $product, ProductAsset $asset): Response
    {
        $this->ensureBelongs($product, $asset);

        return $this->assets->downloadResponse($asset);
    }

    private function ensureBelongs(Product $product, ProductAsset $asset): void
    {
        abort_unless($asset->product_id === $product->id, 404);
    }
}
