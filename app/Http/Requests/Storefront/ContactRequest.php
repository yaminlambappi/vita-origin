<?php

namespace App\Http\Requests\Storefront;

use App\Models\ContactEnquiry;
use App\Models\ProjectLead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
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
            'type' => ['required', Rule::in(array_keys(ContactEnquiry::TYPES))],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'order_reference' => ['nullable', 'string', 'max:60'],
            'service_name' => ['nullable', 'string', 'max:180'],
            'budget' => ['nullable', Rule::in(array_keys(ProjectLead::BUDGETS))],
            'source_page' => ['nullable', 'string', 'max:300'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
            // Spam traps: a hidden field humans leave empty, and an encrypted render timestamp.
            'website' => ['nullable', 'string', 'max:0'],
            'form_token' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return ['website.max' => 'Your message could not be sent.', 'form_token.required' => 'Please reload the page and try again.'];
    }

    /**
     * True when the form was submitted implausibly fast or the token was tampered with.
     */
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
        return preg_match_all('#https?://#i', (string) $this->input('message')) > 3;
    }
}
