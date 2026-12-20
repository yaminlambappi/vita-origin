<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductImageController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'max:20'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=6000,max_height=6000'],
            'alt' => ['nullable', 'string', 'max:150'],
        ]);

        foreach ($request->file('images') as $image) {
            $product->addMedia($image)
                ->usingName($request->input('alt') ?: $product->name)
                ->usingFileName(Str::random(24) . '.' . strtolower($image->getClientOriginalExtension()))
                ->toMediaCollection('gallery');
        }

        flash()->success('Gallery updated.');

        return redirect()->to(route('products.show', $product) . '#gallery');
    }

    public function destroy(Product $product, Media $media): RedirectResponse
    {
        abort_unless($media->model_type === $product->getMorphClass() && (int) $media->model_id === $product->id, 404);

        $media->delete();
        flash()->success('Image removed.');

        return redirect()->to(route('products.show', $product) . '#gallery');
    }

    public function reorder(Request $request, Product $product): RedirectResponse
    {
        $request->validate(['positions' => ['required', 'array'], 'positions.*' => ['integer', 'min:0', 'max:1000']]);

        $ids = $product->getMedia('gallery')->pluck('id');
        $order = collect($request->input('positions'))
            ->filter(fn ($position, $id) => $ids->contains((int) $id))
            ->sort()
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->values();

        if ($order->isNotEmpty()) {
            Media::setNewOrder($order->all());
        }

        flash()->success('Gallery order saved.');

        return redirect()->to(route('products.show', $product) . '#gallery');
    }
}
