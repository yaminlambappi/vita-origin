<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CollectionRequest;
use App\Models\Product;
use App\Models\ProductCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class CollectionController extends Controller
{
    public function index()
    {
        $collections = ProductCollection::query()->withCount('products')->orderBy('sort_order')->orderBy('name')->get();

        return view('commerce.collections.index', compact('collections'));
    }

    public function create()
    {
        return view('commerce.collections.form', $this->formData(new ProductCollection));
    }

    public function store(CollectionRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $collection = ProductCollection::create($this->attributes($request));
            $this->syncProducts($collection, $request);
        });

        flash()->success('Collection created.');

        return redirect()->route('collections.index');
    }

    public function edit(ProductCollection $collection)
    {
        $collection->load('products:id');

        return view('commerce.collections.form', $this->formData($collection));
    }

    public function update(CollectionRequest $request, ProductCollection $collection): RedirectResponse
    {
        DB::transaction(function () use ($request, $collection) {
            $collection->update($this->attributes($request, $collection));
            $this->syncProducts($collection, $request);
        });

        flash()->success('Collection updated.');

        return redirect()->route('collections.index');
    }

    public function destroy(ProductCollection $collection): RedirectResponse
    {
        $collection->delete();
        flash()->success('Collection deleted.');

        return redirect()->route('collections.index');
    }

    private function formData(ProductCollection $collection): array
    {
        return [
            'collection' => $collection,
            'products' => Product::query()->whereNot('status', Product::STATUS_ARCHIVED)->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function attributes(CollectionRequest $request, ?ProductCollection $collection = null): array
    {
        $data = $request->safe()->except('products');
        $data['slug'] = $data['slug'] ?: ProductCollection::uniqueSlug($data['name'], $collection?->id);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    private function syncProducts(ProductCollection $collection, CollectionRequest $request): void
    {
        $collection->products()->sync(
            collect($request->input('products', []))->values()->mapWithKeys(fn ($id, $index) => [(int) $id => ['sort_order' => $index]])
        );
    }
}
