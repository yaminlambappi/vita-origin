<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Support\CatalogMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ServiceCategoryController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(ServiceCategory::query()->withCount('services'))
                ->addColumn('category', fn (ServiceCategory $category) => '<a href="' . route('service-categories.edit', $category) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($category->name) . '</a>')
                ->addColumn('services_count', fn (ServiceCategory $category) => (string) $category->services_count)
                ->addColumn('status', fn (ServiceCategory $category) => $category->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Draft</span>')
                ->addColumn('action', fn (ServiceCategory $category) => '<a href="' . route('service-categories.edit', $category) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('category', fn ($query, $keyword) => $query->where('name', 'like', "%{$keyword}%"))
                ->orderColumn('category', 'name $1')
                ->rawColumns(['category', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.categories.index');
    }

    public function create()
    {
        return view('agency.admin.categories.form', ['category' => new ServiceCategory(['is_published' => true])]);
    }

    public function edit(ServiceCategory $service_category)
    {
        return view('agency.admin.categories.form', ['category' => $service_category]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        ServiceCategory::create($data + [
            'slug' => $this->slug($data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ]);
        flash()->success('Category created.');

        return back();
    }

    public function update(Request $request, ServiceCategory $service_category): RedirectResponse
    {
        $request->merge([
            'slug' => Str::slug((string) ($request->input('slug') ?: $request->input('name'))),
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('service_categories', 'slug')->ignore($service_category)],
        ]);
        $service_category->update($data + ['is_published' => $request->boolean('is_published'), 'sort_order' => (int) ($data['sort_order'] ?? 0)]);
        flash()->success('Category updated.');

        return back();
    }

    public function destroy(ServiceCategory $service_category): RedirectResponse
    {
        $items = DB::transaction(function () use ($service_category) {
            $category = ServiceCategory::query()->lockForUpdate()->findOrFail($service_category->id);
            $media = $category->services()->lockForUpdate()->get()->flatMap(fn (Service $service) => $service->mediaItems())->all();
            $category->delete();

            return $media;
        });
        CatalogMedia::deleteRemoved($items, []);
        flash()->success('Category deleted.');

        return back();
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (ServiceCategory::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
