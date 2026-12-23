@extends('layouts.app')

@section('title', 'Resit Examination Periods')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Resit Examination Periods</h3>
        <a href="{{ route($routePrefix . 'index') }}" class="btn btn-secondary btn-sm">Back to pools</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-header">Create period</div>
        <div class="card-body">
            <form method="POST" action="{{ route($routePrefix . 'periods.store') }}" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required placeholder="e.g. 2025/2026 Semester 1 Resit">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Academic year</label>
                    <input type="text" name="academic_year" class="form-control" value="{{ old('academic_year', $defaultYear) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Semester</label>
                    <input type="text" name="semester" class="form-control" value="{{ old('semester') }}" required placeholder="Semester 1">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Registration opens</label>
                    <input type="datetime-local" name="registration_opens_at" class="form-control" value="{{ old('registration_opens_at') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Registration closes</label>
                    <input type="datetime-local" name="registration_closes_at" class="form-control" value="{{ old('registration_closes_at') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Exam starts</label>
                    <input type="datetime-local" name="exam_starts_at" class="form-control" value="{{ old('exam_starts_at') }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Venue / notes</label>
                    <textarea name="venue_notes" class="form-control" rows="2">{{ old('venue_notes') }}</textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary" type="submit">Create period</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Sitting</th>
                        <th>Registration</th>
                        <th>Exam</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periods as $period)
                        <tr>
                            <td>{{ $period->name }}</td>
                            <td>{{ $period->academic_year }} · {{ $period->semester }}</td>
                            <td class="small">
                                {{ optional($period->registration_opens_at)->format('d M Y H:i') ?: '—' }}
                                →
                                {{ optional($period->registration_closes_at)->format('d M Y H:i') ?: '—' }}
                            </td>
                            <td class="small">{{ optional($period->exam_starts_at)->format('d M Y H:i') ?: '—' }}</td>
                            <td><span class="badge bg-secondary">{{ ucfirst($period->status) }}</span></td>
                            <td class="text-end">
                                @if($period->status !== 'open')
                                    <form method="POST" action="{{ route($routePrefix . 'periods.open', $period) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Open</button>
                                    </form>
                                @endif
                                @if($period->status === 'open')
                                    <form method="POST" action="{{ route($routePrefix . 'periods.close', $period) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Close</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">No periods yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
