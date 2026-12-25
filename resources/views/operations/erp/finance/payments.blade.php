@extends('layouts.base')
@section('title', 'Payment Transactions')
@php $breadcrumb = [['title' => '08 — Finance & Expenses'], ['title' => 'Payment Transactions']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">All Payment Transactions ({{ $payments->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Payment #</th><th>Date</th><th>Type</th><th>Partner</th><th>Reference</th><th>Method</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td class="fw-bold">{{ $p->number }}</td>
                            <td>{{ $p->payment_date?->format('d M Y') }}</td>
                            <td><span class="badge badge-light-info">{{ $p->transaction_type }}</span></td>
                            <td>{{ $p->partner?->name ?: '—' }}</td>
                            <td>{{ $p->reference_number ?: ($p->salesOrder?->number ?: $p->purchaseOrder?->number ?: '—') }}</td>
                            <td>{{ strtoupper($p->payment_method) }}</td>
                            <td>{{ $p->currency_code }} {{ number_format((float) $p->amount, 2) }}</td>
                            <td><span class="badge badge-light-success">{{ $p->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted text-center py-4">No payment transactions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $payments->links() }}</div>
        </div>
    </div>
@endsection
