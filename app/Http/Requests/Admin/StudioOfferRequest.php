<?php

namespace App\Http\Requests\Admin;

use App\Models\StudioOffer;
use App\Support\CatalogMedia;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudioOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // An empty repeater submits no inputs. Only clear packages on explicit removal.
        if ($this->boolean('clear_packages') && $this->missing('tiers')) {
            $this->merge(['tiers' => []]);
        }
    }

    public function messages(): array
    {
        return [
            'tiers.required' => 'Add at least one package to publish this offer.',
            'tiers.present' => 'The package list is missing. Reload the offer and try again.',
        ];
    }

    public function rules(): array
    {
        $offer = $this->route('offer');

        return [
            ...CatalogMedia::rules(),
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')],
            'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:150', Rule::unique('studio_offers')->ignore($offer?->id), ...($offer ? [Rule::in([$offer->slug])] : [])],
            'title' => 'required|string|max:160',
            'summary' => 'required|string|max:1200',
            'audience' => 'required|string|max:700',
            'exclusions' => 'required|string|max:1000',
            'features' => 'required|string|max:4000',
            'steps' => 'required|array|min:1|max:12',
            'steps.*.title' => 'required|string|max:120',
            'steps.*.body' => 'required|string|max:700',
            'steps.*.timeframe' => 'nullable|string|max:150',
            'outcome' => 'nullable|string|max:1000',
            'chat_examples' => 'nullable|array|max:6',
            'chat_examples.*.q' => 'required|string|max:160',
            'chat_examples.*.a' => 'required|string|max:500',
            'faqs' => 'nullable|array|max:20',
            'faqs.*.q' => 'required|string|max:200',
            'faqs.*.a' => 'required|string|max:1000',
            'tiers' => [$this->boolean('is_published') ? 'required' : 'present', 'array', 'max:20'],
            'tiers.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('offer_tiers', 'id')->where('studio_offer_id', $offer?->id)],
            'tiers.*.name' => 'required|string|max:150',
            'tiers.*.format' => 'nullable|string|max:60',
            'tiers.*.summary' => 'required|string|max:500',
            'tiers.*.price' => 'required|integer|min:0|max:99999999',
            'tiers.*.monthly' => 'nullable|integer|min:0|max:99999999',
            'tiers.*.monthly_details' => 'nullable|string|max:700',
            'tiers.*.delivery' => 'required|string|max:150',
            'tiers.*.from' => 'sometimes|boolean',
            'demo_category' => ['required', 'string', 'max:100'],
            'artwork' => ['required', Rule::in(array_keys(StudioOffer::ARTWORK))],
            'email_subject' => ['nullable', 'string', 'max:180'],
            'email_preview' => ['nullable', 'string', 'max:250'],
            'email_body' => ['nullable', 'string', 'max:5000'],
            'campaign_cta_label' => ['nullable', 'string', 'max:80'],
            'campaign_utm' => ['nullable', 'string', 'max:120'],
            'media' => 'nullable|file|mimes:jpeg,png,webp,mp4,webm|max:102400',
            'media_alt' => 'nullable|string|max:250',
            'show_in_gallery' => 'sometimes|boolean',
            'clip_duration' => 'nullable|required_if:show_in_gallery,1|string|max:30',
            'orientation' => ['sometimes', Rule::in(['portrait', 'landscape'])],
            'remove_media' => 'sometimes|boolean',
            'is_published' => 'sometimes|boolean',
            'sort_order' => 'required|integer|min:0|max:10000',
        ];
    }
}
