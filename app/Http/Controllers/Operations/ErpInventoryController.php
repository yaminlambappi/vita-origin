<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Inventory\StockTransferService;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\ItemUomConversion;
use App\Models\Lot;
use App\Models\Service;
use App\Models\StockAdjustment;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ErpInventoryController extends Controller
{
    public function __construct(
        private readonly StockLedger $ledger,
        private readonly StockTransferService $transferService,
        private readonly DocumentNumberGenerator $numbers,
    ) {}

    public function overview()
    {
        $productsCount = Item::query()->where('item_type', 'finished')->where('is_active', true)->count();
        $balances = StockBalance::query()->with(['item', 'warehouse', 'lot'])->get();
        $releasedStock = $balances->where('stock_status', StockStatus::RELEASED)->sum(fn ($b) => (float) $b->on_hand);
        $reservedStock = $balances->sum(fn ($b) => (float) $b->reserved);
        $quarantineStock = $balances->where('stock_status', StockStatus::QUARANTINE)->sum(fn ($b) => (float) $b->on_hand);
        $damagedExpired = $balances->whereIn('stock_status', [StockStatus::DAMAGED, StockStatus::EXPIRED])->sum(fn ($b) => (float) $b->on_hand);
        $recentMovements = StockMovement::query()->with(['item', 'warehouse', 'lot'])->latest('occurred_at')->limit(12)->get();

        return view('operations.erp.inventory.overview', compact(
            'productsCount', 'releasedStock', 'reservedStock', 'quarantineStock', 'damagedExpired', 'balances', 'recentMovements'
        ));
    }

    public function products(Request $request)
    {
        $query = Item::query()->with(['baseUom', 'category', 'service', 'balances'])->whereIn('item_type', ['finished', 'wip']);
        if ($request->filled('product_family')) {
            $query->where('product_family', $request->string('product_family'));
        }
        if ($request->filled('q')) {
            $term = '%' . $request->string('q') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term));
        }
        $products = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('operations.erp.inventory.products', compact('products'));
    }

    public function createProduct()
    {
        return $this->productForm(new Item([
            'item_type' => 'finished',
            'product_family' => 'water',
            'units_per_carton' => 12,
            'units_per_case' => 24,
            'min_order_qty' => 1,
            'is_active' => true,
            'is_sellable' => true,
            'website_visible' => true,
            'track_lots' => true,
            'requires_inspection' => true,
        ]));
    }

    public function editProduct(Item $product)
    {
        return $this->productForm($product);
    }

    private function productForm(Item $product)
    {
        $categories = ItemCategory::query()->where('is_active', true)->orderBy('sort_order')->get();
        $uoms = UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get();
        $services = Service::query()->orderBy('name')->get();
        $parentItems = Item::query()->where('item_type', 'finished')->whereNull('parent_item_id')->orderBy('name')->get();

        return view('operations.erp.inventory.product-form', compact('product', 'categories', 'uoms', 'services', 'parentItems'));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        return $this->saveProduct($request, new Item);
    }

    public function updateProduct(Request $request, Item $product): RedirectResponse
    {
        return $this->saveProduct($request, $product);
    }

    private function saveProduct(Request $request, Item $product): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('items', 'sku')->ignore($product->id)],
            'barcode' => ['nullable', 'string', 'max:64', Rule::unique('items', 'barcode')->ignore($product->id)],
            'name' => ['required', 'string', 'max:255'],
            'variant_name' => ['nullable', 'string', 'max:120'],
            'category_id' => ['nullable', 'exists:item_categories,id'],
            'service_id' => ['nullable', 'exists:services,id'],
            'parent_item_id' => ['nullable', 'exists:items,id'],
            'product_family' => ['required', 'in:water,electrolyte,juice,other'],
            'base_uom_id' => ['required', 'exists:units_of_measure,id'],
            'volume_ml' => ['nullable', 'numeric', 'min:0'],
            'packaging_type' => ['nullable', 'string', 'max:64'],
            'units_per_carton' => ['required', 'integer', 'min:1'],
            'units_per_case' => ['required', 'integer', 'min:1'],
            'retail_price' => ['required', 'numeric', 'min:0'],
            'wholesale_price' => ['required', 'numeric', 'min:0'],
            'distributor_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0'],
            'min_order_qty' => ['nullable', 'numeric', 'min:1'],
            'reorder_point' => ['nullable', 'numeric', 'min:0'],
            'shelf_life_days' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }
        unset($data['image']);

        $data['item_type'] = 'finished';
        $data['is_sellable'] = true;
        $data['is_active'] = $request->boolean('is_active', true);
        $data['website_visible'] = $request->boolean('website_visible', true);
        $data['track_lots'] = $request->boolean('track_lots', true);
        $data['requires_inspection'] = $request->boolean('requires_inspection', true);

        $product->fill($data)->save();
        flash()->success("Product {$product->sku} saved.");

        return redirect()->route('erp.products.index');
    }

    public function categories()
    {
        $categories = ItemCategory::query()->where('category_type', 'finished_good')->withCount('items')->orderBy('sort_order')->get();

        return view('operations.erp.inventory.categories', compact('categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $path = $request->hasFile('image') ? $request->file('image')->store('categories', 'public') : null;
        ItemCategory::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'category_type' => 'finished_good',
            'description' => $data['description'] ?? null,
            'image_path' => $path,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        flash()->success('Product category created.');

        return back();
    }

    public function variants()
    {
        $products = Item::query()->where('item_type', 'finished')->with(['baseUom', 'conversions.fromUom', 'conversions.toUom'])->orderBy('name')->get();
        $uoms = UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get();

        return view('operations.erp.inventory.variants', compact('products', 'uoms'));
    }

    public function storeConversion(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'from_uom_id' => ['required', 'exists:units_of_measure,id'],
            'to_uom_id' => ['required', 'exists:units_of_measure,id', 'different:from_uom_id'],
            'factor' => ['required', 'numeric', 'gt:0'],
        ]);

        ItemUomConversion::query()->updateOrCreate(
            ['item_id' => $data['item_id'], 'from_uom_id' => $data['from_uom_id'], 'to_uom_id' => $data['to_uom_id']],
            ['factor' => $data['factor']]
        );
        flash()->success('Packaging & UOM conversion rule saved.');

        return back();
    }

    public function stockIn()
    {
        $items = Item::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $recentReceipts = StockMovement::query()->with(['item', 'warehouse', 'lot'])->where('quantity', '>', 0)->latest('occurred_at')->limit(15)->get();

        return view('operations.erp.inventory.stock-in', compact('items', 'warehouses', 'recentReceipts'));
    }

    public function storeStockIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'stock_status' => ['required', Rule::in([StockStatus::RELEASED, StockStatus::QUARANTINE])],
            'lot_number' => ['required', 'string', 'max:64'],
            'manufactured_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $item = Item::query()->findOrFail($data['item_id']);
        $lot = Lot::query()->firstOrCreate(
            ['item_id' => $item->id, 'lot_number' => $data['lot_number']],
            [
                'status' => $data['stock_status'],
                'manufactured_on' => $data['manufactured_on'] ?? now()->toDateString(),
                'expires_on' => $data['expires_on'] ?? null,
            ]
        );

        $this->ledger->post([
            'movement_type' => 'receipt',
            'item_id' => $item->id,
            'lot_id' => $lot->id,
            'warehouse_id' => (int) $data['warehouse_id'],
            'uom_id' => $item->base_uom_id,
            'quantity' => $data['quantity'],
            'stock_status' => $data['stock_status'],
            'created_by' => $request->user()->id,
            'reason' => $data['reason'],
        ]);

        flash()->success("Stock-in posted for {$item->sku} (Batch {$lot->lot_number}).");

        return back();
    }

    public function stockOut()
    {
        $items = Item::query()->where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $lots = Lot::query()->with('item')->latest()->get();
        $recentIssues = StockMovement::query()->with(['item', 'warehouse', 'lot'])->where('quantity', '<', 0)->latest('occurred_at')->limit(15)->get();

        return view('operations.erp.inventory.stock-out', compact('items', 'warehouses', 'lots', 'recentIssues'));
    }

    public function storeStockOut(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'lot_id' => ['nullable', 'exists:lots,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'stock_status' => ['required', Rule::in(StockStatus::all())],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $item = Item::query()->findOrFail($data['item_id']);
            $this->ledger->post([
                'movement_type' => 'issue',
                'item_id' => $item->id,
                'lot_id' => $data['lot_id'] ?? null,
                'warehouse_id' => (int) $data['warehouse_id'],
                'uom_id' => $item->base_uom_id,
                'quantity' => bcmul((string) $data['quantity'], '-1', 6),
                'stock_status' => $data['stock_status'],
                'created_by' => $request->user()->id,
                'reason' => $data['reason'],
            ]);
            flash()->success('Stock-out movement posted.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function transfers()
    {
        $transfers = StockTransfer::query()->with(['item', 'lot', 'fromWarehouse', 'toWarehouse'])->latest()->paginate(20);
        $items = Item::query()->where('is_active', true)->orderBy('name')->get();
        $lots = Lot::query()->where('status', 'released')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('operations.erp.inventory.transfers', compact('transfers', 'items', 'lots', 'warehouses'));
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'lot_id' => ['nullable', 'exists:lots,id'],
            'from_warehouse_id' => ['required', 'exists:warehouses,id'],
            'to_warehouse_id' => ['required', 'exists:warehouses,id', 'different:from_warehouse_id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'mode' => ['nullable', 'in:direct,workflow'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            if (($data['mode'] ?? 'direct') === 'workflow') {
                $trf = $this->transferService->requestTransfer($data + ['stock_status' => StockStatus::RELEASED, 'created_by' => $request->user()->id]);
                flash()->success("Warehouse transfer request {$trf->number} created.");
            } else {
                $trf = $this->transferService->transfer($data + ['stock_status' => StockStatus::RELEASED, 'created_by' => $request->user()->id]);
                flash()->success("Stock transfer {$trf->number} completed.");
            }
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function adjustments()
    {
        $adjustments = StockAdjustment::query()->latest()->paginate(20);
        $items = Item::query()->where('is_active', true)->orderBy('name')->get();
        $lots = Lot::query()->latest()->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();

        return view('operations.erp.inventory.adjustments', compact('adjustments', 'items', 'lots', 'warehouses'));
    }

    public function storeAdjustment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'exists:items,id'],
            'lot_id' => ['nullable', 'exists:lots,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity_delta' => ['required', 'numeric', 'not_in:0'],
            'stock_status' => ['required', Rule::in(StockStatus::all())],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            DB::transaction(function () use ($data, $request) {
                $item = Item::query()->findOrFail($data['item_id']);
                $adj = StockAdjustment::query()->create([
                    'number' => $this->numbers->next('stock_adjustment', 'ADJ'),
                    'item_id' => $item->id,
                    'lot_id' => $data['lot_id'] ?? null,
                    'warehouse_id' => $data['warehouse_id'],
                    'stock_status' => $data['stock_status'],
                    'quantity_delta' => $data['quantity_delta'],
                    'reason' => $data['reason'],
                    'status' => 'posted',
                    'requested_by' => $request->user()->id,
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);

                $this->ledger->post([
                    'movement_type' => 'adjustment',
                    'item_id' => $item->id,
                    'lot_id' => $data['lot_id'] ?? null,
                    'warehouse_id' => (int) $data['warehouse_id'],
                    'uom_id' => $item->base_uom_id,
                    'quantity' => $data['quantity_delta'],
                    'stock_status' => $data['stock_status'],
                    'reference_type' => StockAdjustment::class,
                    'reference_id' => $adj->id,
                    'created_by' => $request->user()->id,
                    'reason' => 'Adjustment ' . $adj->number . ': ' . $data['reason'],
                ]);
            });
            flash()->success('Stock adjustment posted.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function movements(Request $request)
    {
        $query = StockMovement::query()->with(['item', 'lot', 'warehouse', 'uom'])->latest('occurred_at');
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->integer('warehouse_id'));
        }
        if ($request->filled('item_id')) {
            $query->where('item_id', $request->integer('item_id'));
        }
        $movements = $query->paginate(25)->withQueryString();
        $warehouses = Warehouse::query()->orderBy('name')->get();
        $items = Item::query()->orderBy('name')->get();

        return view('operations.erp.inventory.movements', compact('movements', 'warehouses', 'items'));
    }

    public function lowStock()
    {
        $items = Item::query()->with(['baseUom', 'balances'])->where('is_active', true)->get()->map(function (Item $item) {
            $available = $item->balances->where('stock_status', StockStatus::RELEASED)->sum(fn ($b) => (float) $b->on_hand - (float) $b->reserved);
            $item->setAttribute('current_available', $available);

            return $item;
        })->filter(fn (Item $item) => $item->reorder_point !== null && (float) $item->current_available <= (float) $item->reorder_point)->values();

        return view('operations.erp.inventory.low-stock', compact('items'));
    }
}
