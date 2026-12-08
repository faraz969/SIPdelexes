@extends('layouts.app')

@php
    function safeDisplay($value) {
        if (is_array($value)) {
            return implode(', ', array_filter($value, function($v) { 
                return !is_array($v) && !is_object($v); 
            }));
        } elseif (is_object($value)) {
            return json_encode($value);
        } else {
            return $value ?? '-';
        }
    }
@endphp

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Application Review - {{ $application->application_number }}</h3>
                <div style="display: flex; gap: 10px;">
                    <button type="button" class="btn btn-primary" onclick="printApplication()" style="display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-print"></i> Print Application
                    </button>
                    <a href="{{ route('registrar.dashboard') }}" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            @if(isset($examRecords) && $examRecords->count())
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Examination Details</h5>
                    </div>
                    <div class="card-body">
                        @foreach($examRecords as $rec)
                            <div class="mb-3" style="border:1px solid #e5e7eb; border-radius:8px; padding:12px;">
                                <div class="row">
                                    <div class="col-md-3"><strong>Exam Type:</strong> {{ $rec->exam_type }}</div>
                                    <div class="col-md-3"><strong>Sitting Exam:</strong> {{ $rec->sitting_exam }}</div>
                                    <div class="col-md-2"><strong>Year:</strong> {{ $rec->year }}</div>
                                    <div class="col-md-4"><strong>Index Number:</strong> {{ $rec->index_number }}</div>
                                </div>
                                <div class="table-responsive mt-2">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Subject</th>
                                                <th>Grade (Letter)</th>
                                                <th>Grade (Number)</th>
                                                <th>Best 6</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($rec->subjects as $row)
                                                <tr>
                                                    <td>{{ $row->subject }}</td>
                                                    <td>{{ $row->grade_letter }}</td>
                                                    <td>{{ $row->grade_number }}</td>
                                                    <td>{{ $row->is_best_six ? 'Yes' : 'No' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Application Details -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Application Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Applicant Name:</strong> {{ $application->user->name ?? '-' }}</p>
                            <p><strong>Email:</strong> {{ $application->user->email ?? '-' }}</p>
                            <p><strong>Phone:</strong> {{ $application->user->phone ?? '-' }}</p>
                            <p><strong>Application Number:</strong> {{ $application->application_number }}</p>
                            <p><strong>Academic Year:</strong> {{ safeDisplay($application->academic_year) }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Form Type:</strong> {{ ucfirst(safeDisplay($application->form_type)) }}</p>
                            <p><strong>Applicant Type:</strong> {{ ucfirst(safeDisplay($application->applicant_type)) }}</p>
                            <p><strong>Primary Department:</strong> {{ $application->department->name ?? '-' }}</p>
                            @if($application->department_ids && is_array($application->department_ids) && count($application->department_ids) > 1)
                                <p><strong>All Departments:</strong> 
                                    @php
                                        $allDepartments = \App\Models\Department::whereIn('id', $application->department_ids)->pluck('name')->toArray();
                                    @endphp
                                    {{ implode(', ', $allDepartments) }}
                                </p>
                            @endif
                            <p><strong>Submitted:</strong> {{ $application->created_at->format('M d, Y H:i') }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Workflow Status -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Workflow Status</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <h6>HOD Review</h6>
                            @if($application->hod_status === 'approved')
                                <span class="badge bg-success">Approved</span>
                            @elseif($application->hod_status === 'rejected')
                                <span class="badge bg-danger">Rejected</span>
                            @else
                                <span class="badge bg-warning">{{ ucfirst($application->hod_status) }}</span>
                            @endif
                            @if($application->hod_reviewed_at)
                                <br><small class="text-muted">{{ $application->hod_reviewed_at->format('M d, Y H:i') }}</small>
                            @endif
                            @if($application->hod_comments)
                                <div class="mt-2">
                                    <strong>HOD Comments:</strong>
                                    <p class="mb-0">{{ $application->hod_comments }}</p>
                                </div>
                            @endif
                        </div>
                       
                        <div class="col-md-4">
                            <h6>Registrar Review</h6>
                            @if($application->registrar_status === 'approved')
                                <span class="badge bg-success">Admission Approved</span>
                            @elseif($application->registrar_status === 'rejected')
                                <span class="badge bg-danger">Rejected</span>
                            @elseif($application->registrar_status === 'interview_required')
                                <span class="badge bg-warning text-dark">Interview Required</span>
                            @elseif($application->registrar_status === 'examination_required')
                                <span class="badge bg-info text-dark">Examination Required</span>
                            @else
                                <span class="badge bg-secondary">Pending</span>
                            @endif
                            @if($application->registrar_reviewed_at)
                                <br><small class="text-muted">{{ $application->registrar_reviewed_at->format('M d, Y H:i') }}</small>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Application Data -->
            @if($application->data && is_array($application->data))
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Application Form Data</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($application->data as $key => $value)
                                @if($key !== '_files' && !empty($value))
                                    <div class="col-md-6 mb-3">
                                        <strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong>
                                        <p class="mb-0">{{ safeDisplay($value) }}</p>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        @if(isset($examRecords) && $examRecords->count())
                            <hr>
                            <h5>Examination Details</h5>
                            @foreach($examRecords as $rec)
                                <div class="mb-3" style="border:1px solid #e5e7eb; border-radius:8px; padding:12px;">
                                    <div class="row">
                                        <div class="col-md-3"><strong>Exam Type:</strong> {{ $rec->exam_type }}</div>
                                        <div class="col-md-3"><strong>Sitting Exam:</strong> {{ $rec->sitting_exam }}</div>
                                        <div class="col-md-2"><strong>Year:</strong> {{ $rec->year }}</div>
                                        <div class="col-md-4"><strong>Index Number:</strong> {{ $rec->index_number }}</div>
                                    </div>
                                    <div class="table-responsive mt-2">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Subject</th>
                                                    <th>Grade (Letter)</th>
                                                    <th>Grade (Number)</th>
                                                    <th>Best 6</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($rec->subjects as $row)
                                                    <tr>
                                                        <td>{{ $row->subject }}</td>
                                                        <td>{{ $row->grade_letter }}</td>
                                                        <td>{{ $row->grade_number }}</td>
                                                        <td>{{ $row->is_best_six ? 'Yes' : 'No' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            @endif

            <!-- Uploaded Files -->
            @if(isset($application->data['_files']) && is_array($application->data['_files']))
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Uploaded Documents</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                        @foreach($application->data['_files'] as $fieldName => $fileData)
                                @if(!empty($fileData))
                                    <div class="col-md-4 mb-3">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-title">{{ ucfirst(str_replace('_', ' ', $fieldName)) }}</h6>
                                                <p class="card-text small text-muted">
                                                    @if(is_array($fileData))
                                                        {{ count($fileData) }} file(s)
                                                   
                                                    @endif
                                                </p>
                                                @if(is_array($fileData))
                                                    @foreach($fileData as $file)
                                                        @if(isset($file['file']))
                                                            <a href="{{ asset('storage/' . $file['file']) }}" target="_blank" class="btn btn-sm btn-primary mb-1">View File</a><br>
                                                            @if(preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file['file']))
                                                                 <img src="{{ asset('storage/'.$file['file']) }}" alt="Official Transcript" style="max-width: 100%; margin-top: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                                             @endif
                                                        @else
                                                            <a href="{{ asset('storage/' . $file) }}" target="_blank" class="btn btn-sm btn-primary mb-1">View File</a><br>
                                                            @if(preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file))
                                                                 <img src="{{ asset('storage/'.$file) }}" alt="Official Transcript" style="max-width: 100%; margin-top: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                                             @endif
                                                        @endif
                                                    @endforeach
                                                @else
                                                    <a href="{{ asset('storage/' . $fileData) }}" target="_blank" class="btn btn-sm btn-primary">View File</a>
                                                    @if(preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $fileData))
                                                                 <img src="{{ asset('storage/'.$fileData) }}" alt="Official Transcript" style="max-width: 100%; margin-top: 10px; border: 1px solid #ddd; border-radius: 4px;">
                                                             @endif
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Registrar Review Section -->
            @php
                $registrarCanAct = $application->hod_status === 'approved'
                    && in_array($application->registrar_status, \App\Models\Application::REGISTRAR_ACTIONABLE, true);
            @endphp
            @if($registrarCanAct)
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Registrar Review</h5>
                    </div>
                    <div class="card-body">
                        @if($application->registrar_status === 'interview_required')
                            <div class="alert alert-info">
                                <strong>Interview Required</strong>
                                @if($application->interview_scheduled_at)
                                    — {{ $application->interview_scheduled_at }}
                                @endif
                                @if($application->interview_details)
                                    <div class="mt-1">{{ $application->interview_details }}</div>
                                @endif
                                <div class="small mt-2">After the interview, use <em>Admission Approved</em> below to issue the admission letter.</div>
                            </div>
                        @elseif($application->registrar_status === 'examination_required')
                            <div class="alert alert-info">
                                <strong>Examination Required</strong>
                                @if($application->examination_scheduled_at)
                                    — {{ $application->examination_scheduled_at }}
                                @endif
                                @if($application->examination_details)
                                    <div class="mt-1">{{ $application->examination_details }}</div>
                                @endif
                                <div class="small mt-2">After the examination, use <em>Admission Approved</em> below to issue the admission letter.</div>
                            </div>
                        @endif

                        <div class="border rounded p-3 mb-3">
                            <h6 class="mb-3">Interview Required</h6>
                            <form method="POST" action="{{ route('registrar.applications.require-interview', $application->id) }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Interview Date / Time <span class="text-danger">*</span></label>
                                    <input type="text" name="interview_scheduled_at" class="form-control" required
                                           value="{{ old('interview_scheduled_at', $application->interview_scheduled_at) }}"
                                           placeholder="e.g., 15 Dec 2026 at 10:00 AM">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Interview Details <span class="text-danger">*</span></label>
                                    <textarea name="interview_details" class="form-control" rows="3" required
                                              placeholder="Venue, what to bring, contact person...">{{ old('interview_details', $application->interview_details) }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Comments (Optional)</label>
                                    <textarea name="comments" class="form-control" rows="2">{{ old('comments') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-warning"
                                        onclick="return confirm('Set Interview Required and send SMS to the applicant?');">
                                    <i class="fas fa-comments"></i> Interview Required (Send SMS)
                                </button>
                            </form>
                        </div>

                        <div class="border rounded p-3 mb-3">
                            <h6 class="mb-3">Examination Required</h6>
                            <form method="POST" action="{{ route('registrar.applications.require-examination', $application->id) }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Examination Date / Time <span class="text-danger">*</span></label>
                                    <input type="text" name="examination_scheduled_at" class="form-control" required
                                           value="{{ old('examination_scheduled_at', $application->examination_scheduled_at) }}"
                                           placeholder="e.g., 18 Dec 2026 at 9:00 AM">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Examination Details <span class="text-danger">*</span></label>
                                    <textarea name="examination_details" class="form-control" rows="3" required
                                              placeholder="Venue, subjects, duration, what to bring...">{{ old('examination_details', $application->examination_details) }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Comments (Optional)</label>
                                    <textarea name="comments" class="form-control" rows="2">{{ old('comments') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-info text-white"
                                        onclick="return confirm('Set Examination Required and send SMS to the applicant?');">
                                    <i class="fas fa-file-alt"></i> Examination Required (Send SMS)
                                </button>
                            </form>
                        </div>

                        <div class="border rounded border-success p-3 mb-3">
                            <h6 class="mb-3">Admission Approved (Final)</h6>
                            <p class="small text-muted">Creates the SIP account and generates the admission letter. Use this after any required interview/exam is completed, or for direct admission.</p>
                            <form method="POST" action="{{ route('registrar.applications.approve', $application->id) }}" id="approveForm">
                                @csrf
                                <div class="mb-3">
                                    <label for="level" class="form-label">Student Level <span class="text-danger">*</span></label>
                                    <select class="form-select @error('level') is-invalid @enderror" id="level" name="level" required>
                                        <option value="">-- Select Level --</option>
                                        @foreach(\App\Models\Student::LEVELS as $levelOption)
                                            <option value="{{ $levelOption }}" {{ old('level', '100') == $levelOption ? 'selected' : '' }}>
                                                Level {{ $levelOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">This level is attached to the student and used for course packages and exam PINs.</small>
                                    @error('level')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="offer_type" class="form-label">Admission Offer Type <span class="text-danger">*</span></label>
                                    <select class="form-select @error('offer_type') is-invalid @enderror" id="offer_type" name="offer_type" required>
                                        @foreach(\App\Models\AdmissionFormData::OFFER_TYPES as $type)
                                            <option value="{{ $type }}" {{ old('offer_type', 'regular') === $type ? 'selected' : '' }}>
                                                {{ ucfirst(str_replace('-', ' ', $type)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">This controls the wording on the student admission letter.</small>
                                    @error('offer_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3" id="conditionalSubjectWrapper" style="display: none;">
                                    <label for="conditional_subject" class="form-label">Subject <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('conditional_subject') is-invalid @enderror"
                                           id="conditional_subject" name="conditional_subject"
                                           value="{{ old('conditional_subject') }}"
                                           placeholder="e.g., Core Mathematics">
                                    <small class="text-muted">Required for Conditional offers. Shown as the WASSCE re-sit subject on the admission letter.</small>
                                    @error('conditional_subject')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="approve_comments" class="form-label">Comments (Optional)</label>
                                    <textarea class="form-control" id="approve_comments" name="comments" rows="3" placeholder="Add any comments for approval...">{{ old('comments') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-success"
                                        onclick="return confirm('Approve admission and generate the admission letter now?');">
                                    <i class="fas fa-check"></i> Admission Approved
                                </button>
                            </form>
                        </div>

                        <script>
                            (function () {
                                const offerType = document.getElementById('offer_type');
                                const subjectWrapper = document.getElementById('conditionalSubjectWrapper');
                                const subjectInput = document.getElementById('conditional_subject');

                                function syncSubjectField() {
                                    const isConditional = offerType && offerType.value === 'conditional';
                                    if (subjectWrapper) {
                                        subjectWrapper.style.display = isConditional ? 'block' : 'none';
                                    }
                                    if (subjectInput) {
                                        subjectInput.required = isConditional;
                                        if (!isConditional) {
                                            subjectInput.value = '';
                                        }
                                    }
                                }

                                if (offerType) {
                                    offerType.addEventListener('change', syncSubjectField);
                                    syncSubjectField();
                                }
                            })();
                        </script>

                        <form method="POST" action="{{ route('registrar.applications.reject', $application->id) }}">
                            @csrf
                            <div class="mb-3">
                                <label for="reject_comments" class="form-label">Rejection Comments (Required)</label>
                                <textarea class="form-control" id="reject_comments" name="comments" rows="3" placeholder="Please provide reason for rejection..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger">Reject Application</button>
                        </form>
                    </div>
                </div>
            @elseif($application->hod_status !== 'approved')
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Review Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-warning">
                            <strong>Cannot Review:</strong> This application has not been approved by HOD yet. 
                            You can only review applications that have been approved by the Head of Department.
                        </div>
                    </div>
                </div>
            @else
                <!-- Show Previous Review -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Previous Review</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Status:</strong> 
                                    @if($application->registrar_status === 'approved')
                                        <span class="badge bg-success">Admission Approved</span>
                                    @elseif($application->registrar_status === 'rejected')
                                        <span class="badge bg-danger">Rejected</span>
                                    @elseif($application->registrar_status === 'interview_required')
                                        <span class="badge bg-warning text-dark">Interview Required</span>
                                    @elseif($application->registrar_status === 'examination_required')
                                        <span class="badge bg-info text-dark">Examination Required</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $application->registrarStatusLabel() }}</span>
                                    @endif
                                </p>
                                <p><strong>Reviewed At:</strong> {{ $application->registrar_reviewed_at ? $application->registrar_reviewed_at->format('M d, Y H:i') : '-' }}</p>
                                @if($application->interview_scheduled_at)
                                    <p><strong>Interview:</strong> {{ $application->interview_scheduled_at }}</p>
                                    @if($application->interview_details)
                                        <p class="small text-muted">{{ $application->interview_details }}</p>
                                    @endif
                                @endif
                                @if($application->examination_scheduled_at)
                                    <p><strong>Examination:</strong> {{ $application->examination_scheduled_at }}</p>
                                    @if($application->examination_details)
                                        <p class="small text-muted">{{ $application->examination_details }}</p>
                                    @endif
                                @endif
                                @if($application->registrar_status === 'approved' && empty($student))
                                    <div class="alert alert-danger mb-0 mt-2">
                                        <strong>SIP student missing.</strong>
                                        Re-admission did not finish (often because the ERP program name does not exist).
                                        Use <em>Complete Re-admission</em> below after creating the program in ERP.
                                    </div>
                                @endif
                                @if($application->registrar_status === 'approved' && isset($admissionFormData) && $admissionFormData)
                                    <p><strong>Current Offer Type:</strong>
                                        <span class="badge bg-info">{{ ucfirst(str_replace('-', ' ', $admissionFormData->offer_type ?? 'regular')) }}</span>
                                    </p>
                                    @if(($admissionFormData->offer_type ?? '') === 'conditional')
                                        <p><strong>Conditional Subject:</strong> {{ $admissionFormData->conditional_subject ?? '-' }}</p>
                                    @endif
                                    @if(isset($student) && $student)
                                        <p><strong>Student Level:</strong> {{ $student->level ?? '-' }}</p>
                                        <p><strong>Current Program:</strong> {{ optional($student->program)->name ?? '-' }}</p>
                                        <p><strong>Student ID:</strong> {{ $student->student_id ?? '-' }}</p>
                                        <p><strong>Offer Accepted:</strong>
                                            @if($admissionFormData->offer_accepted_at)
                                                <span class="badge bg-success">Yes</span>
                                                <small class="text-muted">({{ $admissionFormData->offer_accepted_at->format('M d, Y H:i') }})</small>
                                            @else
                                                <span class="badge bg-warning text-dark">Not yet</span>
                                            @endif
                                        </p>
                                    @endif
                                @endif
                            </div>
                            <div class="col-md-6">
                                @if($application->registrar_comments)
                                    <p><strong>Comments:</strong></p>
                                    <p style="white-space: pre-wrap;">{{ $application->registrar_comments }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if(!empty($needsReadmit))
                    @php
                        $pendingProgramId = old(
                            'program_id',
                            $pendingReadmit['program_id']
                                ?? optional(($application->getSelectedPrograms()->first()))->id
                        );
                        $pendingLevel = old('level', $pendingReadmit['level'] ?? '100');
                        $pendingOffer = old('offer_type', $pendingReadmit['offer_type'] ?? 'regular');
                        $pendingSubject = old('conditional_subject', $pendingReadmit['conditional_subject'] ?? '');
                    @endphp
                    <div class="card mt-3 border-danger">
                        <div class="card-header bg-danger text-white">
                            <h5 class="mb-0">Complete Re-admission</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-danger">
                                This application is approved, but there is <strong>no SIP student</strong>.
                                The previous student was deleted during a program change, and ERP create failed
                                (e.g. program not found in ERP).
                                @if(!empty($pendingReadmit['error']))
                                    <br><strong>Last error:</strong> {{ $pendingReadmit['error'] }}
                                @endif
                            </div>
                            <p class="text-muted">
                                Create the correct program in ERP first, then submit this form to recreate the SIP + ERP student and admission letter.
                            </p>
                            <form method="POST" action="{{ route('registrar.applications.change-program', $application->id) }}">
                                @csrf
                                <div class="mb-3">
                                    <label for="recover_program_id" class="form-label">Program <span class="text-danger">*</span></label>
                                    <select class="form-select @error('program_id') is-invalid @enderror" id="recover_program_id" name="program_id" required>
                                        <option value="">-- Select Program --</option>
                                        @foreach(($programs ?? collect()) as $programOption)
                                            <option value="{{ $programOption->id }}"
                                                {{ (int) $pendingProgramId === (int) $programOption->id ? 'selected' : '' }}>
                                                {{ $programOption->name }}
                                                @if($programOption->department)
                                                    ({{ $programOption->department->name }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('program_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="recover_level" class="form-label">Student Level</label>
                                    <select class="form-select" id="recover_level" name="level">
                                        @foreach(\App\Models\Student::LEVELS as $levelOption)
                                            <option value="{{ $levelOption }}" {{ $pendingLevel == $levelOption ? 'selected' : '' }}>
                                                Level {{ $levelOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="recover_offer_type" class="form-label">Offer Type</label>
                                    <select class="form-select" id="recover_offer_type" name="offer_type">
                                        @foreach(\App\Models\AdmissionFormData::OFFER_TYPES as $type)
                                            <option value="{{ $type }}" {{ $pendingOffer === $type ? 'selected' : '' }}>
                                                {{ ucfirst(str_replace('-', ' ', $type)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3" id="recoverConditionalSubjectWrapper" style="display: none;">
                                    <label for="recover_conditional_subject" class="form-label">Conditional Subject</label>
                                    <input type="text" class="form-control" id="recover_conditional_subject" name="conditional_subject"
                                           value="{{ $pendingSubject }}" placeholder="e.g., Core Mathematics">
                                </div>
                                <div class="mb-3">
                                    <label for="recover_comments" class="form-label">Comments</label>
                                    <textarea class="form-control" id="recover_comments" name="comments" rows="2">{{ old('comments') }}</textarea>
                                </div>
                                <button type="submit" class="btn btn-danger"
                                        onclick="return confirm('Create the SIP and ERP student for this approved application now?');">
                                    <i class="fas fa-user-plus"></i> Complete Re-admission
                                </button>
                            </form>
                            <script>
                                (function () {
                                    const offerType = document.getElementById('recover_offer_type');
                                    const subjectWrapper = document.getElementById('recoverConditionalSubjectWrapper');
                                    const subjectInput = document.getElementById('recover_conditional_subject');
                                    function syncSubjectField() {
                                        const isConditional = offerType && offerType.value === 'conditional';
                                        if (subjectWrapper) subjectWrapper.style.display = isConditional ? 'block' : 'none';
                                        if (subjectInput) {
                                            subjectInput.required = isConditional;
                                            if (!isConditional) subjectInput.value = '';
                                        }
                                    }
                                    if (offerType) {
                                        offerType.addEventListener('change', syncSubjectField);
                                        syncSubjectField();
                                    }
                                })();
                            </script>
                        </div>
                    </div>
                @elseif($application->registrar_status === 'approved' && isset($admissionFormData) && $admissionFormData && isset($student) && $student)
                    <div class="card mt-3">
                        <div class="card-header">
                            <h5 class="mb-0">Reissue Admission Letter</h5>
                        </div>
                        <div class="card-body">
                            <p class="text-muted mb-3">
                                Use this if the wrong offer type was issued (e.g. Conditional → Regular).
                                The student’s SIP/ERP account is kept; only the letter wording (and optional level) is updated.
                            </p>
                            <form method="POST" action="{{ route('registrar.applications.reissue-offer', $application->id) }}" id="reissueOfferForm">
                                @csrf
                                <div class="mb-3">
                                    <label for="reissue_level" class="form-label">Student Level <span class="text-danger">*</span></label>
                                    <select class="form-select @error('level') is-invalid @enderror" id="reissue_level" name="level" required>
                                        @foreach(\App\Models\Student::LEVELS as $levelOption)
                                            <option value="{{ $levelOption }}" {{ old('level', $student->level ?? '100') == $levelOption ? 'selected' : '' }}>
                                                Level {{ $levelOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('level')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="reissue_offer_type" class="form-label">Admission Offer Type <span class="text-danger">*</span></label>
                                    <select class="form-select @error('offer_type') is-invalid @enderror" id="reissue_offer_type" name="offer_type" required>
                                        @foreach(\App\Models\AdmissionFormData::OFFER_TYPES as $type)
                                            <option value="{{ $type }}" {{ old('offer_type', $admissionFormData->offer_type ?? 'regular') === $type ? 'selected' : '' }}>
                                                {{ ucfirst(str_replace('-', ' ', $type)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">This controls the wording on the student admission letter.</small>
                                    @error('offer_type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3" id="reissueConditionalSubjectWrapper" style="display: none;">
                                    <label for="reissue_conditional_subject" class="form-label">Subject <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('conditional_subject') is-invalid @enderror"
                                           id="reissue_conditional_subject" name="conditional_subject"
                                           value="{{ old('conditional_subject', $admissionFormData->conditional_subject) }}"
                                           placeholder="e.g., Core Mathematics">
                                    <small class="text-muted">Required for Conditional offers.</small>
                                    @error('conditional_subject')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="reissue_comments" class="form-label">Comments (Optional)</label>
                                    <textarea class="form-control" id="reissue_comments" name="comments" rows="2"
                                              placeholder="Reason for reissue...">{{ old('comments') }}</textarea>
                                </div>
                                <div class="form-check mb-3">
                                    <input type="hidden" name="require_reaccept" value="0">
                                    <input class="form-check-input" type="checkbox" value="1" id="require_reaccept" name="require_reaccept" checked>
                                    <label class="form-check-label" for="require_reaccept">
                                        Require student to accept the new offer again
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-primary"
                                        onclick="return confirm('Reissue the admission letter with the selected offer type?');">
                                    <i class="fas fa-redo"></i> Reissue Admission Letter
                                </button>
                            </form>

                            <script>
                                (function () {
                                    const offerType = document.getElementById('reissue_offer_type');
                                    const subjectWrapper = document.getElementById('reissueConditionalSubjectWrapper');
                                    const subjectInput = document.getElementById('reissue_conditional_subject');

                                    function syncSubjectField() {
                                        const isConditional = offerType && offerType.value === 'conditional';
                                        if (subjectWrapper) {
                                            subjectWrapper.style.display = isConditional ? 'block' : 'none';
                                        }
                                        if (subjectInput) {
                                            subjectInput.required = isConditional;
                                            if (!isConditional) {
                                                subjectInput.value = '';
                                            }
                                        }
                                    }

                                    if (offerType) {
                                        offerType.addEventListener('change', syncSubjectField);
                                        syncSubjectField();
                                    }
                                })();
                            </script>
                        </div>
                    </div>

                    <div class="card mt-3 border-warning">
                        <div class="card-header bg-warning">
                            <h5 class="mb-0">Change Program (Re-admit)</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-warning">
                                <strong>Warning:</strong> Changing the program deletes the current SIP student
                                (invoices, registrations, downloads) and the ERP student, then re-admits them
                                on the new program with a new ERP record and new login PIN.
                                Completed payments block this action.
                            </div>
                            <form method="POST" action="{{ route('registrar.applications.change-program', $application->id) }}" id="changeProgramForm">
                                @csrf
                                <div class="mb-3">
                                    <label for="change_program_id" class="form-label">New Program <span class="text-danger">*</span></label>
                                    <select class="form-select @error('program_id') is-invalid @enderror" id="change_program_id" name="program_id" required>
                                        <option value="">-- Select Program --</option>
                                        @foreach(($programs ?? collect()) as $programOption)
                                            <option value="{{ $programOption->id }}"
                                                {{ (int) old('program_id', $student->program_id) === (int) $programOption->id ? 'selected' : '' }}>
                                                {{ $programOption->name }}
                                                @if($programOption->department)
                                                    ({{ $programOption->department->name }})
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('program_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="mb-3">
                                    <label for="change_level" class="form-label">Student Level</label>
                                    <select class="form-select" id="change_level" name="level">
                                        @foreach(\App\Models\Student::LEVELS as $levelOption)
                                            <option value="{{ $levelOption }}" {{ old('level', $student->level ?? '100') == $levelOption ? 'selected' : '' }}>
                                                Level {{ $levelOption }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="change_offer_type" class="form-label">Offer Type</label>
                                    <select class="form-select" id="change_offer_type" name="offer_type">
                                        @foreach(\App\Models\AdmissionFormData::OFFER_TYPES as $type)
                                            <option value="{{ $type }}" {{ old('offer_type', $admissionFormData->offer_type ?? 'regular') === $type ? 'selected' : '' }}>
                                                {{ ucfirst(str_replace('-', ' ', $type)) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-3" id="changeConditionalSubjectWrapper" style="display: none;">
                                    <label for="change_conditional_subject" class="form-label">Conditional Subject</label>
                                    <input type="text" class="form-control" id="change_conditional_subject" name="conditional_subject"
                                           value="{{ old('conditional_subject', $admissionFormData->conditional_subject) }}"
                                           placeholder="e.g., Core Mathematics">
                                </div>
                                <div class="mb-3">
                                    <label for="change_comments" class="form-label">Reason / Comments</label>
                                    <textarea class="form-control" id="change_comments" name="comments" rows="2"
                                              placeholder="Why is the program being changed?">{{ old('comments') }}</textarea>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input @error('confirm_readmit') is-invalid @enderror"
                                           type="checkbox" value="1" id="confirm_readmit" name="confirm_readmit" required>
                                    <label class="form-check-label" for="confirm_readmit">
                                        I understand the current student will be deleted and re-admitted on the new program (SIP + ERP).
                                    </label>
                                    @error('confirm_readmit')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button type="submit" class="btn btn-warning"
                                        onclick="return confirm('This will DELETE the current SIP and ERP student and re-admit them on the new program. Continue?');">
                                    <i class="fas fa-exchange-alt"></i> Change Program &amp; Re-admit
                                </button>
                            </form>
                            <script>
                                (function () {
                                    const offerType = document.getElementById('change_offer_type');
                                    const subjectWrapper = document.getElementById('changeConditionalSubjectWrapper');
                                    const subjectInput = document.getElementById('change_conditional_subject');
                                    function syncSubjectField() {
                                        const isConditional = offerType && offerType.value === 'conditional';
                                        if (subjectWrapper) subjectWrapper.style.display = isConditional ? 'block' : 'none';
                                        if (subjectInput) {
                                            subjectInput.required = isConditional;
                                            if (!isConditional) subjectInput.value = '';
                                        }
                                    }
                                    if (offerType) {
                                        offerType.addEventListener('change', syncSubjectField);
                                        syncSubjectField();
                                    }
                                })();
                            </script>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
        </div>
    </div>
</div>

<script>
// Print Application Function
function printApplication() {
  const printBtn = event.target.closest('button');
  if (printBtn) printBtn.style.display = 'none';
  
  window.print();
  
  setTimeout(() => {
    if (printBtn) printBtn.style.display = 'flex';
  }, 100);
}

// Add print-specific styles
const style = document.createElement('style');
style.textContent = `
  @media print {
    .btn, button, .alert, nav, .navbar, .sidebar {
      display: none !important;
    }
    
    body {
      margin: 0;
      padding: 10px;
      font-size: 11pt;
    }
    
    .container, .row, .col-md-12 {
      margin: 0 !important;
      padding: 0 !important;
      max-width: 100% !important;
      width: 100% !important;
    }
    
    .card {
      page-break-inside: avoid;
      border: 1px solid #ddd !important;
      box-shadow: none !important;
      margin-bottom: 10px !important;
    }
    
    .card-body {
      padding: 15px !important;
    }
    
    .card-header {
      background-color: #f8f9fa !important;
      border-bottom: 1px solid #ddd !important;
      padding: 10px 15px !important;
    }
    
    h3, h5 {
      page-break-after: avoid;
      margin-top: 0 !important;
      margin-bottom: 10px !important;
    }
    
    .mb-4, .mb-3, .mb-2 {
      margin-bottom: 10px !important;
    }
    
    .d-flex {
      display: block !important;
    }
    
    img {
      max-width: 250px !important;
      max-height: 300px !important;
      page-break-inside: avoid;
      display: block !important;
    }
    
    /* Hide file links in print - only show image previews */
    a[href*="storage/"] {
      display: none !important;
    }
    
    /* Hide file sections that don't have images */
    .mb-2:not(:has(img)) {
      display: none !important;
    }
    
    /* Remove extra spacing */
    * {
      page-break-before: auto !important;
    }
  }
`;
document.head.appendChild(style);
</script>

@endsection