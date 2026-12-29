@extends('layouts.base')
@section('title', 'Product Recipes / Bill of Materials')
@php $breadcrumb = [['title' => 'Production Management'], ['title' => 'Product Recipes / Bill of Materials']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Create Versioned Recipe / BOM</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.recipes.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Recipe Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="BOM-WATER-500" required></div>
                        <div class="mb-2"><label class="form-label required">Recipe Name (DEMO / Client Input)</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Output Finished Product</label><select name="output_item_id" class="form-select form-select-sm">@foreach ($finishedItems as $fi)<option value="{{ $fi->id }}">{{ $fi->name }} ({{ $fi->sku }})</option>@endforeach</select></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label required">Batch Size</label><input type="number" step="1" name="batch_size" value="100" class="form-control form-control-sm" required></div>
                            <div class="col-6"><label class="form-label required">Batch UOM</label><select name="batch_uom_id" class="form-select form-select-sm">@foreach ($uoms as $u)<option value="{{ $u->id }}">{{ $u->code }}</option>@endforeach</select></div>
                        </div>
                        <div id="recipe-components-list">
                            <div class="recipe-component-row border rounded p-2 mb-2">
                                <div class="mb-2"><label class="form-label required fs-8">Component / Packaging</label><select name="components[0][item_id]" class="form-select form-select-sm">@foreach ($rawItems as $ri)<option value="{{ $ri->id }}">{{ $ri->name }} ({{ $ri->sku }})</option>@endforeach</select></div>
                                <div class="row g-2">
                                    <div class="col-6"><label class="form-label required fs-8">Component Qty</label><input type="number" step="0.01" name="components[0][quantity]" value="100" class="form-control form-control-sm" required></div>
                                    <div class="col-6"><label class="form-label required fs-8">UOM</label><select name="components[0][uom_id]" class="form-select form-select-sm">@foreach ($uoms as $u)<option value="{{ $u->id }}">{{ $u->code }}</option>@endforeach</select></div>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn btn-light-primary btn-xs w-100 mb-3" onclick="const list=document.getElementById('recipe-components-list'); const idx=list.children.length; const clone=list.children[0].cloneNode(true); clone.querySelectorAll('select,input').forEach(el => { el.name = el.name.replace(/\[\d+\]/, '['+idx+']'); }); list.appendChild(clone);">+ Add Another BOM Component</button>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Create &amp; Approve Recipe</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Confidential Formulations &amp; BOMs ({{ $recipes->count() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Recipe Name</th><th>Output SKU</th><th>Versions &amp; Components</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($recipes as $rcp)
                                <tr>
                                    <td><code>{{ $rcp->code }}</code></td>
                                    <td class="fw-bold">{{ $rcp->name }}</td>
                                    <td>{{ $rcp->outputItem?->name }}</td>
                                    <td>
                                        @foreach ($rcp->versions as $v)
                                            <div>v{{ $v->version_no }} (Batch: {{ (float) $v->batch_size }}):
                                                @foreach ($v->components as $c)
                                                    <span class="badge badge-light-info">{{ $c->item?->name }}: {{ (float) $c->quantity }} {{ $c->uom?->code }}</span>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </td>
                                    <td><span class="badge badge-light-success">{{ $rcp->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
