<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_featured' => $this->boolean('is_featured'),
            'slug' => $this->filled('slug') ? \Illuminate\Support\Str::slug($this->input('slug')) : null,
            'faqs' => collect($this->input('faqs', []))
                ->filter(fn ($faq) => is_array($faq) && (filled($faq['question'] ?? null) || filled($faq['answer'] ?? null)))
                ->values()
                ->all(),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : null;
        $images = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=6000,max_height=6000'];

        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'alpha_dash', Rule::unique('products', 'slug')->ignore($productId)],
            'tagline' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:100000'],
            'status' => ['required', Rule::in(array_keys(Product::statuses()))],
            'published_at' => ['nullable', 'date', Rule::requiredIf($this->input('status') === Product::STATUS_SCHEDULED)],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:100000', 'lt:price'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', 'after:sale_starts_at'],
            'current_version' => ['nullable', 'string', 'max:30'],
            'preview_url' => ['nullable', 'url:https,http', 'max:500'],
            'documentation_url' => ['nullable', 'url:https,http', 'max:500'],
            'features' => ['nullable', 'string', 'max:10000'],
            'benefits' => ['nullable', 'string', 'max:10000'],
            'use_cases' => ['nullable', 'string', 'max:10000'],
            'requirements' => ['nullable', 'string', 'max:10000'],
            'technologies' => ['nullable', 'string', 'max:5000'],
            'deliverables' => ['nullable', 'string', 'max:10000'],
            'faqs' => ['array', 'max:30'],
            'faqs.*.question' => ['required', 'string', 'max:255'],
            'faqs.*.answer' => ['required', 'string', 'max:5000'],
            'installation_instructions' => ['nullable', 'string', 'max:50000'],
            'license_name' => ['nullable', 'string', 'max:120'],
            'license_summary' => ['nullable', 'string', 'max:10000'],
            'support_info' => ['nullable', 'string', 'max:10000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'gumroad_product_id' => ['nullable', 'string', 'max:100', Rule::unique('products', 'gumroad_product_id')->ignore($productId), Rule::unique('bundles', 'gumroad_product_id')],
            'gumroad_url' => ['nullable', 'url:https', 'max:500'],
            'categories' => ['array'],
            'categories.*' => ['integer', 'exists:categories,id'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'related' => ['array', 'max:12'],
            'related.*' => ['integer', 'exists:products,id', Rule::notIn(array_filter([$productId]))],
            'cover' => $images,
            'og_image' => $images,
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->input('status') === Product::STATUS_PUBLISHED && blank($this->input('gumroad_url'))) {
                    $validator->errors()->add('gumroad_url', 'A Gumroad product URL is required before a product can be published, so customers can buy it.');
                }
            },
        ];
    }

    /**
     * Attributes ready for Product::fill().
     */
    public function productAttributes(?Product $product = null): array
    {
        $data = $this->safe()->except(['price', 'sale_price', 'categories', 'tags', 'related', 'cover', 'og_image', ...Product::LIST_FIELDS]);

        foreach (Product::LIST_FIELDS as $field) {
            $data[$field] = $this->lines($this->input($field));
        }

        $data['price_cents'] = Money::toCents($this->input('price')) ?? 0;
        $data['sale_price_cents'] = Money::toCents($this->input('sale_price'));
        $data['sort_order'] = (int) $this->input('sort_order', 0);
        $data['slug'] = $this->input('slug') ?: Product::uniqueSlug($this->input('name'), $product?->id);
        $data['faqs'] = array_map(fn ($faq) => ['question' => trim($faq['question']), 'answer' => trim($faq['answer'])], $this->input('faqs', []));

        [$data['status'], $data['published_at']] = Product::resolvePublication($data['status'], $this->input('published_at'), $product?->published_at);

        return $data;
    }

    /**
     * @return array<int, string>
     */
    private function lines(?string $value): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $value))
            ->map(fn ($line) => trim(ltrim(trim($line), '-*• ')))
            ->filter()
            ->values()
            ->all();
    }
}
