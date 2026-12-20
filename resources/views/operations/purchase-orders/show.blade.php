@extends('layouts.base')
@section('title', $purchaseOrder->number)
@php $breadcrumb = [['title' => 'Purchase orders', 'url' => route('purchase-orders.index')], ['title' => $purchaseOrder->number]]; @endphp
@section('actions')
    <div class="d-flex gap-2">
        @if ($purchaseOrder->status === 'draft')
            <form method="post" action="{{ route('purchase-orders.submit', $purchaseOrder) }}">@csrf<button class="btn btn-light-primary">Submit</button></form>
        @endif
        @if (in_array($purchaseOrder->status, ['draft', 'submitted'], true))
            <form method="post" action="{{ route('purchase-orders.approve', $purchaseOrder) }}">@csrf<button class="btn btn-primary">Approve</button></form>
        @endif
    </div>
@endsection
@section('content')
    <div class="row g-5">
        <div class="col-xl-8">
            <div class="card mb-5">
                <div class="card-header"><h3 class="card-title">{{ $purchaseOrder->number }} {!! $purchaseOrder->statusBadge() !!}</h3></div>
                <div class="card-body">
                    <div class="row g-5 mb-5">
                        <div class="col-md-4"><div class="text-muted fs-7">Supplier</div><div class="fw-bold">{{ $purchaseOrder->supplier?->name }}</div></div>
                        <div class="col-md-4"><div class="text-muted fs-7">Site</div><div class="fw-bold">{{ $purchaseOrder->site?->name }}</div></div>
                        <div class="col-md-4"><div class="text-muted fs-7">Order date</div><div class="fw-bold">{{ $purchaseOrder->order_date?->format('d M Y') }}</div></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead><tr class="text-muted"><th>#</th><th>Item</th><th>Ordered</th><th>Received</th><th>Remaining</th><th>UOM</th></tr></thead>
                            <tbody>
                                @foreach ($purchaseOrder->lines as $line)
                                    <tr>
                                        <td>{{ $line->line_no }}</td>
                                        <td>{{ $line->item?->sku }}<div class="text-muted fs-7">{{ $line->item?->name }}</div></td>
                                        <td>{{ $line->qty_ordered }}</td>
                                        <td>{{ $line->qty_received }}</td>
                                        <td>{{ $line->qtyRemaining() }}</td>
                                        <td>{{ $line->uom?->code }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if (in_array($purchaseOrder->status, ['approved', 'partially_received'], true))
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Post goods receipt</h3></div>
                    <div class="card-body">
                        <form method="post" action="{{ route('purchase-orders.receive', $purchaseOrder) }}" class="row g-5">
                            @csrf
                            <div class="col-md-6">
                                <label class="form-label required">Warehouse</label>
                                <select name="warehouse_id" class="form-select" required>
                                    @foreach ($warehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->code }} — {{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Supplier reference</label>
                                <input name="supplier_reference" class="form-control">
                            </div>
                            @foreach ($purchaseOrder->lines as $i => $line)
                                @if (bccomp($line->qtyRemaining(), '0', 6) > 0)
                                    <div class="col-12 border rounded p-4">
                                        <div class="fw-semibold mb-3">{{ $line->item?->sku }} — remaining {{ $line->qtyRemaining() }} {{ $line->uom?->code }}</div>
                                        <input type="hidden" name="lines[{{ $i }}][purchase_order_line_id]" value="{{ $line->id }}">
                                        <div class="row g-3">
                                            <div class="col-md-4"><label class="form-label">Qty received</label><input name="lines[{{ $i }}][qty_received]" class="form-control" type="number" step="0.000001" min="0.000001" value="{{ $line->qtyRemaining() }}" required></div>
                                            <div class="col-md-4"><label class="form-label">Lot number</label><input name="lines[{{ $i }}][lot_number]" class="form-control" placeholder="Optional"></div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                            <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                            <div class="col-12"><button class="btn btn-primary" type="submit">Post receipt (quarantine)</button></div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Receipts</h3></div>
                <div class="card-body">
                    @forelse ($purchaseOrder->receipts as $receipt)
                        <div class="mb-4">
                            <div class="fw-bold">{{ $receipt->number }}</div>
                            <div class="text-muted fs-7">{{ $receipt->received_at?->format('d M Y H:i') }}</div>
                        </div>
                    @empty
                        <div class="text-muted">No receipts yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
