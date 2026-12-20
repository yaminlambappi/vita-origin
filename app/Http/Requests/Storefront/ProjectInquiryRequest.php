<?php

namespace App\Http\Requests\Storefront;

use App\Models\ProjectLead;
use App\Support\OfferCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:180'],
            'source_page' => ['nullable', 'string', 'max:300'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'budget' => ['nullable', Rule::in(array_keys(ProjectLead::BUDGETS))],
            'timeline' => ['nullable', Rule::in(array_keys(ProjectLead::TIMELINES))],
            'offer' => ['nullable', 'string', Rule::in(array_keys(OfferCatalog::packages()))],
            'deadline' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reference_url' => ['nullable', 'string', 'url:http,https', 'max:2048'],
            'website' => ['nullable', 'string', 'max:0'],
            'form_token' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ['website.max' => 'Your inquiry could not be sent.', 'form_token.required' => 'Please reload the page and try again.'];
    }

    public function looksAutomated(): bool
    {
        try {
            $renderedAt = (int) decrypt($this->input('form_token'));
        } catch (\Throwable) {
            return true;
        }

        $elapsed = time() - $renderedAt;

        return $elapsed < 3 || $elapsed > 86400;
    }

    public function looksLikeSpam(): bool
    {
        return preg_match_all('#https?://#i', (string) $this->input('description')) > 3;
    }
}
