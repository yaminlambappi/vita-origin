<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\UnitOfMeasure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ItemController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(Item::query()->with('baseUom:id,code'))
                ->addColumn('item', fn (Item $item) => '<a href="' . route('items.edit', $item) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($item->name) . '</a><div class="text-muted fs-7">' . e($item->sku) . '</div>')
                ->addColumn('type', fn (Item $item) => e($item->item_type))
                ->addColumn('uom', fn (Item $item) => e($item->baseUom?->code))
                ->addColumn('status', fn (Item $item) => $item->is_active
                    ? '<span class="badge badge-light-success">Active</span>'
                    : '<span class="badge badge-light-secondary">Inactive</span>')
                ->addColumn('action', fn (Item $item) => '<a href="' . route('items.edit', $item) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->rawColumns(['item', 'status', 'action'])
                ->make(true);
        }

        return view('operations.items.index');
    }

    public function create()
    {
        return view('operations.items.form', [
            'item' => new Item([
                'is_active' => true,
                'track_lots' => true,
                'requires_inspection' => true,
                'is_purchasable' => true,
                'is_sellable' => false,
                'item_type' => 'ingredient',
            ]),
            'uoms' => UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get(),
            'families' => config('vita.product_families'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Item);
    }

    public function edit(Item $item)
    {
        return view('operations.items.form', [
            'item' => $item,
            'uoms' => UnitOfMeasure::query()->where('is_active', true)->orderBy('code')->get(),
            'families' => config('vita.product_families'),
        ]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        return $this->save($request, $item);
    }

    private function save(Request $request, Item $item): RedirectResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64', Rule::unique('items', 'sku')->ignore($item->id)],
            'name' => ['required', 'string', 'max:255'],
            'item_type' => ['required', Rule::in(['ingredient', 'packaging', 'consumable', 'wip', 'finished', 'spare', 'byproduct', 'other'])],
            'product_family' => ['nullable', Rule::in(array_keys(config('vita.product_families')))],
            'base_uom_id' => ['required', 'exists:units_of_measure,id'],
            'track_lots' => ['sometimes', 'boolean'],
            'requires_inspection' => ['sometimes', 'boolean'],
            'shelf_life_days' => ['nullable', 'integer', 'min:1'],
            'reorder_point' => ['nullable', 'numeric', 'min:0'],
            'safety_stock' => ['nullable', 'numeric', 'min:0'],
            'lead_time_days' => ['nullable', 'integer', 'min:0'],
            'storage_conditions' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'is_sellable' => ['sometimes', 'boolean'],
            'is_purchasable' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        foreach (['track_lots', 'requires_inspection', 'is_active', 'is_sellable', 'is_purchasable'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        $item->fill($data)->save();
        flash()->success($item->wasRecentlyCreated ? 'Item created.' : 'Item updated.');

        return redirect()->route('items.edit', $item);
    }
}
