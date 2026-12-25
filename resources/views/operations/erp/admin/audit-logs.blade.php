@extends('layouts.base')
@section('title', 'Activity & Audit Logs')
@php $breadcrumb = [['title' => '10 — Administration'], ['title' => 'Activity & Audit Logs']]; @endphp
@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Immutable Activity &amp; Audit Trail ({{ $logs->total() }})</h3>
            <form method="GET" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search URL, method, actor…">
                <button class="btn btn-sm btn-light-primary">Filter</button>
            </form>
        </div>
        <div class="card-body py-2 table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Timestamp</th><th>Action / Method</th><th>Actor</th><th>Target / Description</th><th>IP Address</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td><span class="badge badge-light-info">{{ $log->log_name }}</span></td>
                            <td>{{ $log->properties['user']['name'] ?? 'System' }} ({{ $log->properties['user']['role'] ?? 'n/a' }})</td>
                            <td class="text-break">{{ $log->description }}</td>
                            <td>{{ $log->properties['ip'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted text-center py-4">No audit log entries match your filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $logs->links() }}</div>
        </div>
    </div>
@endsection
