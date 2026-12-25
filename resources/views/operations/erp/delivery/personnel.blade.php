@extends('layouts.base')
@section('title', 'Delivery Personnel')
@php $breadcrumb = [['title' => '07 — Delivery Management'], ['title' => 'Delivery Personnel']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Delivery Personnel / Driver</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.delivery-personnel.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Driver Code</label><input type="text" name="code" placeholder="DRV-02" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Full Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Phone</label><input type="text" name="phone" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Vehicle Type</label><input type="text" name="vehicle_type" placeholder="Covered Van / Pickup" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Vehicle Registration #</label><input type="text" name="vehicle_number" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label">Assigned Zone</label><select name="assigned_zone_id" class="form-select form-select-sm"><option value="">Any Zone</option>@foreach ($zones as $z)<option value="{{ $z->id }}">{{ $z->name }}</option>@endforeach</select></div>
                        <div class="mb-3"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="available">Available</option><option value="on_route">On Route</option><option value="off_duty">Off Duty</option></select></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Driver</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Delivery Personnel &amp; Fleet ({{ $personnel->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Vehicle</th><th>Zone</th><th>Shipments</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($personnel as $p)
                                <tr>
                                    <td><code>{{ $p->code }}</code></td>
                                    <td class="fw-bold">{{ $p->name }}</td>
                                    <td>{{ $p->phone }}</td>
                                    <td>{{ $p->vehicle_type }} ({{ $p->vehicle_number ?: '—' }})</td>
                                    <td>{{ $p->zone?->name ?: 'All' }}</td>
                                    <td>{{ $p->shipments_count }}</td>
                                    <td><span class="badge badge-light-success">{{ $p->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
