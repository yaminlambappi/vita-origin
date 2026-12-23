<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Support\CatalogMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(Service::query()->with('category:id,name'))
                ->addColumn('service', fn (Service $service) => '<a href="' . route('services.edit', $service) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($service->name) . '</a><div class="text-muted fs-7">' . e($service->category?->name) . '</div>')
                ->addColumn('status', fn (Service $service) => $service->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Draft</span>')
                ->addColumn('action', fn (Service $service) => '<a href="' . route('services.edit', $service) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('service', fn ($query, $keyword) => $query->where('name', 'like', "%{$keyword}%"))
                ->orderColumn('service', 'name $1')
                ->rawColumns(['service', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.services.index');
    }

    public function create()
    {
        return view('agency.admin.services.form', [
            'service' => new Service(['is_published' => true, 'features' => [], 'faqs' => [], 'pricing_note' => 'Each engagement is scoped and quoted in writing.']),
            'categories' => ServiceCategory::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {

        return $this->save($request, new Service);
    }

    public function edit(Service $service)
    {
        return view('agency.admin.services.form', [
            'service' => $service,
            'categories' => ServiceCategory::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {

        return $this->save($request, $service);
    }

    public function destroy(Service $service): RedirectResponse
    {
        $items = DB::transaction(function () use ($service) {
            $record = Service::query()->lockForUpdate()->findOrFail($service->id);
            $record->delete();

            return $record->mediaItems();
        });
        CatalogMedia::deleteRemoved($items, []);
        flash()->success('Service deleted.');

        return redirect()->route('services.index');
    }

    private function save(ServiceRequest $request, Service $service): RedirectResponse
    {
        $data = $request->validated();
        $file = $data['image'] ?? null;
        $uploads = CatalogMedia::store([...($file ? [$file] : []), ...($data['media_files'] ?? [])], 'services');
        $creating = ! $service->exists;

        try {
            [$service, $previous, $items] = DB::transaction(function () use ($request, $service, $data, $file, $uploads) {
                if ($service->exists) {
                    $service = Service::query()->lockForUpdate()->findOrFail($service->id);
                }
                $previous = $service->mediaItems();
                $items = CatalogMedia::updateItems($previous, $data, $uploads, $file !== null);
                $image = collect($items)->first(fn (array $item) => ! CatalogMedia::isVideo($item));

                $service->fill($request->payload() + ['media_gallery' => $items, 'image_path' => $image['path'] ?? null])->save();

                return [$service, $previous, $items];
            });
        } catch (Throwable $exception) {
            CatalogMedia::deleteRemoved($uploads, []);
            throw $exception;
        }
        CatalogMedia::deleteRemoved($previous, $items);
        flash()->success($creating ? 'Service created.' : 'Service updated.');

        return redirect()->route('services.edit', $service);
    }
}
