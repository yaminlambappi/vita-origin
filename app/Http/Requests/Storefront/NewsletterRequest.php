<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class NewsletterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:190'],
            'source' => ['nullable', 'string', 'max:60'],
            'website' => ['nullable', 'max:0'],
        ];
    }

    protected function getRedirectUrl(): string
    {
        return url()->previous() . '#newsletter';
    }
}
