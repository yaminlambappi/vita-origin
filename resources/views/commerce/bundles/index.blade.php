@extends('layouts.base')
@section('title', 'Bundles')

@php
    $breadcrumb = [['title' => 'Catalog'], ['title' => 'Bundles']];
@endphp

@section('actions')
    <a href="{{ route('bundles.create') }}" class="btn btn-sm btn-primary">New bundle</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-row-dashed align-middle gs-0 gy-3">
                    <thead><tr class="text-muted fw-semibold"><th>Bundle</th><th>Products</th><th>Bundle price</th><th>Individually</th><th>Status</th><th>Gumroad</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        @forelse ($bundles as $bundle)
                            <tr>
                                <td><div class="fw-bold">{{ $bundle->name }}</div><div class="text-muted fs-7">{{ $bundle->tagline }}</div></td>
                                <td>{{ $bundle->products->pluck('name')->implode(', ') }}</td>
                                <td class="fw-bold">{{ $bundle->formattedPrice() }}</td>
                                <td>{{ money($bundle->individualTotalCents()) }} @if ($bundle->savingsCents() > 0)<span class="badge badge-light-success">saves {{ money($bundle->savingsCents()) }}</span>@endif</td>
                                <td>{!! $bundle->statusBadge() !!}</td>
                                <td>{!! $bundle->gumroad_url ? '<span class="badge badge-light-success">Mapped</span>' : '<span class="badge badge-light-warning">Not mapped</span>' !!}</td>
                                <td class="text-end text-nowrap">
                                    @if ($bundle->isPublished())
                                        <a href="{{ $bundle->url() }}" target="_blank" rel="noopener" class="btn btn-light btn-icon btn-sm" title="View"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                                    @endif
                                    <a href="{{ route('bundles.edit', $bundle) }}" class="btn btn-light-primary btn-icon btn-sm"><i class="fa-solid fa-pen-to-square"></i></a>
                                    @include('admin.partials.delete-button', ['action' => route('bundles.destroy', $bundle), 'confirm' => 'Delete this bundle? Bundles with orders are archived instead.'])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-8">No bundles yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
