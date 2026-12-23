@extends('layouts.app')

@section('title', 'My Resits - SIP')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">My Resits</h3>
        <a href="{{ route('sip.results') }}" class="btn btn-secondary btn-sm">My Results</a>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('info'))<div class="alert alert-info">{{ session('info') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <p class="text-muted">
        Pass mark: <strong>{{ optional($settings)->pass_mark }}</strong>.
        Fee per course: <strong>GHS {{ number_format((float) optional($settings)->resit_fee, 2) }}</strong>.
        Registration completes only after verified payment.
    </p>

    <div class="table-responsive card">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Course</th>
                    <th>Score</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($eligibilities as $row)
                    <tr>
                        <td>{{ optional($row->course)->course_code }} {{ optional($row->course)->course_title }}</td>
                        <td>{{ $row->original_final_mark }} ({{ $row->original_grade }})</td>
                        <td>{{ $row->statusLabel() }}</td>
                        <td class="text-end">
                            @if($row->registration)
                                <a href="{{ route('sip.resits.confirmation', $row->registration) }}" class="btn btn-sm btn-outline-success">Confirmation</a>
                            @elseif($row->invoice && $row->invoice->status !== 'paid')
                                <a href="{{ route('sip.payments.pay', $row->invoice) }}" class="btn btn-sm btn-warning">Pay invoice</a>
                            @elseif($row->canStartRegistration())
                                <form method="POST" action="{{ route('sip.resits.register', $row) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-primary">Register for Resit</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted">You have no resit courses.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
