@extends('layouts.base')
@section('title', 'Low Stock Alerts')
@php $breadcrumb = [['title' => '04 — Inventory Management'], ['title' => 'Low Stock Alerts']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Low Stock &amp; Replenishment Alerts ({{ $items->count() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>SKU</th><th>Item Name</th><th>Type</th><th>Available Stock</th><th>Reorder Level</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td><code>{{ $item->sku }}</code></td>
                            <td class="fw-bold">{{ $item->name }}</td>
                            <td>{{ $item->item_type }}</td>
                            <td><span class="badge badge-light-danger">{{ number_format((float) $item->current_available, 2) }}</span></td>
                            <td>{{ number_format((float) $item->reorder_point, 2) }}</td>
                            <td class="text-end">
                                @if ($item->item_type === 'finished')
                                    <a href="{{ route('erp.production-orders.index') }}" class="btn btn-xs btn-light-primary">Schedule Production</a>
                                @else
                                    <a href="{{ route('purchase-orders.create') }}" class="btn btn-xs btn-light-warning">Create PO</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted text-center py-4">All items are currently above their reorder levels.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
