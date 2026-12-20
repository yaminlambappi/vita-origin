<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Education;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class EducationController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(Education::query())
                ->addColumn('education', fn (Education $item) => '<a href="' . route('educations.edit', $item) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($item->degree) . '</a><div class="text-muted fs-7">' . e($item->institution) . '</div>')
                ->editColumn('period', fn (Education $item) => e($item->period ?: '—'))
                ->addColumn('status', fn (Education $item) => $item->is_published ? '<span class="badge badge-light-success">Published</span>' : '<span class="badge badge-light-secondary">Draft</span>')
                ->addColumn('action', fn (Education $item) => '<a href="' . route('educations.edit', $item) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('education', fn ($query, $keyword) => $query->where(fn ($q) => $q->where('degree', 'like', "%{$keyword}%")->orWhere('institution', 'like', "%{$keyword}%")))
                ->orderColumn('education', 'degree $1')
                ->rawColumns(['education', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.education.index');
    }

    public function create()
    {
        return view('agency.admin.education.form', ['item' => new Education(['is_published' => false])]);
    }

    public function edit(Education $education)
    {
        return view('agency.admin.education.form', ['item' => $education]);
    }

    public function store(Request $request): RedirectResponse
    {
        Education::create($this->data($request));
        flash()->success('Education added.');

        return back();
    }

    public function update(Request $request, Education $education): RedirectResponse
    {
        $education->update($this->data($request));
        flash()->success('Education updated.');

        return back();
    }

    public function destroy(Education $education): RedirectResponse
    {
        $education->delete();
        flash()->success('Education deleted.');

        return back();
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'degree' => ['required', 'string', 'max:180'],
            'institution' => ['required', 'string', 'max:180'],
            'period' => ['nullable', 'string', 'max:80'],
            'details' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return $data + ['sort_order' => (int) ($data['sort_order'] ?? 0), 'is_published' => $request->boolean('is_published')];
    }
}
