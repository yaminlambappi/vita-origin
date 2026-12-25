@extends('layouts.base')
@section('title', 'Sales Invoices')
@php $breadcrumb = [['title' => '03 — Order Management'], ['title' => 'Invoices']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Sales Invoices ({{ $invoices->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Invoice #</th><th>Date</th><th>Order #</th><th>Customer</th><th>Grand Total</th><th>Paid</th><th>Balance Due</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($invoices as $inv)
                        <tr>
                            <td class="fw-bold">{{ $inv->number }}</td>
                            <td>{{ $inv->invoice_date?->format('d M Y') }}</td>
                            <td>{{ $inv->salesOrder?->number }}</td>
                            <td>{{ $inv->customer?->name }}</td>
                            <td>{{ $inv->currency_code }} {{ number_format((float) $inv->grand_total, 2) }}</td>
                            <td>{{ $inv->currency_code }} {{ number_format((float) $inv->paid_amount, 2) }}</td>
                            <td>{{ $inv->currency_code }} {{ number_format((float) $inv->balance_due, 2) }}</td>
                            <td><span class="badge badge-light-{{ $inv->payment_status === 'paid' ? 'success' : 'warning' }}">{{ $inv->payment_status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted text-center py-4">No invoices issued yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $invoices->links() }}</div>
        </div>
    </div>
@endsection
