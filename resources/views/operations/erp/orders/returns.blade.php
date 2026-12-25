@extends('layouts.base')
@section('title', 'Returns & Refunds')
@php $breadcrumb = [['title' => '03 — Order Management'], ['title' => 'Returns & Refunds']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Sales Returns &amp; Refunds ({{ $returns->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Return #</th><th>Date</th><th>Order #</th><th>Customer</th><th>Warehouse</th><th>Resolution</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($returns as $ret)
                        <tr>
                            <td class="fw-bold">{{ $ret->number }}</td>
                            <td>{{ $ret->return_date?->format('d M Y') }}</td>
                            <td>{{ $ret->salesOrder?->number }}</td>
                            <td>{{ $ret->customer?->name }}</td>
                            <td>{{ $ret->warehouse?->code }}</td>
                            <td><span class="badge badge-light-info">{{ $ret->resolution_type }}</span></td>
                            <td>BDT {{ number_format((float) $ret->total_amount, 2) }}</td>
                            <td><span class="badge badge-light-success">{{ $ret->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-muted text-center py-4">No returns recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $returns->links() }}</div>
        </div>
    </div>
@endsection
