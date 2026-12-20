<?php

namespace App\Http\Requests\Admin;

use App\Models\ContactEnquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->routeIs('enquiries.reply')) {
            return [
                'body' => ['required', 'string', 'max:20000'],
                'status' => ['nullable', Rule::in(array_keys(ContactEnquiry::STATUSES))],
            ];
        }

        return ['status' => ['required', Rule::in(array_keys(ContactEnquiry::STATUSES))]];
    }
}
