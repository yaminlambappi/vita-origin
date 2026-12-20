<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudioStudyRequest;
use App\Models\PortfolioProfile;
use App\Models\StudioSetting;
use App\Models\StudioStudy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class StudioStudyController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $studioCopy = StudioSetting::publicCopy();
            $profile = PortfolioProfile::query()->where('is_published', true)->first();

            return DataTables::eloquent(StudioStudy::query())
                ->addColumn('study', fn (StudioStudy $study) => view('agency.admin.studies.label', [
                    'study' => $study, 'studioCopy' => $studioCopy, 'profile' => $profile,
                ])->render())
                ->addColumn('status', fn (StudioStudy $study) => $study->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Draft</span>')
                ->addColumn('action', fn (StudioStudy $study) => '<a class="btn btn-light-primary btn-sm" href="' . e(route('studio-studies.edit', $study)) . '">Edit</a>')
                ->filterColumn('study', fn ($query, $keyword) => $query->where(fn ($matches) => $matches
                    ->whereLike('title', '%' . $keyword . '%')->orWhereLike('caption', '%' . $keyword . '%')))
                ->orderColumn('study', 'title $1')
                ->orderColumn('sort_order', 'sort_order $1, id $1')
                ->rawColumns(['study', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.studies.index');
    }

    public function create(): View
    {
        return $this->form(new StudioStudy([
            'image_source' => 'image',
            'sort_order' => min(100000, (StudioStudy::query()->max('sort_order') ?? -1) + 1),
            'is_published' => false,
        ]));
    }

    public function store(StudioStudyRequest $request): RedirectResponse
    {
        return $this->save($request, new StudioStudy);
    }

    public function edit(StudioStudy $studio_study): View
    {
        return $this->form($studio_study);
    }

    public function update(StudioStudyRequest $request, StudioStudy $studio_study): RedirectResponse
    {
        return $this->save($request, $studio_study);
    }

    public function destroy(StudioStudy $studio_study): RedirectResponse
    {
        $previous = DB::transaction(function () use ($studio_study) {
            $study = StudioStudy::query()->lockForUpdate()->findOrFail($studio_study->id);
            $study->delete();

            return $study->image_path;
        });
        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return redirect()->route('studio-studies.index')->with('status', 'Study deleted.');
    }

    private function form(StudioStudy $study): View
    {
        return view('agency.admin.studies.form', [
            'study' => $study,
            'sources' => StudioStudy::SOURCES,
            'preview' => $study->imageUrl(StudioSetting::publicCopy(), PortfolioProfile::query()->where('is_published', true)->first()),
        ]);
    }

    private function save(StudioStudyRequest $request, StudioStudy $study): RedirectResponse
    {
        $data = $request->validated();
        $file = $data['image'] ?? null;
        $upload = $file?->store('studio-studies', 'public');
        if ($file && ! $upload) {
            throw ValidationException::withMessages(['image' => 'The image could not be saved. Please try again.']);
        }

        try {
            [$saved, $previous] = DB::transaction(function () use ($study, $data, $upload, $request): array {
                if ($study->exists) {
                    $study = StudioStudy::query()->lockForUpdate()->findOrFail($study->id);
                }
                $previous = $study->image_path;
                $study->fill(Arr::except($data, ['image', 'image_url']));
                $study->is_published = $request->boolean('is_published');

                if ($study->image_source === 'image') {
                    $url = array_key_exists('image_url', $data) ? $data['image_url'] : $study->image_url;
                    $study->image_path = $upload ?? ($url ? null : $previous);
                    $study->image_url = $study->image_path ? null : $url;
                    if (! $study->image_path && ! $study->image_url) {
                        throw ValidationException::withMessages(['image' => 'Upload an image or enter an image URL.']);
                    }
                } else {
                    $study->image_path = null;
                    $study->image_url = null;
                }

                $study->save();

                return [$study, $previous];
            });
        } catch (Throwable $exception) {
            if ($upload) {
                Storage::disk('public')->delete($upload);
            }
            throw $exception;
        }

        if ($previous && $previous !== $saved->image_path) {
            Storage::disk('public')->delete($previous);
        }

        return redirect()->route('studio-studies.edit', $saved)->with('status', 'Study saved.');
    }
}
