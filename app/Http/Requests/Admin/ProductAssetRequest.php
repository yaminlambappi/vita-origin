<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductAsset;
use App\Services\Commerce\ProductAssetService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof \App\Models\Product ? $product->id : null;
        $creating = $this->isMethod('post');

        return [
            'file' => [
                $creating ? 'required' : 'nullable',
                'file',
                'extensions:' . implode(',', ProductAssetService::ALLOWED_EXTENSIONS),
                'max:' . ProductAssetService::MAX_UPLOAD_KB,
            ],
            'type' => ['required', Rule::in(array_keys(ProductAsset::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'product_version_id' => ['nullable', 'integer', Rule::exists('product_versions', 'id')->where('product_id', $productId)],
            'is_active' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $file = $this->file('file');
                if (! $file) {
                    return;
                }

                $mime = strtolower((string) $file->getMimeType());
                if (in_array($mime, ProductAssetService::BLOCKED_MIME_TYPES, true) || str_contains($mime, 'executable')) {
                    $validator->errors()->add('file', 'This file type is not allowed. Upload archives, documents or design files only.');
                }

                if (strtolower($file->getClientOriginalExtension()) === 'zip' && ! in_array($mime, ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'], true)) {
                    $validator->errors()->add('file', 'The ZIP file appears to be corrupt or is not a ZIP archive.');
                }

                if (strtolower($file->getClientOriginalExtension()) === 'pdf' && $mime !== 'application/pdf') {
                    $validator->errors()->add('file', 'The PDF file is not a valid PDF document.');
                }
            },
        ];
    }
}
