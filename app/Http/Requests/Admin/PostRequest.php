<?php

namespace App\Http\Requests\Admin;

use App\Models\Post;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => $this->filled('slug') ? Str::slug($this->input('slug')) : null]);
    }

    public function rules(): array
    {
        $post = $this->route('post');
        $id = $post instanceof Post ? $post->id : null;

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'alpha_dash', Rule::unique('posts', 'slug')->ignore($id)],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string', 'max:200000'],
            'status' => ['required', Rule::in(array_keys(Post::statuses()))],
            'published_at' => ['nullable', 'date', Rule::requiredIf($this->input('status') === Post::STATUS_SCHEDULED)],
            'meta_title' => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ];
    }

    public function postAttributes(?Post $post = null): array
    {
        $data = $this->safe()->except(['cover']);
        $data['slug'] = $data['slug'] ?: Post::uniqueSlug($data['title'], $post?->id);
        [$data['status'], $data['published_at']] = Post::resolvePublication($data['status'], $this->input('published_at'), $post?->published_at);

        return $data;
    }
}
