@extends('layouts.base')
@section('title', 'Discount codes')

@php
    $breadcrumb = [['title' => 'Sales'], ['title' => 'Discount codes']];
@endphp

@section('actions')
    <a href="{{ route('discounts.create') }}" class="btn btn-sm btn-primary">New discount</a>
@endsection

@section('content')
    <div class="alert alert-info d-flex align-items-center">
        <i class="fa-solid fa-circle-info fs-2x me-3" aria-hidden="true"></i>
        <div>Gumroad applies discounts at checkout. Create the <strong>same code</strong> in Gumroad (Checkout → Discounts) for every discount here. Vita-Origin validates codes, shows discounted prices and links buyers to Gumroad with the code applied.</div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Code</th><th>Discount</th><th>Applies to</th><th>Validity</th><th>Usage</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($discounts as $discount)
                            <tr>
                                <td><div class="fw-bold font-monospace">{{ $discount->code }}</div><div class="text-muted fs-7">{{ $discount->description }}</div></td>
                                <td>{{ $discount->label() }}</td>
                                <td>{{ $discount->applies_to_all ? 'All products' : $discount->products_count . ' product(s)' }}</td>
                                <td class="fs-7">{{ $discount->starts_at?->format('d M Y') ?? 'Now' }} → {{ $discount->ends_at?->format('d M Y') ?? 'No end' }}</td>
                                <td>{{ $discount->used_count }}{{ $discount->usage_limit ? ' / ' . $discount->usage_limit : '' }}</td>
                                <td>
                                    @if ($reason = $discount->unavailableReason())
                                        <span class="badge badge-light-secondary" title="{{ $reason }}">Inactive</span>
                                    @else
                                        <span class="badge badge-light-success">Active</span>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('discounts.edit', $discount) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('discounts.destroy', $discount)])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-8">No discount codes yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
