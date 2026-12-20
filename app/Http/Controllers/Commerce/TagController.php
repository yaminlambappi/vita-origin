<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TagRequest;
use App\Models\Tag;
use Illuminate\Http\RedirectResponse;

class TagController extends Controller
{
    public function index()
    {
        $tags = Tag::query()->withCount('products')->orderBy('name')->get();

        return view('commerce.tags.index', compact('tags'));
    }

    public function store(TagRequest $request): RedirectResponse
    {
        Tag::create($request->validated());
        flash()->success('Tag created.');

        return redirect()->route('tags.index');
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        $tag->update($request->validated());
        flash()->success('Tag updated.');

        return redirect()->route('tags.index');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $tag->delete();
        flash()->success('Tag deleted.');

        return redirect()->route('tags.index');
    }
}
