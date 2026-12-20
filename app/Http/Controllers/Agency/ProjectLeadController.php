<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\ProjectLead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class ProjectLeadController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $leads = ProjectLead::query()->when($request->status, fn ($q, $status) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', 'spam'));

            return DataTables::eloquent($leads)
                ->editColumn('name', fn (ProjectLead $lead) => '<a href="' . route('project-leads.show', $lead) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($lead->name) . '</a><div class="text-muted fs-7">' . e($lead->email) . ($lead->company ? ' · ' . e($lead->company) : '') . '</div>')
                ->editColumn('service_name', fn (ProjectLead $lead) => e($lead->service_name ?: '—'))
                ->editColumn('status', fn (ProjectLead $lead) => $lead->statusBadge())
                ->editColumn('created_at', fn (ProjectLead $lead) => $lead->created_at?->format('d M Y H:i'))
                ->addColumn('action', fn (ProjectLead $lead) => '<a href="' . route('project-leads.show', $lead) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-eye"></i></a>')
                ->filterColumn('name', fn ($query, $keyword) => $query->where(fn ($q) => $q->where('name', 'like', "%{$keyword}%")->orWhere('email', 'like', "%{$keyword}%")->orWhere('company', 'like', "%{$keyword}%")))
                ->rawColumns(['name', 'status', 'action'])
                ->make(true);
        }

        return view('agency.admin.leads.index', ['statuses' => ProjectLead::STATUSES]);
    }

    public function show(ProjectLead $project_lead)
    {
        return view('agency.admin.leads.show', ['lead' => $project_lead]);
    }

    public function update(Request $request, ProjectLead $project_lead): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(ProjectLead::STATUSES))],
            'notes' => ['nullable', 'string', 'max:8000'],
        ]);
        $project_lead->update($data);
        flash()->success('Lead updated.');

        return back();
    }
}
