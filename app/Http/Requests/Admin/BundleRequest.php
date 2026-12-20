<?php

namespace App\Http\Requests\Admin;

use App\Models\Bundle;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BundleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'slug' => $this->filled('slug') ? Str::slug($this->input('slug')) : null,
        ]);
    }

    public function rules(): array
    {
        $bundle = $this->route('bundle');
        $id = $bundle instanceof Bundle ? $bundle->id : null;

        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'alpha_dash', Rule::unique('bundles', 'slug')->ignore($id)],
            'tagline' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:50000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'status' => ['required', Rule::in(array_keys(Bundle::statuses()))],
            'published_at' => ['nullable', 'date', Rule::requiredIf($this->input('status') === Bundle::STATUS_SCHEDULED)],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'gumroad_product_id' => ['nullable', 'string', 'max:100', Rule::unique('bundles', 'gumroad_product_id')->ignore($id), Rule::unique('products', 'gumroad_product_id')],
            'gumroad_url' => ['nullable', 'url:https', 'max:500'],
            'products' => ['required', 'array', 'min:2', 'max:50'],
            'products.*' => ['integer', 'distinct', 'exists:products,id'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('status') === Bundle::STATUS_PUBLISHED && blank($this->input('gumroad_url'))) {
                    $validator->errors()->add('gumroad_url', 'A Gumroad product URL is required before a bundle can be published.');
                }
            },
        ];
    }

    public function bundleAttributes(?Bundle $bundle = null): array
    {
        $data = $this->safe()->except(['price', 'products', 'image']);
        $data['price_cents'] = Money::toCents($this->input('price')) ?? 0;
        $data['slug'] = $data['slug'] ?: Bundle::uniqueSlug($data['name'], $bundle?->id);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        [$data['status'], $data['published_at']] = Bundle::resolvePublication($data['status'], $this->input('published_at'), $bundle?->published_at);

        return $data;
    }
}
