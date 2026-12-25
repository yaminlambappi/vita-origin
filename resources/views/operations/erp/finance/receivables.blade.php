@extends('layouts.base')
@section('title', 'Accounts Receivable')
@php $breadcrumb = [['title' => '08 — Finance & Expenses'], ['title' => 'Accounts Receivable']]; @endphp
@section('content')
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Unpaid &amp; Partially Paid Customer Invoices</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Invoice #</th><th>Date</th><th>Customer</th><th>Total</th><th>Paid</th><th>Balance Due</th></tr></thead>
                        <tbody>
                            @forelse ($invoices as $inv)
                                <tr>
                                    <td class="fw-bold">{{ $inv->number }}</td>
                                    <td>{{ $inv->invoice_date?->format('d M Y') }}</td>
                                    <td>{{ $inv->customer?->name }}</td>
                                    <td>{{ number_format((float) $inv->grand_total, 2) }}</td>
                                    <td>{{ number_format((float) $inv->paid_amount, 2) }}</td>
                                    <td class="text-warning fw-bold">{{ number_format((float) $inv->balance_due, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted text-center py-4">No outstanding customer invoices.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Customer / Dealer / Distributor Balances</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Partner</th><th>Type</th><th>Credit Limit</th><th>Outstanding</th></tr></thead>
                        <tbody>
                            @forelse ($partners as $p)
                                <tr>
                                    <td class="fw-bold">{{ $p->name }}</td>
                                    <td>{{ $p->partner_type }}</td>
                                    <td>{{ number_format((float) $p->credit_limit, 2) }}</td>
                                    <td class="text-warning fw-bold">{{ number_format((float) $p->outstanding_balance, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted text-center py-4">All partner balances settled.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
