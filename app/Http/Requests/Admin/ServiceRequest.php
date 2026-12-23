<?php

namespace App\Http\Requests\Admin;

use App\Models\Service;
use App\Support\CatalogMedia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $service = $this->route('service');

        return [
            ...CatalogMedia::rules(),
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('services', 'slug')->ignore($service)],
            'summary' => ['required', 'string', 'max:280'],
            'body' => ['required', 'string', 'max:20000'],
            'features' => ['nullable', 'string', 'max:5000'],
            'pricing_note' => ['required', 'string', 'max:2000'],
            'faq_q' => ['nullable', 'array'],
            'faq_q.*' => ['nullable', 'string', 'max:200'],
            'faq_a' => ['nullable', 'array'],
            'faq_a.*' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ];
    }

    public function payload(): array
    {
        $slug = Str::slug((string) ($this->input('slug') ?: $this->input('name')));
        $base = $slug ?: 'service';
        $slug = $base;
        $i = 2;
        while (Service::where('slug', $slug)->when($this->route('service'), fn ($q, $service) => $q->whereKeyNot($service->id))->exists()) {
            $slug = $base . '-' . $i++;
        }

        $faqs = [];
        foreach ($this->input('faq_q', []) as $i => $question) {
            $question = trim((string) $question);
            $answer = trim((string) ($this->input('faq_a')[$i] ?? ''));
            if ($question !== '' && $answer !== '') {
                $faqs[] = ['q' => $question, 'a' => $answer];
            }
        }

        return [
            'service_category_id' => $this->integer('service_category_id'),
            'name' => $this->input('name'),
            'slug' => $slug,
            'summary' => $this->input('summary'),
            'body' => $this->input('body'),
            'features' => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->input('features'))))),
            'pricing_note' => $this->input('pricing_note'),
            'faqs' => $faqs,
            'is_published' => $this->boolean('is_published'),
            'sort_order' => (int) $this->input('sort_order', 0),
            'seo_title' => $this->input('seo_title'),
            'seo_description' => $this->input('seo_description'),
        ];
    }
}
