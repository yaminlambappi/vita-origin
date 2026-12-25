@extends('layouts.base')
@section('title', 'Suppliers')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Suppliers']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Approved Supplier</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.suppliers.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Business Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Lead Time (Days)</label><input type="number" name="lead_time_days" value="7" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label">Payment Terms</label><input type="text" name="payment_terms" value="Net 30" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Supplier</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Approved Suppliers ({{ $suppliers->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Supplier</th><th>Contact</th><th>Lead Time</th><th>Terms</th><th>POs</th></tr></thead>
                        <tbody>
                            @foreach ($suppliers as $s)
                                <tr>
                                    <td><code>{{ $s->code }}</code></td>
                                    <td class="fw-bold">{{ $s->name }}</td>
                                    <td>{{ $s->contact_person ?: $s->phone ?: '—' }}</td>
                                    <td>{{ $s->lead_time_days ?? '—' }} days</td>
                                    <td>{{ $s->payment_terms ?: '—' }}</td>
                                    <td>{{ $s->purchase_orders_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
