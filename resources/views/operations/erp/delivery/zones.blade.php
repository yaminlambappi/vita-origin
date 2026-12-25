@extends('layouts.base')
@section('title', 'Delivery Zones')
@php $breadcrumb = [['title' => '07 — Delivery Management'], ['title' => 'Delivery Zones']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Add Delivery Zone</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.delivery-zones.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Zone Code</label><input type="text" name="code" placeholder="DHK-NORTH" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Zone Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Areas / Cities Covered</label><input type="text" name="cities_covered" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label required">Standard Delivery Charge (BDT)</label><input type="number" step="0.01" name="delivery_charge" value="80" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label">Free Delivery Min Order (BDT)</label><input type="number" step="0.01" name="free_delivery_min_amount" value="2000" class="form-control form-control-sm"></div>
                        <div class="mb-3"><label class="form-label">Estimated Delivery Window</label><input type="text" name="estimated_days" value="1–2 business days" class="form-control form-control-sm"></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Delivery Zone</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Configured Delivery Zones ({{ $zones->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Zone</th><th>Coverage</th><th>Charge (BDT)</th><th>Free Threshold</th><th>Drivers</th><th>Shipments</th></tr></thead>
                        <tbody>
                            @foreach ($zones as $z)
                                <tr>
                                    <td><code>{{ $z->code }}</code></td>
                                    <td class="fw-bold">{{ $z->name }}</td>
                                    <td>{{ $z->cities_covered ?: '—' }}</td>
                                    <td>BDT {{ number_format((float) $z->delivery_charge, 2) }}</td>
                                    <td>{{ $z->free_delivery_min_amount ? 'BDT ' . number_format((float) $z->free_delivery_min_amount, 2) : '—' }}</td>
                                    <td>{{ $z->personnel_count }}</td>
                                    <td>{{ $z->shipments_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
