@extends('layouts.app')

@section('title', 'Resit Confirmation')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between mb-3 no-print">
        <h3 class="mb-0">Resit Examination Confirmation</h3>
        <div>
            <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
            <a href="{{ route('sip.resits.index') }}" class="btn btn-secondary btn-sm">Back</a>
        </div>
    </div>

    @if(session('success'))<div class="alert alert-success no-print">{{ session('success') }}</div>@endif

    <div class="card">
        <div class="card-body">
            <p><strong>Confirmation No:</strong> {{ $registration->confirmation_number }}</p>
            <p><strong>Student:</strong> {{ $student->user->name ?? '' }} ({{ $student->student_id }})</p>
            <p><strong>Course:</strong> {{ optional($eligibility->course)->course_code }} {{ optional($eligibility->course)->course_title }}</p>
            <p><strong>Period:</strong> {{ optional($eligibility->period)->name }}</p>
            <p><strong>Exam:</strong> {{ optional(optional($eligibility->period)->exam_starts_at)->format('d M Y H:i') ?: 'To be advised' }}</p>
            <p><strong>Venue / notes:</strong> {{ optional($eligibility->period)->venue_notes ?: '—' }}</p>
            <p><strong>Registered:</strong> {{ optional($registration->registered_at)->format('d M Y H:i') }}</p>
            <p class="mb-0 text-muted small">Keep this confirmation for the examination. Original course result remains on your academic record.</p>
        </div>
    </div>
</div>
@endsection
