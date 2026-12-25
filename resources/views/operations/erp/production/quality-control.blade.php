@extends('layouts.base')
@section('title', 'Quality Control')
@php $breadcrumb = [['title' => '06 — Production Management'], ['title' => 'Quality Control']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Record Quality Inspection &amp; Release</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.quality-control.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Batch / Lot</label><select name="lot_id" class="form-select form-select-sm" required>@foreach ($quarantineLots as $l)<option value="{{ $l->id }}">{{ $l->lot_number }} — {{ $l->item?->name }} ({{ $l->status }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Warehouse</label><select name="warehouse_id" class="form-select form-select-sm" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }} ({{ $w->code }})</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label required">Inspection Stage</label>
                            <select name="inspection_type" class="form-select form-select-sm">
                                <option value="finished_goods">Finished Beverages</option>
                                <option value="incoming_material">Incoming Raw Materials</option>
                                <option value="in_process">In-Process Production</option>
                                <option value="packaging_integrity">Packaging &amp; Seal Integrity</option>
                                <option value="returned_goods">Returned Products</option>
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label required">Test Parameter</label><input type="text" name="parameter_name" value="pH / TDS / Seal & Sensory Check" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Measured Result</label><input type="text" name="result_value" value="Within configured specification" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">QA Disposition</label>
                            <select name="disposition" class="form-select form-select-sm">
                                <option value="passed">Passed — Release to Saleable Stock</option>
                                <option value="failed">Failed — Block / Reject Lot</option>
                                <option value="hold">Hold — Keep in Quarantine</option>
                            </select>
                        </div>
                        <div class="mb-3"><label class="form-label">Observations</label><textarea name="observations" rows="2" class="form-control form-control-sm"></textarea></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Submit QA Disposition</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Quality Inspections ({{ $inspections->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Inspection #</th><th>Stage</th><th>Batch / Lot</th><th>Item</th><th>Disposition</th><th>Lot Status</th><th>Date</th></tr></thead>
                        <tbody>
                            @foreach ($inspections as $ins)
                                <tr>
                                    <td class="fw-bold">{{ $ins->number }}</td>
                                    <td>{{ $ins->inspection_type }}</td>
                                    <td><code>{{ $ins->lot?->lot_number }}</code></td>
                                    <td>{{ $ins->lot?->item?->name }}</td>
                                    <td><span class="badge badge-light-{{ $ins->status === 'passed' ? 'success' : ($ins->status === 'failed' ? 'danger' : 'warning') }}">{{ $ins->status }}</span></td>
                                    <td>{{ $ins->lot?->status }}</td>
                                    <td>{{ $ins->reviewed_at?->format('d M Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $inspections->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
