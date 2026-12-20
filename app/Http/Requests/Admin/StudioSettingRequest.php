<?php

namespace App\Http\Requests\Admin;

use App\Models\StudioSetting;
use App\Services\Content\StorefrontContent;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudioSettingRequest extends FormRequest
{
    private const VISIBILITY_FIELDS = ['show_services', 'show_projects', 'show_skills', 'show_founder', 'show_insights', 'show_products', 'show_testimonials'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $copyFields = array_keys(StorefrontContent::launchDefaults()['studio']['page_copy']);
        $url = function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || ! preg_match('~\A(?:/(?!/)|https?://)[^\s\\\\]*\z~i', $value)
                || (! str_starts_with($value, '/') && ! filter_var($value, FILTER_VALIDATE_URL))) {
                $fail('Enter a site path starting with / or an HTTP(S) URL.');
            }
        };

        $rules = [
            'assistant_knowledge' => ['sometimes', 'array:' . implode(',', array_keys(StudioSetting::KNOWLEDGE_FIELDS))],
            'assistant_knowledge.*' => ['nullable', 'string', 'max:6000'],
            'page_copy' => ['sometimes', 'array:' . implode(',', $copyFields)],
            'page_copy_uploads' => ['sometimes', 'array:' . implode(',', StudioSetting::PAGE_COPY_IMAGE_FIELDS)],
            'page_sections_present' => ['sometimes', 'boolean'],
            'page_sections' => ['sometimes', 'array:' . implode(',', array_keys(StudioSetting::SECTION_FIELDS))],
            'page_section_uploads' => ['sometimes', 'array:' . implode(',', array_keys(StudioSetting::SECTION_IMAGE_FIELDS))],
            'founding_spots_remaining' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:255'],
            'hero_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:36864'],
            'reset_hero_video' => ['sometimes', 'boolean'],
            'hero_eyebrow' => ['required', 'string', 'max:120'],
            'hero_title' => ['required', 'string', 'max:180'],
            'hero_body' => ['nullable', 'string', 'max:2000'],
            'intro' => ['nullable', 'string', 'max:3000'],
            'why_title' => ['nullable', 'array'],
            'why_title.*' => ['nullable', 'string', 'max:120'],
            'why_body' => ['nullable', 'array'],
            'why_body.*' => ['nullable', 'string', 'max:500'],
            'process_title' => ['nullable', 'array'],
            'process_title.*' => ['nullable', 'string', 'max:120'],
            'process_body' => ['nullable', 'array'],
            'process_body.*' => ['nullable', 'string', 'max:500'],
            'process_timeframe' => ['nullable', 'array'],
            'process_timeframe.*' => ['nullable', 'string', 'max:150'],
            'cta_title' => ['required', 'string', 'max:180'],
            'cta_body' => ['nullable', 'string', 'max:1000'],
            'cta_label' => ['required', 'string', 'max:80'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'visibility_present' => ['sometimes', 'boolean'],
        ];

        foreach (self::VISIBILITY_FIELDS as $field) {
            $rules[$field] = ['sometimes', 'boolean'];
        }

        $urlFields = ['studio_film_url', 'studio_film_poster', 'services_directory_image'];
        foreach ($copyFields as $key) {
            $fieldRules = ['sometimes', 'nullable', 'string', 'max:1500'];
            $rules['page_copy.' . $key] = in_array($key, $urlFields, true) ? [...$fieldRules, $url] : $fieldRules;
        }
        foreach (StudioSetting::PAGE_COPY_IMAGE_FIELDS as $field) {
            $rules['page_copy_uploads.' . $field] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];
        }
        foreach (StudioSetting::SECTION_IMAGE_FIELDS as $section => $fields) {
            $rules['page_section_uploads.' . $section] = ['sometimes', 'array'];
            $rules['page_section_uploads.' . $section . '.*'] = ['array:' . implode(',', $fields)];
            foreach ($fields as $field) {
                $rules['page_section_uploads.' . $section . '.*.' . $field] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'];
            }
        }

        foreach (StudioSetting::SECTION_FIELDS as $section => $fields) {
            $path = 'page_sections.' . $section;
            $rules[$path] = ['sometimes', 'array', 'max:30'];
            $rules[$path . '.*'] = ['array:' . implode(',', $fields)];
            foreach ($fields as $field) {
                $imageField = in_array($field, StudioSetting::SECTION_IMAGE_FIELDS[$section] ?? [], true);
                $optional = $imageField || in_array($field, ['caption', 'captions', 'offer'], true)
                    || ($section === 'fan' && $field === 'url')
                    || ($section === 'start_here' && $field === 'image');
                $fieldRules = [$optional ? 'nullable' : 'required', 'string', 'max:1500'];
                if ($imageField) {
                    $fieldRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($url): void {
                        if (filled($value) && $value !== '@studio-film') {
                            $url($attribute, $value, $fail);
                        }
                    };
                } elseif (in_array($field, ['url', 'video', 'poster', 'captions'], true)) {
                    $fieldRules[] = $url;
                } elseif ($field === 'orientation') {
                    $fieldRules[] = Rule::in(['landscape', 'portrait']);
                } elseif ($field === 'offer') {
                    $fieldRules[] = 'alpha_dash:ascii';
                }
                $rules[$path . '.*.' . $field] = $fieldRules;
            }
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $sections = $this->input('page_sections', []);
            if (! is_array($sections)) {
                return;
            }

            foreach (StudioSetting::SECTION_IMAGE_FIELDS as $section => $fields) {
                $items = $sections[$section] ?? [];
                if (! is_array($items)) {
                    continue;
                }

                foreach ($items as $index => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    foreach ($fields as $field) {
                        $optional = $section === 'start_here' && $field === 'image';
                        if (! $optional && blank($item[$field] ?? null)
                            && ! $this->hasFile("page_section_uploads.{$section}.{$index}.{$field}")) {
                            $validator->errors()->add(
                                "page_sections.{$section}.{$index}.{$field}",
                                'Upload an image for this item.',
                            );
                        }
                    }
                }
            }
        });
    }

    public function payload(): array
    {
        $pairs = function (string $titles, string $bodies, ?string $timeframes = null): array {
            $items = [];
            foreach ($this->input($titles, []) as $i => $title) {
                $title = trim((string) $title);
                $body = trim((string) ($this->input($bodies)[$i] ?? ''));
                if ($title !== '' && $body !== '') {
                    $item = ['title' => $title, 'body' => $body];
                    if ($timeframes && filled($this->input($timeframes)[$i] ?? null)) {
                        $item['timeframe'] = $this->input($timeframes)[$i];
                    }
                    $items[] = $item;
                }
            }

            return $items;
        };

        $optional = $this->safe()->only(['page_copy', 'page_sections', 'assistant_knowledge', 'founding_spots_remaining', 'seo_title', 'seo_description', ...self::VISIBILITY_FIELDS]);
        if ($this->boolean('visibility_present')) {
            $optional += array_fill_keys(self::VISIBILITY_FIELDS, false);
        }
        if (isset($optional['page_sections']) || $this->boolean('page_sections_present')) {
            $sections = array_map('array_values', $optional['page_sections'] ?? []);
            $optional['page_sections'] = $this->boolean('page_sections_present')
                ? $sections + array_fill_keys(array_keys(StudioSetting::SECTION_FIELDS), [])
                : $sections;
        }

        if ($this->exists('why_title')) {
            $optional['why_items'] = $pairs('why_title', 'why_body');
        }
        if ($this->exists('process_title')) {
            $optional['process_steps'] = $pairs('process_title', 'process_body', 'process_timeframe');
        }

        return [
            ...$optional,
            'hero_eyebrow' => $this->input('hero_eyebrow'),
            'hero_title' => $this->input('hero_title'),
            'hero_body' => $this->input('hero_body') ?? '',
            'intro' => $this->input('intro') ?? '',
            'cta_title' => $this->input('cta_title'),
            'cta_body' => $this->input('cta_body') ?? '',
            'cta_label' => $this->input('cta_label'),
        ];
    }
}
