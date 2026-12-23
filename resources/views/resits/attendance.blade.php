@extends('layouts.app')

@section('title', 'Resit Attendance List')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between mb-3 no-print">
        <h3 class="mb-0">Attendance list</h3>
        <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button>
    </div>
    <p>
        <strong>{{ optional($pool->course)->course_code }} {{ optional($pool->course)->course_title }}</strong><br>
        {{ optional($pool->period)->name }}
        · Exam: {{ optional(optional($pool->period)->exam_starts_at)->format('d M Y H:i') ?: 'TBA' }}<br>
        {{ optional($pool->period)->venue_notes }}
    </p>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>#</th>
                <th>Student ID</th>
                <th>Name</th>
                <th>Confirmation</th>
                <th>Attendance</th>
                <th>Signature</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ optional($row->student)->student_id }}</td>
                    <td>{{ optional(optional($row->student)->user)->name }}</td>
                    <td>{{ optional($row->registration)->confirmation_number }}</td>
                    <td>{{ ucfirst(optional($row->registration)->attendance ?: 'pending') }}</td>
                    <td style="width: 180px;"></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
