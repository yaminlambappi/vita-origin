<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiscountRequest;
use App\Models\Discount;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class DiscountController extends Controller
{
    public function index()
    {
        $discounts = Discount::query()->withCount(['products', 'usages'])->latest()->get();

        return view('commerce.discounts.index', compact('discounts'));
    }

    public function create()
    {
        return view('commerce.discounts.form', $this->formData(new Discount(['type' => Discount::TYPE_PERCENT, 'is_active' => true, 'applies_to_all' => true])));
    }

    public function store(DiscountRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $discount = Discount::create($request->discountAttributes());
            $discount->products()->sync($request->boolean('applies_to_all') ? [] : $request->input('products', []));
        });

        flash()->success('Discount saved. Create the same code in Gumroad (Checkout → Discounts) so it applies at checkout.');

        return redirect()->route('discounts.index');
    }

    public function edit(Discount $discount)
    {
        $discount->load('products:id');

        return view('commerce.discounts.form', $this->formData($discount));
    }

    public function update(DiscountRequest $request, Discount $discount): RedirectResponse
    {
        DB::transaction(function () use ($request, $discount) {
            $discount->update($request->discountAttributes());
            $discount->products()->sync($request->boolean('applies_to_all') ? [] : $request->input('products', []));
        });

        flash()->success('Discount updated. Keep the matching Gumroad offer code in sync.');

        return redirect()->route('discounts.index');
    }

    public function destroy(Discount $discount): RedirectResponse
    {
        $discount->delete();
        flash()->success('Discount deleted. Orders keep the code they were bought with.');

        return redirect()->route('discounts.index');
    }

    private function formData(Discount $discount): array
    {
        return [
            'discount' => $discount,
            'products' => Product::query()->whereNot('status', Product::STATUS_ARCHIVED)->orderBy('name')->get(['id', 'name']),
        ];
    }
}
