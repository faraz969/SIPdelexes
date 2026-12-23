@extends('layouts.app')

@section('title', 'Resit Management')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="mb-0">Resit Management</h3>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route($routePrefix . 'settings') }}" class="btn btn-outline-primary btn-sm">Settings</a>
            <a href="{{ route($routePrefix . 'periods') }}" class="btn btn-outline-primary btn-sm">Examination Periods</a>
            <a href="{{ route($routePrefix . 'reports') }}" class="btn btn-outline-secondary btn-sm">Reports</a>
            <a href="{{ route($routePrefix . 'audit') }}" class="btn btn-outline-secondary btn-sm">Audit</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="alert alert-info">
        Current rules: pass mark <strong>{{ $settings->pass_mark }}</strong>,
        fee <strong>GHS {{ number_format((float) $settings->resit_fee, 2) }}</strong>,
        type <strong>{{ $settings->resit_mode === 'full_course' ? 'Full course' : 'Exam only' }}</strong>,
        grade cap <strong>{{ $settings->grades_capped ? $settings->cap_grade : 'Off' }}</strong>.
    </div>

    <div class="row mb-3">
        @foreach(['eligible' => 'Eligible', 'pending_payment' => 'Pending payment', 'registered' => 'Registered / paid', 'passed' => 'Passed', 'failed' => 'Failed resit', 'unassigned' => 'Unassigned'] as $key => $label)
            <div class="col-md-2 mb-2">
                <div class="card"><div class="card-body py-2">
                    <div class="small text-muted">{{ $label }}</div>
                    <strong>{{ $stats[$key] ?? 0 }}</strong>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="row g-2 align-items-end mb-3">
        <div class="col-md-4">
            <form method="GET">
                <label class="form-label">Examination period</label>
                <select name="period_id" class="form-select" onchange="this.form.submit()">
                    <option value="">All periods</option>
                    @foreach($periods as $period)
                        <option value="{{ $period->id }}" {{ (string) $periodId === (string) $period->id ? 'selected' : '' }}>
                            {{ $period->name }} ({{ $period->academic_year }} {{ $period->semester }})
                        </option>
                    @endforeach
                </select>
            </form>
        </div>
        <div class="col-md-4">
            <form method="POST" action="{{ route($routePrefix . 'evaluate') }}">
                @csrf
                <button class="btn btn-warning" type="submit">Evaluate published results</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Course resit pools</div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Original sitting</th>
                        <th>Period</th>
                        <th>Students</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pools as $pool)
                        <tr>
                            <td>{{ optional($pool->course)->course_code }} {{ optional($pool->course)->course_title }}</td>
                            <td>{{ $pool->original_academic_year }} · {{ $pool->original_semester }}</td>
                            <td>{{ optional($pool->period)->name }}</td>
                            <td>{{ $pool->eligibilities_count }}</td>
                            <td class="text-end">
                                <a href="{{ route($routePrefix . 'pools.show', $pool) }}" class="btn btn-sm btn-primary">Open pool</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No resit pools yet. Publish results, open a period, then evaluate published results if needed.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
