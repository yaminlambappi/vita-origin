@extends('layouts.base')
@section('title', 'Customers')
@php $breadcrumb = [['title' => '03 — Order Management'], ['title' => 'Customers']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Direct Customers ({{ $customers->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Outstanding Balance</th></tr></thead>
                <tbody>
                    @forelse ($customers as $c)
                        <tr>
                            <td><code>{{ $c->code }}</code></td>
                            <td class="fw-bold">{{ $c->name }}</td>
                            <td>{{ $c->email ?: '—' }}</td>
                            <td>{{ $c->phone ?: '—' }}</td>
                            <td>{{ $c->sales_orders_count }}</td>
                            <td>BDT {{ number_format((float) $c->outstanding_balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">No direct customers recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $customers->links() }}</div>
        </div>
    </div>
@endsection
