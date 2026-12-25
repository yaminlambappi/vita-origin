@extends('layouts.base')
@section('title', 'Accounts Payable')
@php $breadcrumb = [['title' => '08 — Finance & Expenses'], ['title' => 'Accounts Payable']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Record Supplier Invoice</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.finance.supplier-invoices.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Purchase Order</label><select name="purchase_order_id" class="form-select form-select-sm" required>@foreach ($purchaseOrders as $po)<option value="{{ $po->id }}">{{ $po->number }} — {{ $po->supplier?->name }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Supplier Invoice Ref</label><input type="text" name="supplier_invoice_no" class="form-control form-control-sm"></div>
                        <div class="mb-2"><label class="form-label required">Invoice Date</label><input type="date" name="invoice_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required></div>
                        <div class="mb-3"><label class="form-label required">Grand Total (BDT)</label><input type="number" step="0.01" name="grand_total" value="1000" class="form-control form-control-sm" required></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Record Supplier Invoice</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Supplier Invoices &amp; Payables</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Invoice #</th><th>Supplier</th><th>PO #</th><th>Total</th><th>Paid</th><th>Balance Due</th><th>Pay</th></tr></thead>
                        <tbody>
                            @foreach ($supplierInvoices as $sinv)
                                <tr>
                                    <td class="fw-bold">{{ $sinv->number }}</td>
                                    <td>{{ $sinv->supplier?->name }}</td>
                                    <td>{{ $sinv->purchaseOrder?->number }}</td>
                                    <td>{{ number_format((float) $sinv->grand_total, 2) }}</td>
                                    <td>{{ number_format((float) $sinv->paid_amount, 2) }}</td>
                                    <td>{{ number_format((float) $sinv->balance_due, 2) }}</td>
                                    <td>
                                        @if ((float) $sinv->balance_due > 0)
                                            <form method="POST" action="{{ route('erp.finance.supplier-invoices.pay', $sinv) }}" class="d-flex gap-1">
                                                @csrf
                                                <input type="number" step="0.01" name="amount" value="{{ $sinv->balance_due }}" class="form-control form-control-sm" style="width:100px" required>
                                                <input type="hidden" name="payment_method" value="bank_transfer">
                                                <button type="submit" class="btn btn-xs btn-success">Pay</button>
                                            </form>
                                        @else
                                            <span class="badge badge-light-success">Paid</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
