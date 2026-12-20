<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BundleRequest;
use App\Models\Bundle;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BundleController extends Controller
{
    public function index()
    {
        $bundles = Bundle::query()->with(['products:id,name,price_cents,sale_price_cents,sale_starts_at,sale_ends_at', 'media'])->orderBy('sort_order')->orderBy('name')->get();

        return view('commerce.bundles.index', compact('bundles'));
    }

    public function create()
    {
        return view('commerce.bundles.form', $this->formData(new Bundle(['status' => Bundle::STATUS_DRAFT])));
    }

    public function store(BundleRequest $request): RedirectResponse
    {
        $bundle = DB::transaction(function () use ($request) {
            $bundle = Bundle::create($request->bundleAttributes());
            $this->syncProducts($bundle, $request);

            return $bundle;
        });
        $this->saveImage($bundle, $request);

        flash()->success('Bundle created.');

        return redirect()->route('bundles.index');
    }

    public function edit(Bundle $bundle)
    {
        $bundle->load('products:id');

        return view('commerce.bundles.form', $this->formData($bundle));
    }

    public function update(BundleRequest $request, Bundle $bundle): RedirectResponse
    {
        DB::transaction(function () use ($request, $bundle) {
            $bundle->update($request->bundleAttributes($bundle));
            $this->syncProducts($bundle, $request);
        });
        $this->saveImage($bundle, $request);

        flash()->success('Bundle updated.');

        return redirect()->route('bundles.index');
    }

    public function destroy(Bundle $bundle): RedirectResponse
    {
        if ($bundle->orderItems()->exists()) {
            $bundle->update(['status' => Bundle::STATUS_ARCHIVED, 'is_featured' => false]);
            flash()->warning('This bundle has orders, so it was archived instead of deleted.');

            return redirect()->route('bundles.index');
        }

        $bundle->delete();
        flash()->success('Bundle deleted.');

        return redirect()->route('bundles.index');
    }

    private function formData(Bundle $bundle): array
    {
        return [
            'bundle' => $bundle,
            'products' => Product::query()->whereNot('status', Product::STATUS_ARCHIVED)->orderBy('name')->get(['id', 'name', 'price_cents', 'sale_price_cents', 'sale_starts_at', 'sale_ends_at']),
            'statuses' => Bundle::statuses(),
        ];
    }

    private function syncProducts(Bundle $bundle, BundleRequest $request): void
    {
        $bundle->products()->sync(
            collect($request->input('products', []))->values()->mapWithKeys(fn ($id, $index) => [(int) $id => ['sort_order' => $index]])
        );
    }

    private function saveImage(Bundle $bundle, BundleRequest $request): void
    {
        if ($request->hasFile('image')) {
            $bundle->addMediaFromRequest('image')
                ->usingFileName(Str::random(24) . '.' . strtolower($request->file('image')->getClientOriginalExtension()))
                ->toMediaCollection('image');
        }
    }
}
