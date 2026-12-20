<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\PortfolioSkill;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PortfolioSkillController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(PortfolioSkill::query())
                ->addColumn('skill', fn (PortfolioSkill $skill) => '<a href="' . route('portfolio-skills.edit', $skill) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($skill->name) . '</a><div class="text-muted fs-7">' . e($skill->category) . '</div>')
                ->editColumn('proficiency_label', fn (PortfolioSkill $skill) => e($skill->proficiency_label ?: '—'))
                ->addColumn('status', fn (PortfolioSkill $skill) => $skill->is_visible ? '<span class="badge badge-light-success">Visible</span>' : '<span class="badge badge-light-secondary">Hidden</span>')
                ->addColumn('action', fn (PortfolioSkill $skill) => '<a href="' . route('portfolio-skills.edit', $skill) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->filterColumn('skill', fn ($query, $keyword) => $query->where(fn ($q) => $q->where('name', 'like', "%{$keyword}%")->orWhere('category', 'like', "%{$keyword}%")))
                ->orderColumn('skill', 'name $1')
                ->rawColumns(['skill', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.skills.index');
    }

    public function create()
    {
        return view('agency.admin.skills.form', ['skill' => new PortfolioSkill(['is_visible' => true, 'proficiency_label' => 'In active use'])]);
    }

    public function edit(PortfolioSkill $portfolio_skill)
    {
        return view('agency.admin.skills.form', ['skill' => $portfolio_skill]);
    }

    public function store(Request $request): RedirectResponse
    {
        PortfolioSkill::create($this->data($request));
        flash()->success('Skill added.');

        return back();
    }

    public function update(Request $request, PortfolioSkill $portfolio_skill): RedirectResponse
    {
        $portfolio_skill->update($this->data($request));
        flash()->success('Skill updated.');

        return back();
    }

    public function destroy(PortfolioSkill $portfolio_skill): RedirectResponse
    {
        $portfolio_skill->delete();
        flash()->success('Skill deleted.');

        return back();
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:120'],
            'proficiency_label' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return $data + ['sort_order' => (int) ($data['sort_order'] ?? 0), 'is_visible' => $request->boolean('is_visible')];
    }
}
