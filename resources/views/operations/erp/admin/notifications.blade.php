@extends('layouts.base')
@section('title', 'Notification Settings')
@php $breadcrumb = [['title' => '10 — Administration'], ['title' => 'Notification Settings']]; @endphp
@section('content')
    <x-alert />
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Alert &amp; Notification Triggers</h3></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('erp.notification-settings.update') }}">
                        @csrf @method('PUT')
                        @foreach ([
                            'new_orders' => 'New Customer & B2B Orders',
                            'dealership_applications' => 'New Dealership Applications',
                            'low_inventory' => 'Low Stock & Raw Material Shortages',
                            'near_expiry' => 'Near-Expiry & Expired Batches',
                            'qc_failures' => 'Quality Control Failures',
                            'outstanding_payments' => 'Overdue & Outstanding Payments',
                        ] as $key => $label)
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="{{ $key }}" value="1" id="pref_{{ $key }}" @checked($prefs[$key] ?? true)>
                                <label class="form-check-label" for="pref_{{ $key }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        <div class="form-check mb-3 pt-2 border-top border-secondary">
                            <input class="form-check-input" type="checkbox" name="mark_all_read" value="1" id="mark_all_read">
                            <label class="form-check-label" for="mark_all_read">Mark all active notifications as read</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100">Save Preferences</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title">Operational Notifications Feed ({{ $notifications->total() }})</h3></div>
                <div class="card-body py-2 table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Timestamp</th><th>Type</th><th>Title</th><th>Message</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($notifications as $n)
                                <tr>
                                    <td>{{ $n->created_at?->format('d M Y H:i') }}</td>
                                    <td><span class="badge badge-light-{{ $n->severity }}">{{ $n->type }}</span></td>
                                    <td class="fw-bold"><a href="{{ $n->action_url ?: '#' }}">{{ $n->title }}</a></td>
                                    <td>{{ $n->message }}</td>
                                    <td>{{ $n->is_read ? 'Read' : 'Unread' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-muted text-center py-4">No notifications recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-3">{{ $notifications->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection
