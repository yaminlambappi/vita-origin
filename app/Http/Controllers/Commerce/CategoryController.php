<?php

namespace App\Http\Controllers\Commerce;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::query()->with(['parent:id,name', 'media'])->withCount('products')->ordered()->get();

        return view('commerce.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('commerce.categories.form', [
            'category' => new Category(['is_active' => true]),
            'parents' => Category::ordered()->get(['id', 'name']),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $category = Category::create($request->categoryAttributes());
        $this->saveImage($category, $request);

        flash()->success('Category created.');

        return redirect()->route('categories.index');
    }

    public function edit(Category $category)
    {
        return view('commerce.categories.form', [
            'category' => $category,
            'parents' => Category::ordered()->whereNotIn('id', $category->descendantIds())->get(['id', 'name']),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->categoryAttributes($category));

        if ($request->boolean('remove_image')) {
            $category->clearMediaCollection('image');
        }
        $this->saveImage($category, $request);

        flash()->success('Category updated.');

        return redirect()->route('categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();
        flash()->success('Category deleted. Subcategories moved to the top level; products were kept.');

        return redirect()->route('categories.index');
    }

    private function saveImage(Category $category, CategoryRequest $request): void
    {
        if ($request->hasFile('image')) {
            $category->addMediaFromRequest('image')
                ->usingFileName(Str::random(24) . '.' . strtolower($request->file('image')->getClientOriginalExtension()))
                ->toMediaCollection('image');
        }
    }
}
