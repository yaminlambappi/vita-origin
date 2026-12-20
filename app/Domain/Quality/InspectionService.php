<?php

namespace App\Domain\Quality;

use App\Domain\Shared\DocumentNumberGenerator;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\Lot;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Records inspection outcomes. Spec min/max must be client-approved before auto pass/fail.
 * Failed lots remain blocked from sale via LotReleaseService / stock status.
 */
class InspectionService
{
    public function __construct(
        private readonly DocumentNumberGenerator $numbers,
        private readonly LotReleaseService $releases,
    ) {}

    public function open(Lot $lot, ?int $planId, ?int $userId = null): Inspection
    {
        return Inspection::query()->create([
            'number' => $this->numbers->next('inspection', 'INS'),
            'inspection_plan_id' => $planId,
            'lot_id' => $lot->id,
            'status' => 'open',
            'inspected_by' => $userId,
            'inspected_at' => now(),
        ]);
    }

    /**
     * @param  list<array{parameter_code:string,parameter_name:string,result_value?:?string,result_status?:string,notes?:?string,inspection_plan_parameter_id?:?int}>  $results
     */
    public function recordResults(Inspection $inspection, array $results, string $disposition, int $reviewerId, int $warehouseId): Inspection
    {
        if (! in_array($disposition, ['passed', 'failed', 'hold'], true)) {
            throw new RuntimeException('Invalid inspection disposition.');
        }

        return DB::transaction(function () use ($inspection, $results, $disposition, $reviewerId, $warehouseId) {
            $locked = Inspection::query()->whereKey($inspection->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'open') {
                throw new RuntimeException('Inspection is already closed.');
            }

            foreach ($results as $row) {
                InspectionResult::query()->create([
                    'inspection_id' => $locked->id,
                    'inspection_plan_parameter_id' => $row['inspection_plan_parameter_id'] ?? null,
                    'parameter_code' => $row['parameter_code'],
                    'parameter_name' => $row['parameter_name'],
                    'result_value' => $row['result_value'] ?? null,
                    'result_status' => $row['result_status'] ?? 'recorded',
                    'notes' => $row['notes'] ?? null,
                ]);
            }

            $locked->status = $disposition;
            $locked->reviewed_by = $reviewerId;
            $locked->reviewed_at = now();
            $locked->save();

            $lot = Lot::query()->findOrFail($locked->lot_id);

            if ($disposition === 'passed') {
                $this->releases->release($lot, $warehouseId, $reviewerId, 'Inspection ' . $locked->number . ' passed', 'ins-pass-' . $locked->id);
            } elseif ($disposition === 'failed') {
                $this->releases->block($lot, $warehouseId, $reviewerId, 'Inspection ' . $locked->number . ' failed', 'ins-fail-' . $locked->id);
            }

            return $locked->fresh('results');
        });
    }
}
