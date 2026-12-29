<?php

namespace App\Domain\Manufacturing;

use App\Domain\Inventory\StockLedger;
use App\Domain\Inventory\StockStatus;
use App\Domain\Shared\DocumentNumberGenerator;
use App\Models\Item;
use App\Models\Lot;
use App\Models\LotGenealogy;
use App\Models\RecipeVersion;
use App\Models\WorkOrder;
use App\Models\WorkOrderIssue;
use App\Models\WorkOrderOutput;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class WorkOrderService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly StockLedger $ledger,
    ) {}

    /**
     * @param  array{
     *   site_id: int,
     *   recipe_version_id: int,
     *   warehouse_id: int,
     *   planned_qty: numeric,
     *   created_by?: ?int,
     *   planned_start?: ?string,
     *   planned_end?: ?string,
     *   notes?: ?string,
     *   idempotency_key?: ?string
     * }  $data
     */
    public function create(array $data): WorkOrder
    {
        if (! empty($data['idempotency_key'])) {
            $existing = WorkOrder::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($data) {
            $version = RecipeVersion::query()->with(['recipe', 'components'])->findOrFail($data['recipe_version_id']);
            if (! in_array($version->status, ['approved', 'effective'], true)) {
                throw new RuntimeException('Only approved or effective recipe versions can be used on work orders.');
            }

            $qty = $this->decimal($data['planned_qty']);
            if (bccomp($qty, '0', 6) <= 0) {
                throw new InvalidArgumentException('Planned quantity must be positive.');
            }

            $snapshot = [
                'recipe_id' => $version->recipe_id,
                'recipe_code' => $version->recipe?->code,
                'version_no' => $version->version_no,
                'batch_size' => (string) $version->batch_size,
                'components' => $version->components->map(fn ($c) => [
                    'item_id' => $c->item_id,
                    'uom_id' => $c->uom_id,
                    'quantity' => (string) $c->quantity,
                    'scrap_percent' => (string) $c->scrap_percent,
                ])->all(),
            ];

            return WorkOrder::query()->create([
                'number' => $this->numbers->next('work_order', 'WO'),
                'site_id' => $data['site_id'],
                'recipe_version_id' => $version->id,
                'output_item_id' => $version->recipe->output_item_id,
                'warehouse_id' => $data['warehouse_id'],
                'status' => 'draft',
                'planned_qty' => $qty,
                'overhead_cost' => isset($data['overhead_cost']) ? number_format((float) $data['overhead_cost'], 2, '.', '') : '0.00',
                'uom_id' => $version->batch_uom_id,
                'planned_start' => $data['planned_start'] ?? null,
                'planned_end' => $data['planned_end'] ?? null,
                'created_by' => $data['created_by'] ?? null,
                'recipe_snapshot' => $snapshot,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    public function approve(WorkOrder $workOrder, int $approverId): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $approverId) {
            $wo = WorkOrder::query()->whereKey($workOrder->id)->lockForUpdate()->firstOrFail();
            if ($wo->status !== 'draft') {
                throw new RuntimeException('Only draft work orders can be approved.');
            }
            $wo->status = 'approved';
            $wo->approved_by = $approverId;
            $wo->approved_at = now();
            $wo->save();

            return $wo;
        });
    }

    /**
     * Issue materials from released stock into the work order.
     *
     * @param  array{
     *   item_id: int,
     *   lot_id: int,
     *   warehouse_id: int,
     *   quantity: numeric,
     *   issued_by?: ?int,
     *   idempotency_key?: ?string
     * }  $data
     */
    public function issueMaterial(WorkOrder $workOrder, array $data): WorkOrderIssue
    {
        if (! empty($data['idempotency_key'])) {
            $existing = WorkOrderIssue::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($workOrder, $data) {
            $wo = WorkOrder::query()->whereKey($workOrder->id)->lockForUpdate()->firstOrFail();
            if (! in_array($wo->status, ['approved', 'released', 'in_progress'], true)) {
                throw new RuntimeException('Work order is not open for material issue.');
            }

            $qty = $this->decimal($data['quantity']);
            if (bccomp($qty, '0', 6) <= 0) {
                throw new InvalidArgumentException('Issue quantity must be positive.');
            }

            $item = Item::query()->findOrFail($data['item_id']);
            $lot = Lot::query()->findOrFail($data['lot_id']);
            if ((int) $lot->item_id !== (int) $item->id) {
                throw new InvalidArgumentException('Lot does not belong to the issued item.');
            }
            if ($lot->status !== StockStatus::RELEASED) {
                throw new RuntimeException('Only released lots may be issued to production.');
            }

            $issue = WorkOrderIssue::query()->create([
                'work_order_id' => $wo->id,
                'item_id' => $item->id,
                'lot_id' => $lot->id,
                'warehouse_id' => $data['warehouse_id'],
                'uom_id' => $item->base_uom_id,
                'quantity' => $qty,
                'issued_by' => $data['issued_by'] ?? null,
                'issued_at' => now(),
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $this->ledger->post([
                'movement_type' => 'issue',
                'item_id' => $item->id,
                'lot_id' => $lot->id,
                'warehouse_id' => $data['warehouse_id'],
                'uom_id' => $item->base_uom_id,
                'quantity' => bcmul($qty, '-1', 6),
                'stock_status' => StockStatus::RELEASED,
                'reference_type' => WorkOrder::class,
                'reference_id' => $wo->id,
                'created_by' => $data['issued_by'] ?? null,
                'idempotency_key' => ($data['idempotency_key'] ?? ('wo-issue-' . $issue->id)) . ':stock',
                'reason' => 'Material issue to ' . $wo->number,
            ]);

            if ($wo->status === 'approved' || $wo->status === 'released') {
                $wo->status = 'in_progress';
                $wo->started_at = $wo->started_at ?? now();
                $wo->save();
            }

            return $issue;
        });
    }

    /**
     * Record finished goods into quarantine and link genealogy to input lots.
     *
     * @param  array{
     *   good_qty: numeric,
     *   reject_qty?: numeric,
     *   lot_number: string,
     *   recorded_by?: ?int,
     *   expires_on?: ?string,
     *   manufactured_on?: ?string,
     *   idempotency_key?: ?string
     * }  $data
     */
    public function recordOutput(WorkOrder $workOrder, array $data): WorkOrderOutput
    {
        if (! empty($data['idempotency_key'])) {
            $existing = WorkOrderOutput::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing;
            }
        }

        return DB::transaction(function () use ($workOrder, $data) {
            $wo = WorkOrder::query()->with('issues')->whereKey($workOrder->id)->lockForUpdate()->firstOrFail();
            if (! in_array($wo->status, ['approved', 'released', 'in_progress'], true)) {
                throw new RuntimeException('Work order cannot receive output in its current status.');
            }
            if ($wo->issues->isEmpty()) {
                throw new RuntimeException('Record material issues before finished goods output.');
            }

            $good = $this->decimal($data['good_qty']);
            $reject = $this->decimal($data['reject_qty'] ?? 0);
            if (bccomp($good, '0', 6) <= 0) {
                throw new InvalidArgumentException('Good quantity must be positive.');
            }

            $outputItem = Item::query()->findOrFail($wo->output_item_id);
            $lot = Lot::query()->firstOrCreate(
                ['item_id' => $outputItem->id, 'lot_number' => $data['lot_number']],
                [
                    'status' => StockStatus::QUARANTINE,
                    'manufactured_on' => $data['manufactured_on'] ?? now()->toDateString(),
                    'expires_on' => $data['expires_on'] ?? null,
                ]
            );

            $output = WorkOrderOutput::query()->create([
                'work_order_id' => $wo->id,
                'item_id' => $outputItem->id,
                'lot_id' => $lot->id,
                'warehouse_id' => $wo->warehouse_id,
                'uom_id' => $wo->uom_id,
                'good_qty' => $good,
                'reject_qty' => $reject,
                'stock_status' => StockStatus::QUARANTINE,
                'recorded_by' => $data['recorded_by'] ?? null,
                'recorded_at' => now(),
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $this->ledger->post([
                'movement_type' => 'receipt',
                'item_id' => $outputItem->id,
                'lot_id' => $lot->id,
                'warehouse_id' => $wo->warehouse_id,
                'uom_id' => $wo->uom_id,
                'quantity' => $good,
                'stock_status' => StockStatus::QUARANTINE,
                'reference_type' => WorkOrder::class,
                'reference_id' => $wo->id,
                'created_by' => $data['recorded_by'] ?? null,
                'idempotency_key' => ($data['idempotency_key'] ?? ('wo-out-' . $output->id)) . ':stock',
                'reason' => 'FG receipt from ' . $wo->number,
            ]);

            foreach ($wo->issues->groupBy('lot_id') as $parentLotId => $issues) {
                if (! $parentLotId) {
                    continue;
                }
                LotGenealogy::query()->firstOrCreate(
                    [
                        'parent_lot_id' => $parentLotId,
                        'child_lot_id' => $lot->id,
                        'work_order_id' => $wo->id,
                    ],
                    ['quantity' => $issues->sum(fn ($i) => (float) $i->quantity)]
                );
            }

            $wo->batch_number = $data['lot_number'];
            $wo->completed_qty = bcadd((string) $wo->completed_qty, $good, 6);
            $wo->scrap_qty = bcadd((string) $wo->scrap_qty, $reject, 6);
            if (isset($data['overhead_cost']) && is_numeric($data['overhead_cost'])) {
                $wo->overhead_cost = number_format((float) $data['overhead_cost'], 2, '.', '');
            }
            $wo->status = 'completed';
            $wo->completed_at = now();
            $wo->save();

            $this->recalculateCost($wo);

            return $output;
        });
    }

    public function recalculateCost(WorkOrder $workOrder): WorkOrder
    {
        return DB::transaction(function () use ($workOrder) {
            $wo = WorkOrder::query()->with('issues')->whereKey($workOrder->id)->lockForUpdate()->firstOrFail();

            $matCost = '0.00';
            $pkgCost = '0.00';
            foreach ($wo->issues as $iss) {
                $issItem = Item::query()->find($iss->item_id);
                $unitCost = number_format((float) ($issItem?->cost_price ?? 0), 4, '.', '');
                $lineCost = bcmul((string) $iss->quantity, $unitCost, 2);
                if ($issItem?->item_type === 'packaging') {
                    $pkgCost = bcadd($pkgCost, $lineCost, 2);
                } else {
                    $matCost = bcadd($matCost, $lineCost, 2);
                }
            }

            $linkedExpenses = \Illuminate\Support\Facades\Schema::hasTable('operational_expenses')
                ? (string) \App\Models\OperationalExpense::query()
                    ->where('work_order_id', $wo->id)
                    ->whereIn('status', ['approved', 'paid'])
                    ->sum('amount')
                : '0.00';
            $linkedExpensesFmt = number_format((float) $linkedExpenses, 2, '.', '');
            $directOverhead = number_format((float) ($wo->overhead_cost ?? 0), 2, '.', '');

            // If expenses are linked via work_order_id, ensure overhead_cost reflects at least their sum (or direct + linked if distinct).
            $effectiveOverhead = bccomp($linkedExpensesFmt, '0', 2) > 0 && bccomp($directOverhead, '0', 2) === 0
                ? $linkedExpensesFmt
                : (bccomp($linkedExpensesFmt, $directOverhead, 2) === 0 ? $directOverhead : bcadd($directOverhead, $linkedExpensesFmt, 2));

            $totalCost = bcadd(bcadd($matCost, $pkgCost, 2), $effectiveOverhead, 2);
            $completedQty = (string) $wo->completed_qty;
            $unitCostVal = bccomp($completedQty, '0', 6) > 0 ? bcdiv($totalCost, $completedQty, 4) : '0.0000';

            $wo->material_cost = $matCost;
            $wo->packaging_cost = $pkgCost;
            $wo->overhead_cost = $effectiveOverhead;
            $wo->total_production_cost = $totalCost;
            $wo->unit_production_cost = $unitCostVal;
            $wo->save();

            if (bccomp($completedQty, '0', 6) > 0 && bccomp($unitCostVal, '0', 4) > 0) {
                $outputItem = Item::query()->whereKey($wo->output_item_id)->lockForUpdate()->first();
                if ($outputItem) {
                    $totalOnHand = (float) \App\Models\StockBalance::query()
                        ->where('item_id', $outputItem->id)
                        ->whereIn('stock_status', [StockStatus::RELEASED, StockStatus::QUARANTINE, StockStatus::IN_TRANSIT])
                        ->sum('on_hand');
                    $batchQty = (float) $completedQty;
                    $preBatchQty = max(0.0, $totalOnHand - $batchQty);
                    $oldCost = (float) ($outputItem->cost_price ?? 0);
                    $newUnitCost = (float) $unitCostVal;

                    if ($preBatchQty <= 0.0001 || $oldCost <= 0.0001) {
                        $outputItem->cost_price = number_format($newUnitCost, 2, '.', '');
                    } else {
                        $weighted = (($preBatchQty * $oldCost) + ($batchQty * $newUnitCost)) / ($preBatchQty + $batchQty);
                        $outputItem->cost_price = number_format($weighted, 2, '.', '');
                    }
                    $outputItem->save();
                }
            }

            return $wo;
        });
    }

    public function close(WorkOrder $workOrder): WorkOrder
    {
        return DB::transaction(function () use ($workOrder) {
            $wo = WorkOrder::query()->whereKey($workOrder->id)->lockForUpdate()->firstOrFail();
            if ($wo->status !== 'completed') {
                throw new RuntimeException('Only completed work orders can be closed.');
            }
            $wo->status = 'closed';
            $wo->save();

            return $wo;
        });
    }

    private function decimal(mixed $value): string
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Numeric value required.');
        }

        return number_format((float) $value, 6, '.', '');
    }
}
