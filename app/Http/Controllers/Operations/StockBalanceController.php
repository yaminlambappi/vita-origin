<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\StockBalance;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class StockBalanceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(
                StockBalance::query()->with(['item:id,sku,name', 'lot:id,lot_number', 'warehouse:id,code,name'])
            )
                ->addColumn('item_label', fn (StockBalance $b) => e($b->item?->sku) . '<div class="text-muted fs-7">' . e($b->item?->name) . '</div>')
                ->addColumn('lot_label', fn (StockBalance $b) => e($b->lot?->lot_number ?: '—'))
                ->addColumn('warehouse_label', fn (StockBalance $b) => e($b->warehouse?->code))
                ->addColumn('on_hand_fmt', fn (StockBalance $b) => e(number_format((float) $b->on_hand, 3)))
                ->addColumn('reserved_fmt', fn (StockBalance $b) => e(number_format((float) $b->reserved, 3)))
                ->addColumn('available_fmt', fn (StockBalance $b) => e(number_format((float) $b->available(), 3)))
                ->rawColumns(['item_label'])
                ->make(true);
        }

        return view('operations.stock.index');
    }
}
