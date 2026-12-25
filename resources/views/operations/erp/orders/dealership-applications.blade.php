@extends('layouts.base')
@section('title', 'Dealership Applications')
@php $breadcrumb = [['title' => '03 — Order Management'], ['title' => 'Dealership Applications']]; @endphp
@section('content')
    <x-alert />
    <div class="card">
        <div class="card-header"><h3 class="card-title">Dealership &amp; Distributor Applications ({{ $applications->total() }})</h3></div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Ref</th><th>Business / Applicant</th><th>Type</th><th>Territory</th><th>Status</th><th>Partner Account</th><th>Review &amp; Approve</th></tr></thead>
                <tbody>
                    @forelse ($applications as $app)
                        <tr>
                            <td class="fw-bold">{{ $app->reference }}</td>
                            <td><strong>{{ $app->business_name }}</strong><div class="text-muted fs-8">{{ $app->applicant_name }} · {{ $app->email }} · {{ $app->contact_number }}</div></td>
                            <td><span class="badge badge-light-info">{{ $app->applicant_type }}</span></td>
                            <td>{{ $app->assigned_territory ?: $app->preferred_territory }}</td>
                            <td><span class="badge badge-light-{{ $app->status === 'approved' ? 'success' : ($app->status === 'rejected' ? 'danger' : 'warning') }}">{{ $app->status }}</span></td>
                            <td>
                                @if ($app->partner)
                                    <strong>{{ $app->partner->code }}</strong>
                                    @php($actToken = \App\Models\BusinessConfiguration::getValue('partner_activation_token_' . $app->partner->id))
                                    @if ($actToken && ! $app->partner->user_id)
                                        <div><a href="{{ route('storefront.dealer.activate', $actToken) }}" target="_blank" class="fs-8 text-primary">Activation Link ↗</a></div>
                                    @elseif ($app->partner->user_id)
                                        <div class="fs-8 text-success">Portal Active</div>
                                    @endif
                                @else
                                    Not converted
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('erp.dealership-applications.review', $app) }}" class="d-flex gap-1 align-items-center">
                                    @csrf
                                    <select name="status" class="form-select form-select-sm" style="width:140px">
                                        @foreach (\App\Models\DealershipApplication::STATUSES as $k => $v)
                                            <option value="{{ $k }}" @selected($app->status === $k)>{{ $v }}</option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="assigned_territory" value="{{ $app->assigned_territory ?: $app->preferred_territory }}" class="form-control form-control-sm" style="width:120px" placeholder="Territory">
                                    <input type="number" name="approved_credit_limit" value="{{ $app->approved_credit_limit ?: 150000 }}" class="form-control form-control-sm" style="width:110px" placeholder="Credit limit">
                                    <button type="submit" class="btn btn-xs btn-primary">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted text-center py-4">No dealership applications submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $applications->links() }}</div>
        </div>
    </div>
@endsection
