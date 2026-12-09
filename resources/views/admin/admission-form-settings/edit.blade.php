@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>Admission Form Defaults</h4>
                </div>

                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @php
                        $editRoute = $editRoute ?? 'admin.admission-form-settings.edit';
                        $updateRoute = $updateRoute ?? 'admin.admission-form-settings.update';
                        $previewRoute = $previewRoute ?? 'admin.admission-form-settings.preview';
                        $dashboardRoute = $dashboardRoute ?? 'admin.dashboard';
                    @endphp
                    <form method="GET" action="{{ route($editRoute) }}" class="mb-3">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Existing Academic Years</label>
                                <select name="academic_year" class="form-select" onchange="this.form.submit()">
                                    <option value="">-- Select Academic Year --</option>
                                    @foreach($availableYears as $year)
                                        <option value="{{ $year }}" {{ ($academicYear ?? '') === $year ? 'selected' : '' }}>
                                            {{ $year }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Select an existing academic year to edit its defaults, or enter a new one below.</small>
                            </div>
                        </div>
                    </form>

                    <div class="card border-info mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-2">Preview Admission Letter</h5>
                            <p class="text-muted small mb-3">
                                Opens a sample letter using the <strong>saved</strong> defaults for this academic year
                                (fees, dates, banks, signature, and letter text). Save changes before previewing.
                            </p>
                            <form method="GET" action="{{ route($previewRoute) }}" target="_blank" class="row g-2 align-items-end">
                                <input type="hidden" name="academic_year" value="{{ $academicYear ?? $settings->academic_year }}">
                                <div class="col-md-4">
                                    <label class="form-label">Offer type</label>
                                    <select name="offer_type" id="preview_offer_type" class="form-select">
                                        @foreach(\App\Models\AdmissionFormData::OFFER_TYPES as $type)
                                            <option value="{{ $type }}">{{ ucfirst(str_replace('-', ' ', $type)) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4" id="previewConditionalSubjectWrap" style="display:none;">
                                    <label class="form-label">Conditional subject</label>
                                    <input type="text" name="conditional_subject" class="form-control"
                                           value="Core Mathematics" placeholder="e.g., Core Mathematics">
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-info text-white">
                                        <i class="fas fa-eye"></i> Preview Letter
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <script>
                        (function () {
                            const typeEl = document.getElementById('preview_offer_type');
                            const wrap = document.getElementById('previewConditionalSubjectWrap');
                            function sync() {
                                if (!typeEl || !wrap) return;
                                wrap.style.display = typeEl.value === 'conditional' ? 'block' : 'none';
                            }
                            if (typeEl) {
                                typeEl.addEventListener('change', sync);
                                sync();
                            }
                        })();
                    </script>

                    <form action="{{ route($updateRoute) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="academic_year" class="form-label">Academic Year</label>
                            <input type="text" class="form-control @error('academic_year') is-invalid @enderror"
                                   id="academic_year" name="academic_year"
                                   value="{{ old('academic_year', $academicYear ?? $settings->academic_year) }}"
                                   placeholder="e.g., 2024/2025">
                            @error('academic_year')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="level" class="form-label">Level</label>
                            <input type="text" class="form-control @error('level') is-invalid @enderror"
                                   id="level" name="level"
                                   value="{{ old('level', $settings->level) }}"
                                   placeholder="e.g., 100">
                            <small class="form-text text-muted">Shown on the admission letter, e.g. “admission to level 100”.</small>
                            @error('level')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="minimum_fee_percentage" class="form-label">Minimum Fee %</label>
                                <input type="number" step="0.01" min="0" max="100"
                                       class="form-control @error('minimum_fee_percentage') is-invalid @enderror"
                                       id="minimum_fee_percentage" name="minimum_fee_percentage"
                                       value="{{ old('minimum_fee_percentage', $settings->minimum_fee_percentage) }}">
                                @error('minimum_fee_percentage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="balance_percentage" class="form-label">Balance %</label>
                                <input type="number" step="0.01" min="0" max="100"
                                       class="form-control @error('balance_percentage') is-invalid @enderror"
                                       id="balance_percentage" name="balance_percentage"
                                       value="{{ old('balance_percentage', $settings->balance_percentage) }}">
                                @error('balance_percentage')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="paid_fees_by_date" class="form-label">Paid Fees By Date</label>
                                <input type="text" class="form-control @error('paid_fees_by_date') is-invalid @enderror"
                                       id="paid_fees_by_date" name="paid_fees_by_date"
                                       value="{{ old('paid_fees_by_date', $settings->paid_fees_by_date) }}"
                                       placeholder="e.g., 30th September, 2025">
                                @error('paid_fees_by_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="registration_begins" class="form-label">Registration Begins</label>
                                <input type="text" class="form-control @error('registration_begins') is-invalid @enderror"
                                       id="registration_begins" name="registration_begins"
                                       value="{{ old('registration_begins', $settings->registration_begins) }}"
                                       placeholder="e.g., 1st October, 2025">
                                @error('registration_begins')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="orientation_new_students" class="form-label">Orientation for New Students</label>
                                <input type="text" class="form-control @error('orientation_new_students') is-invalid @enderror"
                                       id="orientation_new_students" name="orientation_new_students"
                                       value="{{ old('orientation_new_students', $settings->orientation_new_students) }}"
                                       placeholder="e.g., 5th October, 2025">
                                @error('orientation_new_students')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="faculty_orientation" class="form-label">Faculty Orientation</label>
                                <input type="text" class="form-control @error('faculty_orientation') is-invalid @enderror"
                                       id="faculty_orientation" name="faculty_orientation"
                                       value="{{ old('faculty_orientation', $settings->faculty_orientation) }}"
                                       placeholder="e.g., 6th October, 2025">
                                @error('faculty_orientation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="lectures_begin" class="form-label">Lectures Begin</label>
                                <input type="text" class="form-control @error('lectures_begin') is-invalid @enderror"
                                       id="lectures_begin" name="lectures_begin"
                                       value="{{ old('lectures_begin', $settings->lectures_begin) }}"
                                       placeholder="e.g., 10th October, 2025">
                                @error('lectures_begin')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr>
                        <h5 class="mb-3">Registrar Details</h5>
                        <p class="text-muted small">These appear on the student admission form (offer letter).</p>

                        <div class="mb-3">
                            <label for="registrar_name" class="form-label">Registrar Name</label>
                            <input type="text" class="form-control @error('registrar_name') is-invalid @enderror"
                                   id="registrar_name" name="registrar_name"
                                   value="{{ old('registrar_name', $settings->registrar_name) }}"
                                   placeholder="e.g., A TEYE ABERMOR">
                            @error('registrar_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="registrar_title" class="form-label">Registrar Title</label>
                            <input type="text" class="form-control @error('registrar_title') is-invalid @enderror"
                                   id="registrar_title" name="registrar_title"
                                   value="{{ old('registrar_title', $settings->registrar_title) }}"
                                   placeholder="e.g., Deputy Registrar">
                            <small class="form-text text-muted">Shown under the registrar name on the admission letter.</small>
                            @error('registrar_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="registrar_signature" class="form-label">Registrar Signature</label>
                            @if($settings->registrar_signature)
                                <div class="mb-2">
                                    <img src="{{ $settings->registrarSignatureSrc() }}" alt="Current registrar signature" style="max-height: 80px; max-width: 220px;" class="img-thumbnail">
                                    <br><small class="text-muted">Current signature</small>
                                </div>
                            @endif
                            <input type="file" class="form-control @error('registrar_signature') is-invalid @enderror"
                                   id="registrar_signature" name="registrar_signature" accept="image/*">
                            <small class="form-text text-muted">Accepted formats: JPEG, PNG, JPG, GIF, SVG, WEBP. Max size: 2MB. Leave empty to keep the current signature.</small>
                            @error('registrar_signature')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr>
                        <h5 class="mb-2">Admission Letter Text</h5>
                        @php $lc = $letterContent ?? \App\Support\AdmissionLetterContent::defaults(); @endphp
                        <p class="text-muted small mb-3">
                            Edit the wording shown on student admission letters. You can use placeholders such as
                            <code>{course_title}</code>, <code>{level}</code>, <code>{programme_start_date}</code>,
                            <code>{conditional_subject}</code>, <code>{academic_year}</code>, <code>{program_duration}</code>,
                            <code>{admission_date}</code>, <code>{total_fees}</code>, <code>{minimum_fee_percentage}</code>,
                            <code>{minimum_fee_amount}</code>, <code>{balance_percentage}</code>, <code>{balance_amount}</code>,
                            and <code>{bank_payment}</code>. Basic HTML like <code>&lt;strong&gt;</code> is allowed.
                            Changes apply to newly issued letters (existing issued letters keep their snapshot).
                        </p>

                        <h6 class="mb-2">Header</h6>
                        <div class="mb-3">
                            <label class="form-label">University Name</label>
                            <input type="text" class="form-control" name="letter[header_university_name]"
                                   value="{{ old('letter.header_university_name', $lc['header_university_name']) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="letter[header_address]" rows="2">{{ old('letter.header_address', $lc['header_address']) }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Line</label>
                            <textarea class="form-control" name="letter[header_contact]" rows="2">{{ old('letter.header_contact', $lc['header_contact']) }}</textarea>
                        </div>

                        <h6 class="mb-2 mt-3">Offer Titles (by offer type)</h6>
                        @foreach(['regular','conditional','mature','top-up','access'] as $type)
                            <div class="mb-3">
                                <label class="form-label">{{ ucfirst(str_replace('-', ' ', $type)) }} title</label>
                                <input type="text" class="form-control"
                                       name="letter[offer_titles][{{ $type }}]"
                                       value="{{ old('letter.offer_titles.'.$type, $lc['offer_titles'][$type] ?? '') }}">
                            </div>
                        @endforeach

                        <h6 class="mb-2 mt-3">Offer Body Paragraphs (by offer type)</h6>
                        @foreach(['regular','conditional','mature','top-up','access'] as $type)
                            <div class="mb-3">
                                <label class="form-label">{{ ucfirst(str_replace('-', ' ', $type)) }} body</label>
                                <textarea class="form-control" rows="4"
                                          name="letter[offer_bodies][{{ $type }}]">{{ old('letter.offer_bodies.'.$type, $lc['offer_bodies'][$type] ?? '') }}</textarea>
                            </div>
                        @endforeach

                        <h6 class="mb-2 mt-3">Fees Section</h6>
                        <div class="mb-3">
                            <label class="form-label">Fees section title</label>
                            <input type="text" class="form-control" name="letter[fees_section_title]"
                                   value="{{ old('letter.fees_section_title', $lc['fees_section_title']) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Fees paragraph</label>
                            <textarea class="form-control" name="letter[fees_paragraph]" rows="4">{{ old('letter.fees_paragraph', $lc['fees_paragraph']) }}</textarea>
                        </div>

                        <h6 class="mb-2 mt-3">Dates Section</h6>
                        <div class="mb-3">
                            <label class="form-label">Dates section title</label>
                            <input type="text" class="form-control" name="letter[dates_section_title]"
                                   value="{{ old('letter.dates_section_title', $lc['dates_section_title']) }}">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Registration label</label>
                                <input type="text" class="form-control" name="letter[date_label_registration]"
                                       value="{{ old('letter.date_label_registration', $lc['date_label_registration']) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Orientation label</label>
                                <input type="text" class="form-control" name="letter[date_label_orientation]"
                                       value="{{ old('letter.date_label_orientation', $lc['date_label_orientation']) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Faculty orientation label</label>
                                <input type="text" class="form-control" name="letter[date_label_faculty_orientation]"
                                       value="{{ old('letter.date_label_faculty_orientation', $lc['date_label_faculty_orientation']) }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Lectures begin label</label>
                                <input type="text" class="form-control" name="letter[date_label_lectures_begin]"
                                       value="{{ old('letter.date_label_lectures_begin', $lc['date_label_lectures_begin']) }}">
                            </div>
                        </div>

                        <h6 class="mb-2 mt-3">Terms &amp; Conditions (4 paragraphs)</h6>
                        @for($i = 0; $i < 4; $i++)
                            <div class="mb-3">
                                <label class="form-label">Paragraph {{ $i + 1 }}</label>
                                <textarea class="form-control" rows="3" name="letter[terms][{{ $i }}]">{{ old('letter.terms.'.$i, $lc['terms'][$i] ?? '') }}</textarea>
                            </div>
                        @endfor

                        <div class="mb-3">
                            <label class="form-label">Footer text</label>
                            <input type="text" class="form-control" name="letter[footer_text]"
                                   value="{{ old('letter.footer_text', $lc['footer_text']) }}">
                        </div>

                        <hr>
                        <h5 class="mb-3">Bank Account Details</h5>
                        <p class="text-muted small">These appear in the fees section of the admission letter after the payment percentages.</p>

                        <h6 class="mb-3">Bank Account 1</h6>
                        <div class="mb-3">
                            <label for="bank_name" class="form-label">Bank Name</label>
                            <input type="text" class="form-control @error('bank_name') is-invalid @enderror"
                                   id="bank_name" name="bank_name"
                                   value="{{ old('bank_name', $settings->bank_name) }}"
                                   placeholder="e.g., GCB Bank">
                            @error('bank_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="bank_account_name" class="form-label">Account Name</label>
                            <input type="text" class="form-control @error('bank_account_name') is-invalid @enderror"
                                   id="bank_account_name" name="bank_account_name"
                                   value="{{ old('bank_account_name', $settings->bank_account_name) }}"
                                   placeholder="e.g., Delexes University College">
                            @error('bank_account_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="bank_branch" class="form-label">Branch</label>
                            <input type="text" class="form-control @error('bank_branch') is-invalid @enderror"
                                   id="bank_branch" name="bank_branch"
                                   value="{{ old('bank_branch', $settings->bank_branch) }}"
                                   placeholder="e.g., Tema, Community 25">
                            @error('bank_branch')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="bank_account_no" class="form-label">Account No</label>
                            <input type="text" class="form-control @error('bank_account_no') is-invalid @enderror"
                                   id="bank_account_no" name="bank_account_no"
                                   value="{{ old('bank_account_no', $settings->bank_account_no) }}"
                                   placeholder="e.g., 1721180004173">
                            @error('bank_account_no')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="payment_reference" class="form-label">Payment Reference</label>
                            <input type="text" class="form-control @error('payment_reference') is-invalid @enderror"
                                   id="payment_reference" name="payment_reference"
                                   value="{{ old('payment_reference', $settings->payment_reference) }}"
                                   placeholder="e.g., Student ID / Surname">
                            @error('payment_reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr>
                        <h6 class="mb-3">Bank Account 2</h6>
                        <div class="mb-3">
                            <label for="bank_name_2" class="form-label">Bank Name</label>
                            <input type="text" class="form-control @error('bank_name_2') is-invalid @enderror"
                                   id="bank_name_2" name="bank_name_2"
                                   value="{{ old('bank_name_2', $settings->bank_name_2) }}"
                                   placeholder="e.g., Ecobank">
                            @error('bank_name_2')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="bank_account_name_2" class="form-label">Account Name</label>
                            <input type="text" class="form-control @error('bank_account_name_2') is-invalid @enderror"
                                   id="bank_account_name_2" name="bank_account_name_2"
                                   value="{{ old('bank_account_name_2', $settings->bank_account_name_2) }}"
                                   placeholder="e.g., Delexes University College">
                            @error('bank_account_name_2')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="bank_branch_2" class="form-label">Branch</label>
                            <input type="text" class="form-control @error('bank_branch_2') is-invalid @enderror"
                                   id="bank_branch_2" name="bank_branch_2"
                                   value="{{ old('bank_branch_2', $settings->bank_branch_2) }}"
                                   placeholder="e.g., Tema, Community 25">
                            @error('bank_branch_2')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="bank_account_no_2" class="form-label">Account No</label>
                            <input type="text" class="form-control @error('bank_account_no_2') is-invalid @enderror"
                                   id="bank_account_no_2" name="bank_account_no_2"
                                   value="{{ old('bank_account_no_2', $settings->bank_account_no_2) }}"
                                   placeholder="e.g., 1441005037251">
                            @error('bank_account_no_2')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="payment_reference_2" class="form-label">Payment Reference</label>
                            <input type="text" class="form-control @error('payment_reference_2') is-invalid @enderror"
                                   id="payment_reference_2" name="payment_reference_2"
                                   value="{{ old('payment_reference_2', $settings->payment_reference_2) }}"
                                   placeholder="e.g., Student ID / Surname">
                            @error('payment_reference_2')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route($dashboardRoute) }}" class="btn btn-secondary">Back</a>
                            <button type="submit" class="btn btn-primary">Save Defaults</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

