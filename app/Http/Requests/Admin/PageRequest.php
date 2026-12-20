<?php

namespace App\Http\Requests\Admin;

use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_published' => $this->boolean('is_published'),
            'slug' => $this->filled('slug') ? Str::slug($this->input('slug')) : null,
        ]);
    }

    public function rules(): array
    {
        $page = $this->route('page');

        return [
            'title' => ['required', 'string', 'max:180'],
            'slug' => [
                'nullable', 'string', 'max:180', 'alpha_dash',
                Rule::unique('pages', 'slug')->ignore($page instanceof Page ? $page->id : null),
                Rule::notIn(['products', 'bundles', 'categories', 'tags', 'collections', 'blog', 'faq', 'contact', 'account', 'checkout', 'admin', 'login', 'webhooks', 'newsletter', 'thank-you', 'sitemap.xml', 'robots.txt']),
            ],
            'summary' => ['nullable', 'string', 'max:320'],
            'body' => ['nullable', 'string', 'max:200000'],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'is_published' => ['boolean'],
            'footer_group' => ['nullable', Rule::in(array_keys(Page::FOOTER_GROUPS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }
}
