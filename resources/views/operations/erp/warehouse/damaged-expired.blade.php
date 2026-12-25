@extends('layouts.base')
@section('title', 'Damaged & Expired Stock')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Damaged & Expired Stock']]; @endphp
@section('content')
    <div class="row g-4">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Isolated Damaged, Blocked &amp; Expired Inventory</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>SKU</th><th>Item</th><th>Lot</th><th>Warehouse</th><th>Status</th><th>Qty</th></tr></thead>
                        <tbody>
                            @forelse ($damagedBalances as $b)
                                <tr>
                                    <td><code>{{ $b->item?->sku }}</code></td>
                                    <td>{{ $b->item?->name }}</td>
                                    <td>{{ $b->lot?->lot_number ?: '—' }}</td>
                                    <td>{{ $b->warehouse?->code }}</td>
                                    <td><span class="badge badge-light-danger">{{ $b->stock_status }}</span></td>
                                    <td>{{ number_format((float) $b->on_hand, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted text-center py-4">No damaged or expired stock balances.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Near-Expiry &amp; Expired Batches</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Batch / Lot</th><th>Item</th><th>Expiry Date</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($nearExpiryLots as $lot)
                                <tr>
                                    <td><code>{{ $lot->lot_number }}</code></td>
                                    <td>{{ $lot->item?->name }}</td>
                                    <td>{{ $lot->expires_on?->format('d M Y') }}</td>
                                    <td><span class="badge badge-light-warning">{{ $lot->status }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted text-center py-4">No near-expiry batches within 30 days.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
