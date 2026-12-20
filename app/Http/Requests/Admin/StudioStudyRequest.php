<?php

namespace App\Http\Requests\Admin;

use App\Models\StudioStudy;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudioStudyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required_if:image_source,image', 'nullable', 'string', 'max:1500'],
            'caption' => ['nullable', 'string', 'max:1500'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'image_source' => ['required', Rule::in(array_keys(StudioStudy::SOURCES))],
            'image' => ['exclude_unless:image_source,image', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:8192'],
            'image_url' => [
                'exclude_unless:image_source,image', 'nullable', 'string', 'max:1500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! preg_match('~\A(?:/(?!/)|https?://)[^\s\\\\]*\z~i', $value)
                        || (! str_starts_with($value, '/') && ! filter_var($value, FILTER_VALIDATE_URL))) {
                        $fail('Enter a site path starting with / or an HTTP(S) URL.');
                    }
                },
            ],
            'sort_order' => ['required', 'integer', 'between:0,100000'],
            'is_published' => ['sometimes', 'boolean'],
        ];
    }
}
