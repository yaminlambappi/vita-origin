@extends('layouts.base')
@section('title', 'Warehouses')
@php $breadcrumb = [['title' => '05 — Warehouse Management'], ['title' => 'Warehouses']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add / Update Warehouse</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.warehouses.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Warehouse Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="WH-FG-02" required></div>
                        <div class="mb-2"><label class="form-label required">Warehouse Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2">
                            <label class="form-label required">Warehouse Type</label>
                            <select name="warehouse_type" class="form-select form-select-sm">
                                <option value="finished_goods">Finished Goods</option>
                                <option value="raw_materials">Raw Materials</option>
                                <option value="packaging">Packaging Materials</option>
                                <option value="quarantine">Quarantine Hold</option>
                                <option value="damaged">Damaged &amp; Expired</option>
                                <option value="general">General</option>
                            </select>
                        </div>
                        <div class="mb-2"><label class="form-label">Responsible Manager</label><input type="text" name="manager_name" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Contact Phone</label><input type="text" name="contact_phone" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label">Address</label><input type="text" name="address" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Warehouse</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Registered Warehouses ({{ $warehouses->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Manager</th><th>Phone</th><th>On Hand</th></tr></thead>
                        <tbody>
                            @foreach ($warehouses as $w)
                                <tr>
                                    <td><code>{{ $w->code }}</code></td>
                                    <td class="fw-bold">{{ $w->name }}</td>
                                    <td>{{ $w->warehouse_type ?? 'general' }}</td>
                                    <td>{{ $w->manager_name ?: '—' }}</td>
                                    <td>{{ $w->contact_phone ?: '—' }}</td>
                                    <td>{{ number_format((float) $w->balances->sum('on_hand'), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
