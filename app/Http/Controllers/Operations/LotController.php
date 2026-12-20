<?php

namespace App\Http\Controllers\Operations;

use App\Domain\Quality\LotReleaseService;
use App\Http\Controllers\Controller;
use App\Models\Lot;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class LotController extends Controller
{
    public function __construct(private readonly LotReleaseService $releases) {}

    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(Lot::query()->with('item:id,sku,name'))
                ->addColumn('lot', fn (Lot $lot) => '<a href="' . route('lots.show', $lot) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($lot->lot_number) . '</a>')
                ->addColumn('item_label', fn (Lot $lot) => e($lot->item?->sku))
                ->addColumn('status_badge', fn (Lot $lot) => '<span class="badge badge-light-primary">' . e($lot->status) . '</span>')
                ->rawColumns(['lot', 'status_badge'])
                ->make(true);
        }

        return view('operations.stock.lots');
    }

    public function show(Lot $lot)
    {
        $lot->load('item');

        return view('operations.stock.lot-show', [
            'lot' => $lot,
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function release(Request $request, Lot $lot): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->releases->release($lot, (int) $data['warehouse_id'], $request->user()->id, $data['reason'] ?? null);
            flash()->success('Lot released by QA.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function block(Request $request, Lot $lot): RedirectResponse
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        try {
            $this->releases->block($lot, (int) $data['warehouse_id'], $request->user()->id, $data['reason']);
            flash()->success('Lot blocked.');
        } catch (Throwable $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }
}
