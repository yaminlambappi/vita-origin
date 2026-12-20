<?php

namespace App\Http\Requests\Admin;

use App\Models\Discount;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Discount::normalizeCode($this->input('code')),
            'is_active' => $this->boolean('is_active'),
            'applies_to_all' => $this->boolean('applies_to_all'),
        ]);
    }

    public function rules(): array
    {
        $discount = $this->route('discount');
        $isPercent = $this->input('type') === Discount::TYPE_PERCENT;

        return [
            'code' => ['required', 'string', 'min:3', 'max:50', 'alpha_num', Rule::unique('discounts', 'code')->ignore($discount instanceof Discount ? $discount->id : null)],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(array_keys(Discount::TYPES))],
            'value' => $isPercent ? ['required', 'integer', 'min:1', 'max:100'] : ['required', 'numeric', 'min:0.01', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'applies_to_all' => ['boolean'],
            'products' => [Rule::requiredIf(! $this->boolean('applies_to_all')), 'array'],
            'products.*' => ['integer', 'exists:products,id'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.alpha_num' => 'Gumroad discount codes may only contain letters and numbers.',
            'products.required' => 'Choose at least one product, or apply the code to all products.',
        ];
    }

    public function discountAttributes(): array
    {
        $data = $this->safe()->except(['products', 'value']);
        $data['value'] = $this->input('type') === Discount::TYPE_PERCENT
            ? (int) $this->input('value')
            : (int) Money::toCents($this->input('value'));

        return $data;
    }
}
