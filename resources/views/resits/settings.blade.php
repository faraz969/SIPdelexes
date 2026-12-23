@extends('layouts.app')

@section('title', 'Resit Settings')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Resit Settings</h3>
        <a href="{{ route($dashboardRoute) }}" class="btn btn-secondary btn-sm">Back</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="card-body">
            <p class="text-muted">
                These values are used when results are published and when a student registers for a resit.
                Existing invoices keep the fee that was charged at the time they were issued.
            </p>
            <form method="POST" action="{{ route($routePrefix . 'settings.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label class="form-label">Pass mark</label>
                    <input type="number" step="0.01" min="0" max="100" name="pass_mark" class="form-control @error('pass_mark') is-invalid @enderror"
                           value="{{ old('pass_mark', $settings->pass_mark) }}" required>
                    <small class="text-muted">Students with a published final mark below this value become eligible for resit.</small>
                    @error('pass_mark')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Resit fee (GHS)</label>
                    <input type="number" step="0.01" min="0" name="resit_fee" class="form-control @error('resit_fee') is-invalid @enderror"
                           value="{{ old('resit_fee', number_format((float) $settings->resit_fee, 2, '.', '')) }}" required>
                    <small class="text-muted">Charged per course when the student clicks Register for Resit. Set to 0 to register without payment.</small>
                    @error('resit_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Resit type</label>
                    <select name="resit_mode" class="form-select @error('resit_mode') is-invalid @enderror" required>
                        <option value="exam_only" {{ old('resit_mode', $settings->resit_mode) === 'exam_only' ? 'selected' : '' }}>Exam only (keep original class mark)</option>
                        <option value="full_course" {{ old('resit_mode', $settings->resit_mode) === 'full_course' ? 'selected' : '' }}>Full course (class and exam marks re-entered)</option>
                    </select>
                    @error('resit_mode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="grades_capped" id="grades_capped" value="1"
                           {{ old('grades_capped', $settings->grades_capped) ? 'checked' : '' }}>
                    <label class="form-check-label" for="grades_capped">Cap resit grades</label>
                </div>

                <div class="mb-4">
                    <label class="form-label">Cap grade</label>
                    <select name="cap_grade" class="form-select @error('cap_grade') is-invalid @enderror">
                        @foreach($grades as $grade)
                            <option value="{{ $grade }}" {{ old('cap_grade', $settings->cap_grade) === $grade ? 'selected' : '' }}>{{ $grade }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted">Used only when grade capping is enabled. A higher resit mark is recorded at this grade’s maximum mark.</small>
                    @error('cap_grade')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn btn-primary">Save Settings</button>
                <a href="{{ route($routePrefix . 'index') }}" class="btn btn-outline-secondary">Resit Pools</a>
            </form>
        </div>
    </div>
</div>
@endsection
