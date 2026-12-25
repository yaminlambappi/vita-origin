@extends('layouts.base')
@section('title', 'Expense Categories')
@php $breadcrumb = [['title' => '08 — Finance & Expenses'], ['title' => 'Expense Categories']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Create Expense Category</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.expense-categories.store') }}">
                        @csrf
                        <div class="mb-2"><label class="form-label required">Code</label><input type="text" name="code" placeholder="EXP-LOG" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Category Name</label><input type="text" name="name" class="form-control form-control-sm" required></div>
                        <div class="mb-2"><label class="form-label required">Cost Classification</label>
                            <select name="cost_type" class="form-select form-select-sm">
                                @foreach (['raw_materials', 'packaging', 'manufacturing', 'utilities', 'transportation', 'warehouse', 'salaries', 'maintenance', 'marketing', 'administrative', 'miscellaneous'] as $ct)
                                    <option value="{{ $ct }}">{{ ucfirst(str_replace('_', ' ', $ct)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="2" class="form-control form-control-sm"></textarea></div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Category</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Configured Expense Categories</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Name</th><th>Classification</th><th>Records</th><th>Total Spend (BDT)</th></tr></thead>
                        <tbody>
                            @foreach ($categories as $c)
                                <tr>
                                    <td><code>{{ $c->code }}</code></td>
                                    <td class="fw-bold">{{ $c->name }}</td>
                                    <td>{{ $c->cost_type }}</td>
                                    <td>{{ $c->expenses_count }}</td>
                                    <td>BDT {{ number_format((float) $c->expenses_sum_amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
