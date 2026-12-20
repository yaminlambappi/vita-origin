<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductVersion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['make_current' => $this->boolean('make_current')]);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof \App\Models\Product ? $product->id : null;
        $version = $this->route('version');

        return [
            'version' => [
                'required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-+]+$/',
                Rule::unique('product_versions', 'version')
                    ->where('product_id', $productId)
                    ->ignore($version instanceof ProductVersion ? $version->id : null),
            ],
            'release_notes' => ['nullable', 'string', 'max:50000'],
            'released_at' => ['nullable', 'date'],
            'make_current' => ['boolean'],
        ];
    }
}
