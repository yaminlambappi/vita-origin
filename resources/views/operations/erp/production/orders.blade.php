@extends('layouts.base')
@section('title', 'Production Orders')
@php $breadcrumb = [['title' => 'Production Management'], ['title' => 'Production Orders']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Schedule Production Order</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.production-orders.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Recipe / BOM Version</label><select name="recipe_version_id" class="form-select form-select-sm" required>@foreach ($versions as $v)<option value="{{ $v->id }}">{{ $v->recipe?->code }} · {{ $v->recipe?->outputItem?->name }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Output Warehouse</label><select name="warehouse_id" class="form-select form-select-sm" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected($w->code === 'FG')>{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Planned Quantity</label><input type="number" step="1" name="planned_qty" value="100" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Direct Labour &amp; Overhead Cost (BDT)</label><input type="number" step="0.01" min="0" name="overhead_cost" value="0" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label">Planned Date</label><input type="date" name="planned_start" value="{{ now()->toDateString() }}" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Create &amp; Approve Production Order</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Production Orders ({{ $orders->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Order #</th><th>Product</th><th>Planned</th><th>Completed</th><th>Scrap</th><th>Cost</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($orders as $wo)
                                <tr>
                                    <td class="fw-bold">{{ $wo->number }}</td>
                                    <td>{{ $wo->outputItem?->name }}</td>
                                    <td>{{ number_format((float) $wo->planned_qty, 2) }}</td>
                                    <td>{{ number_format((float) $wo->completed_qty, 2) }}</td>
                                    <td>{{ number_format((float) $wo->scrap_qty, 2) }}</td>
                                    <td>BDT {{ number_format((float) $wo->total_production_cost, 2) }}</td>
                                    <td><span class="badge badge-light-primary">{{ $wo->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $orders->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
