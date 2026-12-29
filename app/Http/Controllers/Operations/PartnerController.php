<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class PartnerController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            return DataTables::eloquent(Partner::query())
                ->addColumn('partner', fn (Partner $p) => '<a href="' . route('partners.edit', $p) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($p->name) . '</a><div class="text-muted fs-7">' . e($p->code) . '</div>')
                ->addColumn('type', fn (Partner $p) => e($p->partner_type))
                ->addColumn('status', fn (Partner $p) => $p->is_active
                    ? '<span class="badge badge-light-success">Active</span>'
                    : '<span class="badge badge-light-secondary">Inactive</span>')
                ->addColumn('action', fn (Partner $p) => '<a href="' . route('partners.edit', $p) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>')
                ->rawColumns(['partner', 'status', 'action'])
                ->make(true);
        }

        return view('operations.partners.index');
    }

    public function create()
    {
        return view('operations.partners.form', [
            'partner' => new Partner(['partner_type' => 'supplier', 'is_active' => true, 'is_approved' => false]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Partner);
    }

    public function edit(Partner $partner)
    {
        return view('operations.partners.form', compact('partner'));
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        return $this->save($request, $partner);
    }

    private function save(Request $request, Partner $partner): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', Rule::unique('partners', 'code')->ignore($partner->id)],
            'name' => ['required', 'string', 'max:255'],
            'partner_type' => ['required', Rule::in(['supplier', 'customer', 'dealer', 'distributor', 'carrier'])],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'currency_code' => ['nullable', 'string', 'size:3'],
            'is_approved' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_approved'] = $request->boolean('is_approved');
        $data['is_active'] = $request->boolean('is_active');

        $partner->fill($data)->save();
        flash()->success($partner->wasRecentlyCreated ? 'Partner created.' : 'Partner updated.');

        return redirect()->route('partners.edit', $partner);
    }
}
