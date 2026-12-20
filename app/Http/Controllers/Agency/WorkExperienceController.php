<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\WorkExperience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class WorkExperienceController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(WorkExperience::query())
                ->addColumn('role', fn (WorkExperience $item) => '<a href="' . route('work-experiences.edit', $item) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($item->position) . '</a><div class="text-muted fs-7">' . e($item->company) . '</div>')
                ->addColumn('period', fn (WorkExperience $item) => e($item->period()))
                ->addColumn('status', fn (WorkExperience $item) => $item->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Draft</span>')
                ->addColumn('action', fn (WorkExperience $item) => '<a href="' . route('work-experiences.edit', $item) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('role', fn ($query, $keyword) => $query->where(fn ($q) => $q->where('position', 'like', "%{$keyword}%")->orWhere('company', 'like', "%{$keyword}%")))
                ->orderColumn('role', 'position $1')
                ->rawColumns(['role', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.experience.index');
    }

    public function create()
    {
        return view('agency.admin.experience.form', ['item' => new WorkExperience(['employment_type' => 'full_time', 'is_published' => false, 'technologies' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        WorkExperience::create($this->data($request));
        flash()->success('Experience added.');

        return redirect()->route('work-experiences.index');
    }

    public function edit(WorkExperience $work_experience)
    {
        return view('agency.admin.experience.form', ['item' => $work_experience]);
    }

    public function update(Request $request, WorkExperience $work_experience): RedirectResponse
    {
        $work_experience->update($this->data($request));
        flash()->success('Experience updated.');

        return back();
    }

    public function destroy(WorkExperience $work_experience): RedirectResponse
    {
        $work_experience->delete();
        flash()->success('Experience deleted.');

        return redirect()->route('work-experiences.index');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'company' => ['required', 'string', 'max:160'],
            'position' => ['required', 'string', 'max:160'],
            'employment_type' => ['required', Rule::in(array_keys(WorkExperience::TYPES))],
            'started_on' => ['required', 'date'],
            'ended_on' => ['nullable', 'date', 'after_or_equal:started_on'],
            'responsibilities' => ['nullable', 'string', 'max:8000'],
            'technologies' => ['nullable', 'string', 'max:500'],
            'achievements' => ['nullable', 'string', 'max:8000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);
        $current = $request->boolean('is_current');

        return [
            'company' => $data['company'],
            'position' => $data['position'],
            'employment_type' => $data['employment_type'],
            'started_on' => $data['started_on'],
            'ended_on' => $current ? null : ($data['ended_on'] ?? null),
            'is_current' => $current,
            'responsibilities' => $data['responsibilities'] ?? null,
            'technologies' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['technologies'] ?? ''))))),
            'achievements' => $data['achievements'] ?? null,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_published' => $request->boolean('is_published'),
        ];
    }
}
