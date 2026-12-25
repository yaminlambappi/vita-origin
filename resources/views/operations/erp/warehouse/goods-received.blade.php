@extends('layouts.base')
@section('title', 'Goods Received')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Goods Received']]; @endphp
@section('actions')
    <a href="{{ route('purchase-orders.index') }}" class="btn btn-sm btn-light-primary">Open Purchase Orders →</a>
@endsection
@section('content')
    <div class="card">
        <div class="card-header"><h3 class="card-title">Goods Receipt Notes (GRN) ({{ $receipts->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>GRN #</th><th>Received At</th><th>PO #</th><th>Supplier</th><th>Warehouse</th><th>Lines &amp; Lots</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($receipts as $grn)
                        <tr>
                            <td class="fw-bold">{{ $grn->number }}</td>
                            <td>{{ $grn->received_at?->format('d M Y H:i') }}</td>
                            <td><a href="{{ route('purchase-orders.show', $grn->purchase_order_id) }}">{{ $grn->purchaseOrder?->number }}</a></td>
                            <td>{{ $grn->purchaseOrder?->supplier?->name }}</td>
                            <td>{{ $grn->warehouse?->code }}</td>
                            <td>
                                @foreach ($grn->lines as $l)
                                    <div>{{ $l->item?->name }}: {{ number_format((float) $l->qty_received, 2) }} ({{ $l->lot_number }})</div>
                                @endforeach
                            </td>
                            <td><span class="badge badge-light-success">{{ $grn->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted text-center py-4">No goods receipts posted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $receipts->links() }}</div>
        </div>
    </div>
@endsection
