<?php

namespace App\Http\Controllers\Commerce;

use App\Attributes\PermissionAttr;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Services\Commerce\EntitlementService;
use App\Services\CustomerMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        if ($request->wantsJson()) {
            $customers = Customer::query()
                ->when($request->status, fn ($q, $status) => $q->where('status', $status))
                ->withCount(['orders' => fn ($q) => $q->where('is_test', false)])
                ->withSum(['orders as spent_cents' => fn ($q) => $q->where('is_test', false)], 'amount_cents');

            return DataTables::eloquent($customers)
                ->editColumn('email', fn (Customer $customer) => '<a href="' . route('customers.show', $customer) . '" class="fw-bold text-gray-900 text-hover-primary">' . e($customer->email) . '</a>'
                    . ($customer->name ? '<div class="text-muted fs-7">' . e($customer->name) . '</div>' : ''))
                ->addColumn('spent', fn (Customer $customer) => e(money((int) $customer->getAttribute('spent_cents'))))
                ->editColumn('status', fn (Customer $customer) => $customer->isBlocked()
                    ? '<span class="badge badge-light-danger">Blocked</span>'
                    : '<span class="badge badge-light-success">Active</span>')
                ->editColumn('last_purchase_at', fn (Customer $customer) => $customer->last_purchase_at?->format('d M Y') ?? '—')
                ->addColumn('action', fn (Customer $customer) => '<a href="' . route('customers.show', $customer) . '" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-eye"></i></a>')
                ->filterColumn('email', fn ($query, $keyword) => $query->search($keyword))
                ->rawColumns(['email', 'status', 'action'])
                ->make(true);
        }

        return view('commerce.customers.index');
    }

    public function show(Customer $customer, EntitlementService $entitlements)
    {
        $customer->load([
            'orders.items',
            'notes.author:id,name',
            'communications' => fn ($q) => $q->limit(30),
            'enquiries' => fn ($q) => $q->limit(20),
            'downloadLogs' => fn ($q) => $q->with('asset:id,title,product_id')->limit(20),
        ]);

        $entitled = Product::query()->whereIn('id', $entitlements->productIdsFor($customer))->orderBy('name')->get(['id', 'name', 'slug']);
        $lifetime = [
            'gross' => $customer->orders->where('is_test', false)->sum('amount_cents'),
            'refunds' => $customer->orders->where('is_test', false)->sum('refunded_amount_cents'),
        ];

        return view('commerce.customers.show', compact('customer', 'entitled', 'lifetime'));
    }

    #[PermissionAttr(description: 'Update customer name and account status (block/unblock)')]
    public function update(CustomerRequest $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validated());

        if ($customer->isBlocked()) {
            $customer->forceFill(['login_token_hash' => null, 'login_token_expires_at' => null, 'remember_token' => null])->save();
        }

        flash()->success('Customer updated.');

        return back();
    }

    #[PermissionAttr(description: 'Email a customer a sign-in link to their library')]
    public function sendLoginLink(Customer $customer, CustomerMailer $mailer): RedirectResponse
    {
        if ($customer->isBlocked()) {
            flash()->error('Blocked customers cannot sign in.');

            return back();
        }

        $mailer->sendLoginLink($customer);
        flash()->success('Sign-in link queued for ' . $customer->email . '.');

        return back();
    }
}
