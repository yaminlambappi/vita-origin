@extends('layouts.base')
@section('title', 'Business Settings')
@php $breadcrumb = [['title' => 'Administration'], ['title' => 'Business Settings']]; @endphp
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header"><h3 class="card-title">Centralized Business &amp; ERP Configuration (Bangladesh BDT / Asia/Dhaka Defaults)</h3></div>
        <div class="card-body">
            <form method="POST" action="{{ route('erp.business-settings.update') }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label required">Business Name</label><input type="text" name="business_name" value="{{ $config['business_name'] }}" class="form-control" required></div>
                    <div class="col-md-2"><label class="form-label required">Base Currency</label><input type="text" name="currency" value="{{ $config['currency'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Business Timezone</label><input type="text" name="timezone" value="{{ $config['timezone'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Financial Year</label><input type="text" name="financial_year" value="{{ $config['financial_year'] }}" class="form-control" required></div>

                    <div class="col-md-3"><label class="form-label required">Sales Order Prefix</label><input type="text" name="order_prefix" value="{{ $config['order_prefix'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Invoice Prefix</label><input type="text" name="invoice_prefix" value="{{ $config['invoice_prefix'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Purchase Order Prefix</label><input type="text" name="po_prefix" value="{{ $config['po_prefix'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Batch / Lot Prefix</label><input type="text" name="batch_prefix" value="{{ $config['batch_prefix'] }}" class="form-control" required></div>

                    <div class="col-md-3"><label class="form-label required">Default Delivery Charge (BDT)</label><input type="number" step="0.01" name="default_delivery_charge" value="{{ $config['default_delivery_charge'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Dealer Minimum Order Qty</label><input type="number" name="dealer_min_order_qty" value="{{ $config['dealer_min_order_qty'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Distributor Minimum Order Qty</label><input type="number" name="distributor_min_order_qty" value="{{ $config['distributor_min_order_qty'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Near-Expiry Alert Threshold (Days)</label><input type="number" name="expiry_alert_days" value="{{ $config['expiry_alert_days'] }}" class="form-control" required></div>

                    <div class="col-md-3"><label class="form-label required">Default Dealer Credit Limit (BDT)</label><input type="number" step="0.01" name="default_dealer_credit_limit" value="{{ $config['default_dealer_credit_limit'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Default Distributor Credit Limit (BDT)</label><input type="number" step="0.01" name="default_distributor_credit_limit" value="{{ $config['default_distributor_credit_limit'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label required">Reservation Duration (Hours)</label><input type="number" name="stock_reservation_hours" value="{{ $config['stock_reservation_hours'] }}" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label">Opening Cash / Bank Balance (BDT)</label><input type="number" step="0.01" min="0" name="opening_cash" value="{{ $config['opening_cash'] ?? 0 }}" class="form-control"></div>
                </div>
                <button type="submit" class="btn btn-primary mt-4">Save Business Settings</button>
            </form>
        </div>
    </div>
@endsection
