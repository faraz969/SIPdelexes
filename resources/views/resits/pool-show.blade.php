@extends('layouts.app')

@section('title', 'Resit Pool')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h3 class="mb-0">{{ optional($pool->course)->course_code }} {{ optional($pool->course)->course_title }}</h3>
            <div class="text-muted small">
                {{ $pool->original_academic_year }} · {{ $pool->original_semester }}
                · {{ optional($pool->period)->name }}
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route($routePrefix . 'pools.attendance', $pool) }}" class="btn btn-outline-secondary btn-sm" target="_blank">Attendance list</a>
            <form method="POST" action="{{ route($routePrefix . 'pools.publish', $pool) }}" onsubmit="return confirm('Publish recorded resit results for this pool?');">
                @csrf
                <button class="btn btn-success btn-sm">Publish resit results</button>
            </form>
            <a href="{{ route($routePrefix . 'index') }}" class="btn btn-secondary btn-sm">Back</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="table-responsive card">
        <table class="table table-sm mb-0 align-middle">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Original</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Attendance</th>
                    <th>Resit marks</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($pool->eligibilities as $row)
                    <tr>
                        <td>
                            {{ optional(optional($row->student)->user)->name }}<br>
                            <small class="text-muted">{{ optional($row->student)->student_id }}</small>
                        </td>
                        <td>{{ $row->original_final_mark }} ({{ $row->original_grade }}) · pass {{ $row->pass_mark_used }}</td>
                        <td>{{ $row->statusLabel() }}</td>
                        <td>
                            @if($row->invoice)
                                {{ $row->invoice->invoice_number }} · {{ ucfirst($row->invoice->status) }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if($row->registration)
                                <form method="POST" action="{{ route($routePrefix . 'eligibilities.attendance', $row) }}" class="d-flex gap-1">
                                    @csrf
                                    <select name="attendance" class="form-select form-select-sm">
                                        <option value="present" {{ $row->registration->attendance === 'present' ? 'selected' : '' }}>Present</option>
                                        <option value="absent" {{ $row->registration->attendance === 'absent' ? 'selected' : '' }}>Absent</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary">Save</button>
                                </form>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @if($row->registration)
                                <form method="POST" action="{{ route($routePrefix . 'eligibilities.result', $row) }}" class="row g-1">
                                    @csrf
                                    @if($row->resit_mode === 'full_course')
                                        <div class="col-5">
                                            <input type="number" step="0.01" min="0" max="{{ $classTotal }}" name="class_mark" class="form-control form-control-sm"
                                                   placeholder="Class / {{ $classTotal }}" value="{{ optional($row->resultRecord)->class_mark }}">
                                        </div>
                                    @endif
                                    <div class="col-5">
                                        <input type="number" step="0.01" min="0" max="{{ $examTotal }}" name="exam_mark" class="form-control form-control-sm"
                                               placeholder="Exam / {{ $examTotal }}" value="{{ optional($row->resultRecord)->exam_mark }}">
                                    </div>
                                    <div class="col-2">
                                        <button class="btn btn-sm btn-outline-success">Save</button>
                                    </div>
                                    @if($row->resultRecord)
                                        <div class="col-12 small text-muted">
                                            Final {{ $row->resultRecord->final_mark }} · {{ $row->resultRecord->grade }}
                                            @if($row->resultRecord->is_capped) (capped) @endif
                                            @if($row->resultRecord->is_published) · published @endif
                                        </div>
                                    @endif
                                </form>
                            @else
                                <span class="text-muted small">Register first</span>
                            @endif
                        </td>
                        <td></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-muted">No students in this pool.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
