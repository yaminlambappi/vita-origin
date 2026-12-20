<?php

namespace App\Http\Requests\Admin;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->routeIs('customer-notes.store')) {
            return ['body' => ['required', 'string', 'max:5000']];
        }

        return [
            'name' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in([Customer::STATUS_ACTIVE, Customer::STATUS_BLOCKED])],
        ];
    }
}
