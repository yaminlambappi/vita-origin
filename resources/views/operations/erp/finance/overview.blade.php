@extends('layouts.base')
@section('title', 'Financial Overview')
@php $breadcrumb = [['title' => 'Finance & Expenses'], ['title' => 'Financial Overview']]; @endphp
@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Net Sales Revenue (BDT)</div><div class="fs-3 fw-bold text-primary">{{ number_format($salesRevenue, 2) }}</div><div class="text-muted fs-8">COGS: BDT {{ number_format($cogs ?? 0, 2) }} · Gross Profit: BDT {{ number_format($grossProfit ?? 0, 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Accounts Receivable / Payable</div><div class="fs-4 fw-bold text-warning">AR: {{ number_format($receivables, 2) }}</div><div class="text-muted fs-8">AP: BDT {{ number_format($payables ?? 0, 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Operating Expenses &amp; Cash</div><div class="fs-4 fw-bold text-danger">Exp: {{ number_format($operationalExpenses, 2) }}</div><div class="text-muted fs-8">Closing Cash: BDT {{ number_format($closingCash ?? 0, 2) }}</div></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body p-3"><div class="text-muted fs-8">Est. Operating Profit (BDT)</div><div class="fs-3 fw-bold text-success">{{ number_format($operatingProfit, 2) }}</div><div class="text-muted fs-8">Inventory Val: BDT {{ number_format($inventoryValuation ?? 0, 2) }}</div></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Recent Financial &amp; Payment Transactions</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Transaction #</th><th>Date</th><th>Type</th><th>Partner</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($recentTransactions as $t)
                        <tr>
                            <td class="fw-bold">{{ $t->number }}</td>
                            <td>{{ $t->payment_date?->format('d M Y') }}</td>
                            <td>{{ $t->transaction_type }}</td>
                            <td>{{ $t->partner?->name ?: '—' }}</td>
                            <td>{{ strtoupper($t->payment_method) }}</td>
                            <td>{{ $t->currency_code }} {{ number_format((float) $t->amount, 2) }}</td>
                            <td><span class="badge badge-light-success">{{ $t->status }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
