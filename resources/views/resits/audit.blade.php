@extends('layouts.app')

@section('title', 'Resit Audit History')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between mb-3">
        <h3 class="mb-0">Resit Audit History</h3>
        <a href="{{ route($routePrefix . 'index') }}" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <div class="table-responsive card">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th>When</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Student / course</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                    <tr>
                        <td class="small">{{ optional($log->created_at)->format('d M Y H:i') }}</td>
                        <td>{{ optional($log->user)->name ?: 'System' }}</td>
                        <td>{{ str_replace('_', ' ', $log->action) }}</td>
                        <td class="small">
                            {{ optional(optional(optional($log->eligibility)->student)->user)->name }}
                            {{ optional(optional($log->eligibility)->course)->course_code }}
                        </td>
                        <td class="small"><code>{{ $log->details }}</code></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
