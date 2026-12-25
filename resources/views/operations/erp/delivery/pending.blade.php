@extends('layouts.base')
@section('title', 'Pending Dispatch')
@php $breadcrumb = [['title' => '07 — Delivery Management'], ['title' => 'Pending Dispatch']]; @endphp
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header"><h3 class="card-title">Confirmed Orders Ready for Dispatch ({{ $orders->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Order #</th><th>Customer</th><th>Channel</th><th>Address</th><th>Status</th><th class="text-end">Dispatch Action</th></tr></thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr>
                            <td class="fw-bold"><a href="{{ route('erp.orders.show', $order) }}">{{ $order->number }}</a></td>
                            <td>{{ $order->customer?->name ?: $order->customer_name }}</td>
                            <td><span class="badge badge-light-info">{{ $order->order_channel }}</span></td>
                            <td>{{ $order->delivery_address ?: '—' }}</td>
                            <td><span class="badge badge-light-primary">{{ $order->status }}</span></td>
                            <td class="text-end"><a href="{{ route('erp.orders.show', $order) }}" class="btn btn-xs btn-primary">Allocate &amp; Dispatch →</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">No confirmed orders awaiting dispatch.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
@endsection
