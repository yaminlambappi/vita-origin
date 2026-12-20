<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use Illuminate\Http\RedirectResponse;

class PageController extends Controller
{
    public function index()
    {
        return view('content.pages.index', ['pages' => Page::query()->orderBy('footer_group')->orderBy('sort_order')->orderBy('title')->get()]);
    }

    public function create()
    {
        return view('content.pages.form', ['page' => new Page]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        Page::create($this->attributes($request));
        flash()->success('Page created.');

        return redirect()->route('pages.index');
    }

    public function edit(Page $page)
    {
        return view('content.pages.form', compact('page'));
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $page->update($this->attributes($request, $page));
        flash()->success('Page updated.');

        return redirect()->route('pages.index');
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();
        flash()->success('Page deleted.');

        return redirect()->route('pages.index');
    }

    private function attributes(PageRequest $request, ?Page $page = null): array
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?: Page::uniqueSlug($data['title'], $page?->id);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
