@extends('layouts.base')
@section('title', 'Distributors')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Distributors']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Regional Distributor</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.distributors.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Business Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label required">Phone</label><input type="text" name="phone" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Distribution Territory</label><input type="text" name="territory" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Distribution Capacity</label><input type="text" name="distribution_capacity" placeholder="e.g. 5 trucks / 500 outlets" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Credit Limit (BDT)</label><input type="number" step="0.01" name="credit_limit" value="500000" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label">Payment Terms</label><input type="text" name="payment_terms" value="Net 30" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Distributor</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Regional Distributors ({{ $distributors->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Distributor</th><th>Territory</th><th>Capacity</th><th>Assigned Dealers</th><th>Credit Limit</th><th>Outstanding</th></tr></thead>
                        <tbody>
                            @foreach ($distributors as $dst)
                                <tr>
                                    <td><code>{{ $dst->code }}</code></td>
                                    <td class="fw-bold">{{ $dst->name }}</td>
                                    <td>{{ $dst->territory }}</td>
                                    <td>{{ $dst->distribution_capacity ?: '—' }}</td>
                                    <td>{{ $dst->assigned_dealers_count }}</td>
                                    <td>BDT {{ number_format((float) $dst->credit_limit, 2) }}</td>
                                    <td>BDT {{ number_format((float) $dst->outstanding_balance, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
