@extends('layouts.app')

@section('title', 'Resit Reports')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between mb-3">
        <h3 class="mb-0">Resit Reports</h3>
        <a href="{{ route($routePrefix . 'index') }}" class="btn btn-secondary btn-sm">Back</a>
    </div>

    <div class="card mb-4">
        <div class="card-header">Totals by status</div>
        <ul class="list-group list-group-flush">
            @forelse($byStatus as $status => $total)
                <li class="list-group-item d-flex justify-content-between">
                    <span>{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
                    <strong>{{ $total }}</strong>
                </li>
            @empty
                <li class="list-group-item text-muted">No resit records yet.</li>
            @endforelse
        </ul>
    </div>

    <div class="card">
        <div class="card-header">By course</div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Status breakdown</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($byCourse as $courseId => $rows)
                        <tr>
                            <td>{{ optional($rows->first()->course)->course_code }} {{ optional($rows->first()->course)->course_title }}</td>
                            <td>
                                @foreach($rows as $row)
                                    <span class="badge bg-light text-dark border me-1">{{ $row->status }}: {{ $row->total }}</span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="text-muted">No course pools yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
