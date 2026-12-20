<?php

namespace App\Http\Controllers\Commerce;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\DailyStat;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductAsset;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    #[PermissionAttr(description: 'View the product list')]
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $products = Product::query()
                ->with(['categories:id,name', 'media'])
                ->when($request->status, fn ($q, $status) => $q->where('status', $status))
                ->when($request->category, fn ($q, $category) => $q->whereHas('categories', fn ($c) => $c->whereKey($category)));

            return DataTables::eloquent($products)
                ->addColumn('product', function (Product $product) {
                    $thumb = $product->coverUrl('thumb');
                    $image = $thumb
                        ? '<img src="' . e($thumb) . '" alt="" class="rounded me-3" style="width:56px;height:42px;object-fit:cover">'
                        : '<span class="symbol symbol-45px me-3"><span class="symbol-label bg-light-primary text-primary fw-bold">' . e(Str::upper(Str::substr($product->name, 0, 1))) . '</span></span>';

                    return '<div class="d-flex align-items-center">' . $image . '<div><a href="' . route('products.show', $product) . '" class="text-gray-900 fw-bold text-hover-primary">' . e($product->name) . '</a>'
                        . '<div class="text-muted fs-7">' . e($product->categories->pluck('name')->implode(', ') ?: 'Uncategorised') . '</div></div></div>';
                })
                ->editColumn('status', fn (Product $product) => $product->statusBadge() . ($product->is_featured ? ' <span class="badge badge-light-primary">Featured</span>' : ''))
                ->addColumn('price', fn (Product $product) => e($product->formattedPrice()) . ($product->isOnSale() ? ' <span class="text-muted text-decoration-line-through fs-7">' . e($product->formattedRegularPrice()) . '</span>' : ''))
                ->addColumn('gumroad', fn (Product $product) => $product->gumroad_url
                    ? '<span class="badge badge-light-success">Mapped</span>'
                    : '<span class="badge badge-light-warning">Not mapped</span>')
                ->editColumn('updated_at', fn (Product $product) => $product->updated_at?->format('d M Y'))
                ->addColumn('action', fn (Product $product) => '<a href="' . route('products.show', $product) . '" class="btn btn-light-info btn-icon btn-sm me-2" title="Manage"><i class="fa-solid fa-folder-open"></i></a>'
                    . '<a href="' . route('products.edit', $product) . '" class="btn btn-light-primary btn-icon btn-sm" title="Edit"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('product', fn ($query, $keyword) => $query->where('name', 'like', "%{$keyword}%"))
                ->orderColumn('product', 'name $1')
                ->rawColumns(['product', 'status', 'price', 'gumroad', 'action'])
                ->make(true);
        }

        $categories = Category::ordered()->get(['id', 'name']);

        return view('commerce.products.index', compact('categories'));
    }

    public function create()
    {
        return view('commerce.products.form', $this->formData(new Product(['status' => Product::STATUS_DRAFT])));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create($request->productAttributes() + ['created_by' => auth()->id(), 'updated_by' => auth()->id()]);
            $this->syncRelations($product, $request);

            return $product;
        });

        $this->storeImages($product, $request);

        flash()->success('Product created.');

        return redirect()->route('products.show', $product);
    }

    #[PermissionAttr(description: 'View product details, files, versions and sales')]
    public function show(Product $product)
    {
        $product->load(['categories', 'tags', 'versions', 'assets.version', 'media']);

        $sales = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)
            ->where('orders.is_test', false)
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(orders.amount_cents), 0) as gross, COALESCE(SUM(orders.refunded_amount_cents), 0) as refunds')
            ->first();

        $traffic = DailyStat::query()
            ->where('trackable_type', $product->getMorphClass())
            ->where('trackable_id', $product->id)
            ->where('date', '>=', now()->subDays(29)->toDateString())
            ->selectRaw('COALESCE(SUM(views), 0) as views, COALESCE(SUM(checkout_clicks), 0) as clicks')
            ->first();

        $recentOrders = $product->orderItems()->with('order.customer')->latest()->limit(10)->get();
        $assetTypes = ProductAsset::TYPES;

        return view('commerce.products.show', compact('product', 'sales', 'traffic', 'recentOrders', 'assetTypes'));
    }

    public function edit(Product $product)
    {
        $product->load(['categories:id', 'tags:id,name', 'related:id']);

        return view('commerce.products.form', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $product->update($request->productAttributes($product) + ['updated_by' => auth()->id()]);
            $this->syncRelations($product, $request);
        });

        $this->storeImages($product, $request);

        flash()->success('Product updated.');

        return redirect()->route('products.show', $product);
    }

    #[PermissionAttr(description: 'Duplicate a product as a new draft')]
    public function duplicate(Product $product): RedirectResponse
    {
        $copy = DB::transaction(function () use ($product) {
            $copy = $product->replicate(['gumroad_product_id', 'gumroad_url', 'published_at']);
            $copy->name = Str::limit($product->name . ' (copy)', 160, '');
            $copy->slug = Product::uniqueSlug($copy->name);
            $copy->status = Product::STATUS_DRAFT;
            $copy->is_featured = false;
            $copy->created_by = auth()->id();
            $copy->updated_by = auth()->id();
            $copy->save();

            $copy->categories()->sync($product->categories()->pluck('categories.id'));
            $copy->tags()->sync($product->tags()->pluck('tags.id'));

            return $copy;
        });

        if ($cover = $product->getFirstMedia('cover')) {
            $cover->copy($copy, 'cover');
        }

        flash()->success('Product duplicated as a draft. Map it to its own Gumroad product before publishing.');

        return redirect()->route('products.edit', $copy);
    }

    #[PermissionAttr(description: 'Archive a product (hide it from the storefront)')]
    public function archive(Product $product): RedirectResponse
    {
        $product->update(['status' => Product::STATUS_ARCHIVED, 'is_featured' => false, 'updated_by' => auth()->id()]);

        flash()->success('Product archived. Existing customers keep access to their purchases.');

        return redirect()->route('products.show', $product);
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            flash()->error('This product has orders, so it cannot be deleted. Archive it instead.');

            return back();
        }

        $product->delete();
        flash()->success('Product deleted.');

        return redirect()->route('products.index');
    }

    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'categories' => Category::ordered()->get(['id', 'name', 'parent_id']),
            'otherProducts' => Product::query()->whereKeyNot($product->id ?? 0)->orderBy('name')->get(['id', 'name']),
            'statuses' => Product::statuses(),
        ];
    }

    private function syncRelations(Product $product, ProductRequest $request): void
    {
        $product->categories()->sync($request->input('categories', []));

        $tagIds = collect(explode(',', (string) $request->input('tags')))
            ->map(fn ($name) => trim($name))
            ->filter()
            ->unique(fn ($name) => Str::lower($name))
            ->take(20)
            ->map(fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name) ?: Str::lower(Str::random(6))], ['name' => Str::limit($name, 80, '')])->id);
        $product->tags()->sync($tagIds);

        $related = collect($request->input('related', []))->values()->mapWithKeys(fn ($id, $index) => [$id => ['sort_order' => $index]]);
        $product->related()->sync($related);
    }

    private function storeImages(Product $product, ProductRequest $request): void
    {
        if ($request->hasFile('cover')) {
            $product->addMediaFromRequest('cover')->usingFileName($this->safeName($request->file('cover')))->toMediaCollection('cover');
        }

        if ($request->hasFile('og_image')) {
            $product->addMediaFromRequest('og_image')->usingFileName($this->safeName($request->file('og_image')))->toMediaCollection('og');
        }
    }

    private function safeName($file): string
    {
        return Str::random(24) . '.' . strtolower($file->getClientOriginalExtension());
    }
}
