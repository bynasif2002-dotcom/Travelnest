@extends('layouts.admin')

@section('title', 'Activity Log')
@section('page-title', 'Activity Log')

@section('content')
    <form class="d-flex flex-wrap align-items-center gap-3 mb-4" method="GET" action="{{ route('admin.activity') }}">
        <div class="tn-search-input" style="width:320px;">
            <i class="fas fa-search"></i>
            <input class="tn-form-control" type="search" name="search" value="{{ $search }}"
                placeholder="Search staff or record ID">
        </div>
        <select class="tn-form-control" name="action" style="width:180px;">
            <option value="">All actions</option>
            @foreach ($actions as $availableAction)
                <option value="{{ $availableAction }}" @selected($action === $availableAction)>
                    {{ ucfirst($availableAction) }}
                </option>
            @endforeach
        </select>
        <button class="btn-outline-tn" type="submit">Filter</button>
        <a class="btn-outline-tn" href="{{ route('admin.activity') }}">Reset</a>
    </form>

    <div class="tn-card-static">
        <div style="overflow-x:auto;">
            <table class="tn-table">
                <thead>
                    <tr>
                        <th>Staff member</th>
                        <th>Action</th>
                        <th>Record</th>
                        <th>Changes</th>
                        <th>Date</th>
                        <th>IP address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>
                                <strong>{{ $log->actor?->name ?? 'Deleted staff account' }}</strong>
                                @if ($log->actor?->email)
                                    <div class="text-muted-tn" style="font-size:12px;">{{ $log->actor->email }}</div>
                                @endif
                            </td>
                            <td><span class="tn-badge tn-badge-muted">{{ ucfirst($log->action) }}</span></td>
                            <td>{{ class_basename($log->subject_type) }} #{{ $log->subject_id }}</td>
                            <td>
                                @if ($log->before_values || $log->after_values)
                                    <details>
                                        <summary>View changes</summary>
                                        <pre class="bg-light p-2 mt-2 rounded" style="max-width:420px;white-space:pre-wrap;">{{ json_encode(['before' => $log->before_values, 'after' => $log->after_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @else
                                    <span class="text-muted-tn">No field changes</span>
                                @endif
                            </td>
                            <td>{{ $log->created_at?->format('M d, Y H:i:s') }}</td>
                            <td>{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">No activity matches your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center p-3">
            <span class="text-muted-tn" style="font-size:14px;">
                Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} of {{ $logs->total() }} actions
            </span>
            {{ $logs->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection
