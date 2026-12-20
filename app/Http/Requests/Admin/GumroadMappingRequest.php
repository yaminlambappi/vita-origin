<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class GumroadMappingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'products' => ['array'],
            'products.*.gumroad_product_id' => ['nullable', 'string', 'max:100'],
            'products.*.gumroad_url' => ['nullable', 'url:https', 'max:500'],
            'bundles' => ['array'],
            'bundles.*.gumroad_product_id' => ['nullable', 'string', 'max:100'],
            'bundles.*.gumroad_url' => ['nullable', 'url:https', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $ids = collect($this->input('products', []))->pluck('gumroad_product_id')
                    ->merge(collect($this->input('bundles', []))->pluck('gumroad_product_id'))
                    ->map(fn ($id) => trim((string) $id))
                    ->filter();

                $duplicates = $ids->duplicates();
                if ($duplicates->isNotEmpty()) {
                    $validator->errors()->add('products', 'Each Gumroad product can only be mapped once. Duplicated: ' . $duplicates->unique()->implode(', '));
                }
            },
        ];
    }
}
