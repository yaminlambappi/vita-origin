@extends('layouts.base')
@section('title', 'Operational Expenses')
@php $breadcrumb = [['title' => 'Finance & Expenses'], ['title' => 'Operational Expenses']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Log Operational Expense</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.expenses.store') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Category</label><select name="expense_category_id" class="form-select form-select-sm" required>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Link to Production Batch / Work Order (Optional — Capitalizes into Batch Cost)</label>
                            <select name="work_order_id" class="form-select form-select-sm">
                                <option value="">None (Period Operating Expense)</option>
                                @foreach ($workOrders as $wo)
                                    <option value="{{ $wo->id }}">{{ $wo->number }} ({{ $wo->batch_number ?: $wo->status }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label">Warehouse / Site (Optional)</label>
                            <select name="warehouse_id" class="form-select form-select-sm">
                                <option value="">All / General</option>
                                @foreach ($warehouses as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }} ({{ $w->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label required">Date</label><input type="date" name="expense_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Amount (BDT)</label><input type="number" step="0.01" name="amount" value="500" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Vendor / Payee</label><input type="text" name="vendor_name" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label required">Payment Method</label><select name="payment_method" class="form-select form-select-sm"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option><option value="bkash">bKash</option></select></div>
                        <div class="mb-2"><label class="form-label required">Description</label><textarea name="description" rows="2" class="form-control form-control-sm" required></textarea></div>
                        <div class="mb-3"><label class="form-label">Supporting Attachment</label><input type="file" name="attachment" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Record Expense</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Operational Expenses ({{ $expenses->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Expense #</th><th>Date</th><th>Category</th><th>Vendor</th><th>Description</th><th>Amount (BDT)</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($expenses as $exp)
                                <tr>
                                    <td class="fw-bold">{{ $exp->number }}</td>
                                    <td>{{ $exp->expense_date?->format('d M Y') }}</td>
                                    <td>{{ $exp->category?->name }}</td>
                                    <td>{{ $exp->vendor_name ?: '—' }}</td>
                                    <td>{{ $exp->description }}</td>
                                    <td>BDT {{ number_format((float) $exp->amount, 2) }}</td>
                                    <td><span class="badge badge-light-success">{{ $exp->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $expenses->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
