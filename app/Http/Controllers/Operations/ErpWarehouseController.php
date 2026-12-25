<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Inventory\StockStatus;
use App\Domain\Inventory\StockTransferService;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Http\Controllers\Controller;
use App\Models\GoodsReceipt;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Lot;
use App\Models\Organization;
use App\Models\Partner;
use App\Models\Site;
use App\Models\StockBalance;
use App\Models\StockTransfer;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ErpWarehouseController extends Controller
{
    public function __construct(
        private readonly StockTransferService $transfers,
        private readonly DocumentNumberGenerator $numbers,
    ) {}

    public function overview()
    {
        $warehouses = Warehouse::query()->with(['site', 'balances.item', 'bins'])->get();
        $rawMaterialsCount = Item::query()->whereIn('item_type', ['ingredient', 'packaging', 'consumable'])->where('is_active', true)->count();
        $suppliersCount = Partner::query()->where('partner_type', 'supplier')->where('is_active', true)->count();
        $dealersCount = Partner::query()->where('partner_type', 'dealer')->where('is_active', true)->count();
        $distributorsCount = Partner::query()->where('partner_type', 'distributor')->where('is_active', true)->count();

        return view('operations.erp.warehouse.overview', compact(
            'warehouses', 'rawMaterialsCount', 'suppliersCount', 'dealersCount', 'distributorsCount'
        ));
    }

    public function warehouses()
    {
        $warehouses = Warehouse::query()->with(['site', 'bins', 'balances'])->orderBy('code')->get();
        $sites = Site::query()->where('is_active', true)->orderBy('name')->get();

        return view('operations.erp.warehouse.warehouses', compact('warehouses', 'sites'));
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_id' => ['nullable', 'exists:sites,id'],
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:150'],
            'warehouse_type' => ['required', 'in:finished_goods,raw_materials,packaging,quarantine,damaged,general'],
            'address' => ['nullable', 'string', 'max:500'],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:150'],
        ]);

        $siteId = $data['site_id'] ?? Site::query()->value('id') ?? Site::query()->create([
            'organization_id' => Organization::query()->firstOrCreate(['code' => 'VITA'], ['name' => 'Vita-Origin'])->id,
            'code' => 'MAIN',
            'name' => 'Main Site',
        ])->id;

        Warehouse::query()->updateOrCreate(
            ['site_id' => $siteId, 'code' => strtoupper($data['code'])],
            $data + ['site_id' => $siteId, 'is_active' => true]
        );
        flash()->success('Warehouse saved.');

        return back();
    }

    public function rawMaterials()
    {
        $materials = Item::query()
            ->with(['baseUom', 'category', 'preferredSupplier', 'balances'])
            ->whereIn('item_type', ['ingredient', 'packaging', 'consumable'])
            ->orderBy('name')
            ->get();
        $categories = ItemCategory::query()->whereIn('category_type', ['raw_material', 'packaging', 'all'])->orderBy('name')->get();
        $suppliers = Partner::query()->where('partner_type', 'supplier')->where('is_active', true)->orderBy('name')->get();
        $uoms = UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get();

        return view('operations.erp.warehouse.raw-materials', compact('materials', 'categories', 'suppliers', 'uoms'));
    }

    public function storeRawMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('items', 'sku')],
            'name' => ['required', 'string', 'max:255'],
            'item_type' => ['required', 'in:ingredient,packaging,consumable'],
            'category_id' => ['nullable', 'exists:item_categories,id'],
            'base_uom_id' => ['required', 'exists:units_of_measure,id'],
            'preferred_supplier_id' => ['nullable', 'exists:partners,id'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'reorder_point' => ['nullable', 'numeric', 'min:0'],
            'storage_conditions' => ['nullable', 'string', 'max:255'],
        ]);

        Item::query()->create($data + [
            'is_sellable' => false,
            'is_purchasable' => true,
            'is_active' => true,
            'track_lots' => true,
            'requires_inspection' => true,
        ]);
        flash()->success('Raw material added.');

        return back();
    }

    public function rawMaterialCategories()
    {
        $categories = ItemCategory::query()->whereIn('category_type', ['raw_material', 'packaging'])->withCount('items')->orderBy('sort_order')->get();

        return view('operations.erp.warehouse.raw-material-categories', compact('categories'));
    }

    public function storeRawMaterialCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_type' => ['required', 'in:raw_material,packaging'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        ItemCategory::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']) . '-' . Str::lower(Str::random(4)),
            'category_type' => $data['category_type'],
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);
        flash()->success('Raw material category created.');

        return back();
    }

    public function suppliers()
    {
        $suppliers = Partner::query()->where('partner_type', 'supplier')->withCount('purchaseOrders')->orderBy('name')->get();

        return view('operations.erp.warehouse.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'lead_time_days' => ['nullable', 'integer', 'min:0'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
        ]);

        Partner::query()->create($data + [
            'code' => $data['code'] ?: $this->numbers->next('supplier', 'SUP'),
            'partner_type' => 'supplier',
            'currency_code' => 'BDT',
            'is_approved' => true,
            'is_active' => true,
            'status' => 'active',
        ]);
        flash()->success('Supplier profile created.');

        return back();
    }

    public function goodsReceived()
    {
        $receipts = GoodsReceipt::query()->with(['purchaseOrder.supplier', 'warehouse', 'lines.item'])->latest('received_at')->paginate(20);

        return view('operations.erp.warehouse.goods-received', compact('receipts'));
    }

    public function dealers()
    {
        $dealers = Partner::query()->where('partner_type', 'dealer')->with(['parentDistributor'])->withCount('salesOrders')->orderBy('name')->get();
        $distributors = Partner::query()->where('partner_type', 'distributor')->where('is_active', true)->orderBy('name')->get();

        return view('operations.erp.warehouse.dealers', compact('dealers', 'distributors'));
    }

    public function storeDealer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email'],
            'phone' => ['required', 'string', 'max:50'],
            'territory' => ['required', 'string', 'max:150'],
            'parent_partner_id' => ['nullable', 'exists:partners,id'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,suspended,inactive'],
        ]);

        $dealer = Partner::query()->create($data + [
            'code' => $this->numbers->next('dealer_partner', 'DLR'),
            'partner_type' => 'dealer',
            'price_tier' => 'wholesale',
            'currency_code' => 'BDT',
            'is_approved' => true,
            'is_active' => ($data['status'] ?? 'active') === 'active',
            'status' => $data['status'] ?? 'active',
        ]);
        $token = Str::random(40);
        \App\Models\BusinessConfiguration::setValue('dealer_activations', 'dealer_activation_' . $token, [
            'partner_id' => $dealer->id,
            'email' => $dealer->email,
            'activation_url' => url('/dealer/activate/' . $token),
        ], $request->user()->id);
        \App\Models\BusinessConfiguration::setValue('dealer_activations', 'partner_activation_token_' . $dealer->id, $token, $request->user()->id);

        flash()->success('Dealer account created and activation link generated.');

        return back();
    }

    public function distributors()
    {
        $distributors = Partner::query()->where('partner_type', 'distributor')->withCount(['assignedDealers', 'salesOrders'])->orderBy('name')->get();

        return view('operations.erp.warehouse.distributors', compact('distributors'));
    }

    public function storeDistributor(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email'],
            'phone' => ['required', 'string', 'max:50'],
            'territory' => ['required', 'string', 'max:150'],
            'distribution_capacity' => ['nullable', 'string', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,suspended,inactive'],
        ]);

        Partner::query()->create($data + [
            'code' => $this->numbers->next('distributor_partner', 'DST'),
            'partner_type' => 'distributor',
            'price_tier' => 'distributor',
            'currency_code' => 'BDT',
            'is_approved' => true,
            'is_active' => ($data['status'] ?? 'active') === 'active',
            'status' => $data['status'] ?? 'active',
        ]);
        flash()->success('Distributor account created.');

        return back();
    }

    public function warehouseTransfers()
    {
        $transfers = StockTransfer::query()->with(['item', 'lot', 'fromWarehouse', 'toWarehouse'])->latest()->paginate(20);
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $items = Item::query()->where('is_active', true)->orderBy('name')->get();
        $lots = Lot::query()->where('status', 'released')->get();

        return view('operations.erp.warehouse.transfers', compact('transfers', 'warehouses', 'items', 'lots'));
    }

    public function approveTransfer(Request $request, StockTransfer $transfer): RedirectResponse
    {
        try {
            $this->transfers->approveTransfer($transfer, $request->user()->id);
            flash()->success("Transfer {$transfer->number} approved.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function dispatchTransfer(Request $request, StockTransfer $transfer): RedirectResponse
    {
        try {
            $this->transfers->dispatchTransfer($transfer, $request->user()->id);
            flash()->success("Transfer {$transfer->number} dispatched into transit.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function receiveTransfer(Request $request, StockTransfer $transfer): RedirectResponse
    {
        try {
            $this->transfers->receiveTransfer($transfer, $request->user()->id);
            flash()->success("Transfer {$transfer->number} received at destination warehouse.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function damagedExpired()
    {
        $damagedBalances = StockBalance::query()
            ->with(['item', 'lot', 'warehouse'])
            ->whereIn('stock_status', [StockStatus::DAMAGED, StockStatus::EXPIRED, StockStatus::BLOCKED])
            ->where('on_hand', '>', 0)
            ->get();

        $nearExpiryLots = Lot::query()
            ->with('item')
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '<=', now()->addDays(30)->toDateString())
            ->orderBy('expires_on')
            ->get();

        return view('operations.erp.warehouse.damaged-expired', compact('damagedBalances', 'nearExpiryLots'));
    }
}
