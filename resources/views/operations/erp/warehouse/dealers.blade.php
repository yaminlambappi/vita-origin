@extends('layouts.base')
@section('title', 'Dealers')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Dealers']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Dealer Profile</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.dealers.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Business Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label required">Phone</label><input type="text" name="phone" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Assigned Territory</label><input type="text" name="territory" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Parent Distributor (Optional)</label><select name="parent_partner_id" class="form-select form-select-sm"><option value="">Independent Dealer</option>@foreach ($distributors as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Credit Limit (BDT)</label><input type="number" step="0.01" name="credit_limit" value="150000" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label">Payment Terms</label><input type="text" name="payment_terms" value="Net 15" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Dealer</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Active Dealers ({{ $dealers->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Dealer</th><th>Territory</th><th>Parent Distributor</th><th>Credit Limit</th><th>Outstanding</th><th>Orders</th></tr></thead>
                        <tbody>
                            @foreach ($dealers as $dlr)
                                <tr>
                                    <td><code>{{ $dlr->code }}</code></td>
                                    <td class="fw-bold">{{ $dlr->name }}</td>
                                    <td>{{ $dlr->territory }}</td>
                                    <td>{{ $dlr->parentDistributor?->name ?: 'Independent' }}</td>
                                    <td>BDT {{ number_format((float) $dlr->credit_limit, 2) }}</td>
                                    <td>BDT {{ number_format((float) $dlr->outstanding_balance, 2) }}</td>
                                    <td>{{ $dlr->sales_orders_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
