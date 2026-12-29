<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Inventory\StockLedger;
use App\Domain\Manufacturing\RecipeService;
use App\Domain\Manufacturing\WorkOrderService;
use App\Domain\Quality\InspectionService;
use App\Domain\Quality\LotReleaseService;
use App\Http\Controllers\Controller;
use App\Models\Inspection;
use App\Models\Item;
use App\Models\Lot;
use App\Models\Recipe;
use App\Models\RecipeVersion;
use App\Models\Site;
use App\Models\UnitOfMeasure;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Models\WorkOrderIssue;
use App\Models\WorkOrderOutput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

class ErpProductionController extends Controller
{
    public function __construct(
        private readonly RecipeService $recipes,
        private readonly WorkOrderService $workOrders,
        private readonly InspectionService $inspections,
        private readonly LotReleaseService $lotReleases,
        private readonly StockLedger $ledger,
    ) {}

    public function overview()
    {
        $activeOrders = WorkOrder::query()->whereIn('status', ['draft', 'approved', 'released', 'in_progress'])->count();
        $completedOrders = WorkOrder::query()->whereIn('status', ['completed', 'closed'])->count();
        $quarantineLots = Lot::query()->where('status', 'quarantine')->count();
        $totalOutput = (float) WorkOrderOutput::query()->sum('good_qty');
        $totalReject = (float) WorkOrderOutput::query()->sum('reject_qty');
        $recentOrders = WorkOrder::query()->with(['outputItem', 'recipeVersion.recipe', 'warehouse'])->latest()->limit(10)->get();

        return view('operations.erp.production.overview', compact(
            'activeOrders', 'completedOrders', 'quarantineLots', 'totalOutput', 'totalReject', 'recentOrders'
        ));
    }

    public function recipes()
    {
        $user = auth()->user();
        if (! $user->is_superuser && ! in_array(session('role')?->slug, ['admin', 'super_administrator', 'business_owner', 'production_manager', 'qa_approver'], true)) {
            abort(403, 'Confidential formulations are restricted to authorized production and management roles.');
        }

        $recipes = Recipe::query()->with(['outputItem', 'versions.components.item', 'versions.components.uom'])->latest()->get();
        $finishedItems = Item::query()->whereIn('item_type', ['finished', 'wip'])->where('is_active', true)->orderBy('name')->get();
        $rawItems = Item::query()->whereIn('item_type', ['ingredient', 'packaging'])->where('is_active', true)->orderBy('name')->get();
        $uoms = UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get();

        return view('operations.erp.production.recipes', compact('recipes', 'finishedItems', 'rawItems', 'uoms'));
    }

    public function storeRecipe(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->is_superuser && ! in_array(session('role')?->slug, ['admin', 'super_administrator', 'business_owner', 'production_manager', 'qa_approver'], true)) {
            abort(403, 'Confidential formulations are restricted to authorized production and management roles.');
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:64', 'unique:recipes,code'],
            'name' => ['required', 'string', 'max:255'],
            'output_item_id' => ['required', 'exists:items,id'],
            'batch_size' => ['required', 'numeric', 'gt:0'],
            'batch_uom_id' => ['required', 'exists:units_of_measure,id'],
            'expected_yield_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string'],
            'components' => ['required', 'array', 'min:1'],
            'components.*.item_id' => ['required', 'exists:items,id'],
            'components.*.uom_id' => ['required', 'exists:units_of_measure,id'],
            'components.*.quantity' => ['required', 'numeric', 'gt:0'],
            'components.*.scrap_percent' => ['nullable', 'numeric', 'min:0'],
        ]);

        $recipe = $this->recipes->createWithDraftVersion($data);
        $this->recipes->approveVersion($recipe->versions->first(), $request->user()->id);
        flash()->success("Recipe / BOM {$recipe->code} created and approved.");

        return back();
    }

    public function planning(Request $request)
    {
        $versions = RecipeVersion::query()->with(['recipe.outputItem', 'components.item', 'components.uom'])->whereIn('status', ['approved', 'effective'])->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $selectedVersion = $request->filled('recipe_version_id')
            ? $versions->firstWhere('id', $request->integer('recipe_version_id'))
            : $versions->first();
        $targetQty = (float) $request->input('target_qty', $selectedVersion?->batch_size ?: 100);
        $requirements = [];

        if ($selectedVersion && $selectedVersion->batch_size > 0) {
            $scale = $targetQty / (float) $selectedVersion->batch_size;
            foreach ($selectedVersion->components as $comp) {
                $needed = round((float) $comp->quantity * $scale * (1 + ((float) $comp->scrap_percent / 100)), 4);
                $available = (float) \App\Models\StockBalance::query()
                    ->where('item_id', $comp->item_id)
                    ->where('stock_status', 'released')
                    ->sum(\Illuminate\Support\Facades\DB::raw('on_hand - reserved'));
                $requirements[] = [
                    'component' => $comp,
                    'needed' => $needed,
                    'available' => $available,
                    'shortage' => max(0, round($needed - $available, 4)),
                ];
            }
        }

        return view('operations.erp.production.planning', compact('versions', 'warehouses', 'selectedVersion', 'targetQty', 'requirements'));
    }

    public function productionOrders()
    {
        $orders = WorkOrder::query()->with(['outputItem', 'recipeVersion.recipe', 'warehouse', 'issues', 'outputs'])->latest()->paginate(20);
        $versions = RecipeVersion::query()->with('recipe.outputItem')->whereIn('status', ['approved', 'effective'])->get();
        $warehouses = Warehouse::query()->where('is_active', true)->orderBy('name')->get();
        $sites = Site::query()->where('is_active', true)->get();

        return view('operations.erp.production.orders', compact('orders', 'versions', 'warehouses', 'sites'));
    }

    public function storeProductionOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'recipe_version_id' => ['required', 'exists:recipe_versions,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'planned_qty' => ['required', 'numeric', 'gt:0'],
            'overhead_cost' => ['nullable', 'numeric', 'min:0'],
            'planned_start' => ['nullable', 'date'],
            'planned_end' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $siteId = Site::query()->value('id') ?? 1;
        $wo = $this->workOrders->create($data + [
            'site_id' => $siteId,
            'created_by' => $request->user()->id,
        ]);
        $this->workOrders->approve($wo, $request->user()->id);

        flash()->success("Production order {$wo->number} scheduled and approved.");

        return back();
    }

    public function productionBatches()
    {
        $outputs = WorkOrderOutput::query()->with(['workOrder.outputItem', 'lot', 'warehouse'])->latest('recorded_at')->paginate(20);
        $openOrders = WorkOrder::query()->with(['outputItem', 'issues'])->whereIn('status', ['approved', 'released', 'in_progress'])->get();

        return view('operations.erp.production.batches', compact('outputs', 'openOrders'));
    }

    public function recordBatchOutput(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $data = $request->validate([
            'work_order_id' => ['nullable', 'exists:work_orders,id'],
            'good_qty' => ['required', 'numeric', 'gt:0'],
            'reject_qty' => ['nullable', 'numeric', 'min:0'],
            'overhead_cost' => ['nullable', 'numeric', 'min:0'],
            'lot_number' => ['required', 'string', 'max:64'],
            'manufactured_on' => ['nullable', 'date'],
            'expires_on' => ['nullable', 'date'],
        ]);

        $targetWo = ! empty($data['work_order_id']) ? WorkOrder::query()->findOrFail($data['work_order_id']) : $workOrder;

        try {
            $out = $this->workOrders->recordOutput($targetWo, $data + ['recorded_by' => $request->user()->id]);
            flash()->success("Finished batch {$out->lot->lot_number} recorded into quarantine pending QA release.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function materialConsumption()
    {
        $issues = WorkOrderIssue::query()->with(['workOrder', 'item', 'lot', 'warehouse'])->latest('issued_at')->paginate(20);
        $openOrders = WorkOrder::query()->whereIn('status', ['approved', 'released', 'in_progress'])->get();
        $rawLots = Lot::query()->with('item')->where('status', 'released')->get();
        $warehouses = Warehouse::query()->where('is_active', true)->get();

        return view('operations.erp.production.consumption', compact('issues', 'openOrders', 'rawLots', 'warehouses'));
    }

    public function storeConsumption(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $data = $request->validate([
            'work_order_id' => ['nullable', 'exists:work_orders,id'],
            'item_id' => ['required', 'exists:items,id'],
            'lot_id' => ['required', 'exists:lots,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        $targetWo = ! empty($data['work_order_id']) ? WorkOrder::query()->findOrFail($data['work_order_id']) : $workOrder;

        try {
            $this->workOrders->issueMaterial($targetWo, $data + ['issued_by' => $request->user()->id]);
            flash()->success('Raw material consumption recorded and deducted from batch inventory.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function qualityControl()
    {
        $inspections = Inspection::query()->with(['lot.item', 'results', 'inspector', 'reviewer'])->latest()->paginate(20);
        $quarantineLots = Lot::query()->with('item')->whereIn('status', ['quarantine', 'released'])->latest()->get();
        $warehouses = Warehouse::query()->where('is_active', true)->get();

        return view('operations.erp.production.quality-control', compact('inspections', 'quarantineLots', 'warehouses'));
    }

    public function storeInspection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'lot_id' => ['required', 'exists:lots,id'],
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'inspection_type' => ['required', 'in:incoming_material,in_process,finished_goods,packaging_integrity,returned_goods'],
            'disposition' => ['required', 'in:passed,failed,hold'],
            'parameter_name' => ['required', 'string', 'max:120'],
            'result_value' => ['required', 'string', 'max:120'],
            'observations' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $lot = Lot::query()->findOrFail($data['lot_id']);
            $inspection = $this->inspections->open($lot, null, $request->user()->id);
            $inspection->update([
                'inspection_type' => $data['inspection_type'],
                'observations' => $data['observations'] ?? null,
            ]);
            $this->inspections->recordResults($inspection, [[
                'parameter_code' => strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $data['parameter_name'])),
                'parameter_name' => $data['parameter_name'],
                'result_value' => $data['result_value'],
                'result_status' => $data['disposition'] === 'passed' ? 'pass' : ($data['disposition'] === 'failed' ? 'fail' : 'recorded'),
                'notes' => $data['observations'] ?? null,
            ]], $data['disposition'], $request->user()->id, (int) $data['warehouse_id']);

            flash()->success("Quality inspection {$inspection->number} recorded with disposition: {$data['disposition']}.");
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function wastage()
    {
        $orders = WorkOrder::query()->with(['outputItem', 'outputs'])->whereIn('status', ['completed', 'closed', 'in_progress'])->latest()->get();

        return view('operations.erp.production.wastage', compact('orders'));
    }
}
