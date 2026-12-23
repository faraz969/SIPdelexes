<?php

namespace App\Services;

use App\Models\CourseResultRecord;
use App\Models\CourseResultSheet;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ResitAuditLog;
use App\Models\ResitEligibility;
use App\Models\ResitExaminationPeriod;
use App\Models\ResitPool;
use App\Models\ResitRegistration;
use App\Models\ResitResultRecord;
use App\Models\ResitSetting;
use App\Models\Student;
use App\Models\StudentAcademicRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResitManagementService
{
    protected ResultCalculationService $calculationService;
    protected CourseAssessmentService $assessmentService;
    protected SmsService $smsService;
    protected ActivityLogService $activityLogService;

    public function __construct(
        ResultCalculationService $calculationService,
        CourseAssessmentService $assessmentService,
        SmsService $smsService,
        ActivityLogService $activityLogService
    ) {
        $this->calculationService = $calculationService;
        $this->assessmentService = $assessmentService;
        $this->smsService = $smsService;
        $this->activityLogService = $activityLogService;
    }

    public function currentSettings(): ResitSetting
    {
        return ResitSetting::current();
    }

    public function saveSettings(array $data, ?int $userId = null): ResitSetting
    {
        $settings = ResitSetting::query()->orderBy('id')->first() ?: new ResitSetting();
        $settings->fill([
            'pass_mark' => round((float) $data['pass_mark'], 2),
            'resit_fee' => round((float) $data['resit_fee'], 2),
            'resit_mode' => in_array($data['resit_mode'], ResitSetting::MODES, true)
                ? $data['resit_mode']
                : ResitSetting::MODE_EXAM_ONLY,
            'grades_capped' => !empty($data['grades_capped']),
            'cap_grade' => trim((string) ($data['cap_grade'] ?? 'D')) ?: 'D',
            'updated_by' => $userId,
        ]);
        $settings->save();
        ResitSetting::forgetCache();

        $this->audit(null, null, 'settings_updated', [
            'pass_mark' => $settings->pass_mark,
            'resit_fee' => $settings->resit_fee,
            'resit_mode' => $settings->resit_mode,
            'grades_capped' => $settings->grades_capped,
            'cap_grade' => $settings->cap_grade,
        ]);

        return $settings->fresh();
    }

    /**
     * Evaluate a published sheet and place failing students in the resit pool.
     */
    public function evaluatePublishedSheet(CourseResultSheet $sheet): int
    {
        $sheet->loadMissing(['course', 'records']);
        $settings = $this->currentSettings();
        $created = 0;

        foreach ($sheet->records as $record) {
            if ($this->evaluateRecord($record, $sheet, $settings)) {
                $created++;
            }
        }

        return $created;
    }

    public function evaluateAllPublishedSheets(): int
    {
        $count = 0;
        CourseResultSheet::with(['course', 'records'])
            ->where('status', 'published')
            ->orderBy('id')
            ->chunk(50, function ($sheets) use (&$count) {
                foreach ($sheets as $sheet) {
                    $count += $this->evaluatePublishedSheet($sheet);
                }
            });

        return $count;
    }

    protected function evaluateRecord(CourseResultRecord $record, CourseResultSheet $sheet, ResitSetting $settings): bool
    {
        if ($record->final_mark === null) {
            return false;
        }

        $final = (float) $record->final_mark;
        $passMark = (float) $settings->pass_mark;
        $existing = ResitEligibility::where('student_id', $record->student_id)
            ->where('course_result_record_id', $record->id)
            ->where('attempt_number', 1)
            ->first();

        if ($final >= $passMark) {
            if ($existing && !$existing->isCancelled() && $existing->canStartRegistration()) {
                $existing->update([
                    'status' => ResitEligibility::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]);
                $this->audit($existing->id, $existing->resit_examination_period_id, 'eligibility_cancelled_passed', [
                    'final_mark' => $final,
                    'pass_mark' => $passMark,
                ]);
            }
            return false;
        }

        if ($existing && !$existing->isCancelled()) {
            $this->assignToOpenPeriod($existing, $sheet);
            return false;
        }

        if ($existing && $existing->isCancelled()) {
            $existing->update([
                'original_class_mark' => $record->class_mark,
                'original_exam_mark' => $record->exam_mark,
                'original_final_mark' => $record->final_mark,
                'original_grade' => $record->grade,
                'pass_mark_used' => $passMark,
                'resit_mode' => $settings->resit_mode,
                'grades_capped' => $settings->grades_capped,
                'cap_grade' => $settings->cap_grade,
                'status' => ResitEligibility::STATUS_ELIGIBLE,
                'cancelled_at' => null,
                'eligible_at' => now(),
            ]);
            $this->assignToOpenPeriod($existing->fresh(), $sheet);
            $this->audit($existing->id, $existing->resit_examination_period_id, 'eligibility_reactivated', [
                'final_mark' => $final,
                'pass_mark' => $passMark,
            ]);
            $this->notifyStudent($existing->fresh(['student.user', 'course']), 'eligible');
            return true;
        }

        $eligibility = ResitEligibility::create([
            'student_id' => $record->student_id,
            'course_id' => $sheet->course_id,
            'course_result_record_id' => $record->id,
            'course_result_sheet_id' => $sheet->id,
            'attempt_number' => 1,
            'original_class_mark' => $record->class_mark,
            'original_exam_mark' => $record->exam_mark,
            'original_final_mark' => $record->final_mark,
            'original_grade' => $record->grade,
            'pass_mark_used' => $passMark,
            'resit_mode' => $settings->resit_mode,
            'grades_capped' => $settings->grades_capped,
            'cap_grade' => $settings->cap_grade,
            'status' => ResitEligibility::STATUS_ELIGIBLE,
            'eligible_at' => now(),
        ]);

        $this->assignToOpenPeriod($eligibility, $sheet);
        $this->audit($eligibility->id, $eligibility->resit_examination_period_id, 'eligibility_created', [
            'final_mark' => $final,
            'pass_mark' => $passMark,
        ]);
        $this->notifyStudent($eligibility->fresh(['student.user', 'course']), 'eligible');

        return true;
    }

    public function assignUnassignedEligibilities(ResitExaminationPeriod $period): int
    {
        $assigned = 0;
        $query = ResitEligibility::with('sheet')
            ->whereNull('resit_examination_period_id')
            ->where('status', '!=', ResitEligibility::STATUS_CANCELLED);

        foreach ($query->get() as $eligibility) {
            $sheet = $eligibility->sheet;
            if (!$sheet) {
                continue;
            }
            if ($sheet->academic_year !== $period->academic_year || $sheet->semester !== $period->semester) {
                continue;
            }
            $this->assignEligibilityToPeriod($eligibility, $period, $sheet);
            $assigned++;
        }

        return $assigned;
    }

    protected function assignToOpenPeriod(ResitEligibility $eligibility, CourseResultSheet $sheet): void
    {
        if ($eligibility->resit_examination_period_id) {
            return;
        }

        $period = ResitExaminationPeriod::openForSitting($sheet->academic_year, $sheet->semester);
        if (!$period) {
            return;
        }

        $this->assignEligibilityToPeriod($eligibility, $period, $sheet);
    }

    protected function assignEligibilityToPeriod(
        ResitEligibility $eligibility,
        ResitExaminationPeriod $period,
        CourseResultSheet $sheet
    ): void {
        $pool = ResitPool::firstOrCreate(
            [
                'resit_examination_period_id' => $period->id,
                'course_id' => $sheet->course_id,
                'original_academic_year' => $sheet->academic_year,
                'original_semester' => $sheet->semester,
            ],
            [
                'course_result_sheet_id' => $sheet->id,
            ]
        );

        $eligibility->update([
            'resit_pool_id' => $pool->id,
            'resit_examination_period_id' => $period->id,
        ]);
    }

    public function openPeriod(ResitExaminationPeriod $period): ResitExaminationPeriod
    {
        $period->update(['status' => ResitExaminationPeriod::STATUS_OPEN]);
        $this->assignUnassignedEligibilities($period->fresh());
        $this->completePaidRegistrationsForPeriod($period->fresh());
        $this->audit(null, $period->id, 'period_opened', ['name' => $period->name]);

        return $period->fresh();
    }

    public function closePeriod(ResitExaminationPeriod $period): ResitExaminationPeriod
    {
        $period->update(['status' => ResitExaminationPeriod::STATUS_CLOSED]);
        $this->audit(null, $period->id, 'period_closed', ['name' => $period->name]);

        return $period->fresh();
    }

    /**
     * Student starts resit registration: issue invoice or complete if fee is 0.
     *
     * @return array{eligibility: ResitEligibility, invoice: ?Invoice, registered: bool}
     */
    public function startRegistration(Student $student, ResitEligibility $eligibility): array
    {
        $this->assertStudentOwns($student, $eligibility);
        $this->syncEligibilityPayment($eligibility);
        $eligibility->refresh();

        if ($eligibility->isCancelled()) {
            throw ValidationException::withMessages(['resit' => 'This resit eligibility is no longer active.']);
        }

        if ($eligibility->registration) {
            return [
                'eligibility' => $eligibility->fresh(['registration', 'invoice', 'course', 'period']),
                'invoice' => $eligibility->invoice,
                'registered' => true,
            ];
        }

        $period = $eligibility->period;
        if (!$period || !$period->isOpenForRegistration()) {
            throw ValidationException::withMessages([
                'resit' => 'Resit registration is not open for this course yet.',
            ]);
        }

        if (!$eligibility->canStartRegistration() && $eligibility->status !== ResitEligibility::STATUS_PAID) {
            throw ValidationException::withMessages(['resit' => 'This resit cannot be registered in its current status.']);
        }

        $fee = $this->currentSettings()->feeAmount();

        if ($fee <= 0) {
            $this->completeRegistration($eligibility, 'zero_fee');
            return [
                'eligibility' => $eligibility->fresh(['registration', 'invoice', 'course', 'period']),
                'invoice' => null,
                'registered' => true,
            ];
        }

        $invoice = $eligibility->invoice;
        if (!$invoice || $invoice->status === 'cancelled') {
            $invoice = Invoice::create([
                'student_id' => $student->id,
                'invoice_number' => 'RST-' . strtoupper(uniqid()),
                'invoice_type' => 'resit',
                'academic_year' => optional($eligibility->sheet)->academic_year,
                'semester' => optional($eligibility->sheet)->semester,
                'total_amount' => $fee,
                'paid_amount' => 0,
                'balance' => $fee,
                'status' => 'pending',
                'due_date' => optional($period->registration_closes_at)->toDateString() ?: now()->addDays(14)->toDateString(),
                'issued_date' => now(),
                'line_items' => [
                    [
                        'description' => 'Resit fee: ' . optional($eligibility->course)->course_code . ' ' . optional($eligibility->course)->course_title,
                        'amount' => $fee,
                        'eligibility_id' => $eligibility->id,
                    ],
                ],
            ]);

            $eligibility->update([
                'invoice_id' => $invoice->id,
                'status' => ResitEligibility::STATUS_PENDING_PAYMENT,
            ]);

            $this->audit($eligibility->id, $eligibility->resit_examination_period_id, 'invoice_issued', [
                'invoice_number' => $invoice->invoice_number,
                'amount' => $fee,
            ]);
            $this->notifyStudent($eligibility->fresh(['student.user', 'course']), 'invoice');
        }

        $invoice->refresh();
        if ($invoice->status === 'paid' || (float) $invoice->balance <= 0) {
            $this->markPaidFromInvoice($invoice);
            $eligibility->refresh();
        }

        return [
            'eligibility' => $eligibility->fresh(['registration', 'invoice', 'course', 'period']),
            'invoice' => $invoice,
            'registered' => (bool) $eligibility->registration,
        ];
    }

    public function markPaidFromInvoice(Invoice $invoice): void
    {
        if ($invoice->invoice_type !== 'resit') {
            return;
        }
        if ($invoice->status !== 'paid' && (float) $invoice->balance > 0) {
            return;
        }

        $eligibility = ResitEligibility::where('invoice_id', $invoice->id)->first();
        if (!$eligibility || $eligibility->isCancelled()) {
            return;
        }

        if (!in_array($eligibility->status, [
            ResitEligibility::STATUS_PENDING_PAYMENT,
            ResitEligibility::STATUS_INVOICE_ISSUED,
            ResitEligibility::STATUS_ELIGIBLE,
            ResitEligibility::STATUS_PAID,
        ], true) && $eligibility->registration) {
            return;
        }

        $eligibility->update(['status' => ResitEligibility::STATUS_PAID]);
        $this->audit($eligibility->id, $eligibility->resit_examination_period_id, 'payment_confirmed', [
            'invoice_number' => $invoice->invoice_number,
        ]);

        $period = $eligibility->period;
        if ($period && $period->isOpenForRegistration()) {
            $this->completeRegistration($eligibility->fresh(), 'verified_payment');
        }
    }

    public function syncEligibilityPayment(ResitEligibility $eligibility): ResitEligibility
    {
        if (!$eligibility->invoice_id) {
            return $eligibility;
        }

        $invoice = $eligibility->invoice ?: Invoice::find($eligibility->invoice_id);
        if ($invoice && ($invoice->status === 'paid' || (float) $invoice->balance <= 0)) {
            $this->markPaidFromInvoice($invoice);
        }

        return $eligibility->fresh(['registration', 'invoice', 'period', 'course']);
    }

    protected function completePaidRegistrationsForPeriod(ResitExaminationPeriod $period): void
    {
        $paid = ResitEligibility::where('resit_examination_period_id', $period->id)
            ->where('status', ResitEligibility::STATUS_PAID)
            ->whereDoesntHave('registration')
            ->get();

        foreach ($paid as $eligibility) {
            if ($period->isOpenForRegistration()) {
                $this->completeRegistration($eligibility, 'period_opened');
            }
        }
    }

    protected function completeRegistration(ResitEligibility $eligibility, string $reason): ResitRegistration
    {
        if ($eligibility->registration) {
            return $eligibility->registration;
        }

        $registration = ResitRegistration::create([
            'resit_eligibility_id' => $eligibility->id,
            'confirmation_number' => 'RSTC-' . strtoupper(Str::random(10)),
            'registered_at' => now(),
            'attendance' => 'pending',
        ]);

        $eligibility->update(['status' => ResitEligibility::STATUS_REGISTERED]);
        $this->audit($eligibility->id, $eligibility->resit_examination_period_id, 'examination_registered', [
            'confirmation_number' => $registration->confirmation_number,
            'reason' => $reason,
        ]);
        $this->notifyStudent($eligibility->fresh(['student.user', 'course', 'period', 'registration']), 'registered');

        return $registration;
    }

    public function markAttendance(ResitEligibility $eligibility, string $attendance): void
    {
        if (!in_array($attendance, ['present', 'absent'], true)) {
            throw ValidationException::withMessages(['attendance' => 'Attendance must be present or absent.']);
        }
        if (!$eligibility->registration) {
            throw ValidationException::withMessages(['attendance' => 'Student is not registered for this resit.']);
        }

        $eligibility->registration->update(['attendance' => $attendance]);
        $eligibility->update([
            'status' => $attendance === 'present'
                ? ResitEligibility::STATUS_ATTENDED
                : ResitEligibility::STATUS_ABSENT,
        ]);
        $this->audit($eligibility->id, $eligibility->resit_examination_period_id, 'attendance_marked', [
            'attendance' => $attendance,
        ]);
    }

    public function recordResult(ResitEligibility $eligibility, array $marks, ?int $userId = null): ResitResultRecord
    {
        if (!$eligibility->registration) {
            throw ValidationException::withMessages(['result' => 'Only registered students can have a resit result.']);
        }

        $classTotal = $this->assessmentService->classMarkTotal();
        $examTotal = $this->assessmentService->examMarkTotal();
        $mode = $eligibility->resit_mode ?: ResitSetting::MODE_EXAM_ONLY;

        if ($mode === ResitSetting::MODE_FULL_COURSE) {
            $classMark = $this->boundedMark($marks['class_mark'] ?? null, $classTotal, 'class_mark');
            $examMark = $this->boundedMark($marks['exam_mark'] ?? null, $examTotal, 'exam_mark');
        } else {
            $classMark = $eligibility->original_class_mark !== null ? (float) $eligibility->original_class_mark : 0.0;
            $examMark = $this->boundedMark($marks['exam_mark'] ?? null, $examTotal, 'exam_mark');
        }

        $final = round($classMark + $examMark, 2);
        $capped = false;
        if ($eligibility->grades_capped) {
            $cap = $this->capForGrade($eligibility->cap_grade ?: 'D');
            if ($cap && $final > (float) $cap['max_mark']) {
                $final = (float) $cap['max_mark'];
                $capped = true;
            }
        }

        $resolved = $this->calculationService->gradeForMark($final);
        $creditHours = (float) optional($eligibility->originalRecord)->credit_hours;
        $gradePoint = $resolved['grade_point'] ?? null;
        $quality = $gradePoint !== null ? round($creditHours * $gradePoint, 2) : null;

        $record = ResitResultRecord::updateOrCreate(
            ['resit_eligibility_id' => $eligibility->id],
            [
                'class_mark' => $classMark,
                'exam_mark' => $examMark,
                'final_mark' => $final,
                'grade' => $resolved['grade'] ?? null,
                'grade_point' => $gradePoint,
                'credit_hours' => $creditHours,
                'quality_points' => $quality,
                'is_capped' => $capped,
                'entered_by' => $userId,
            ]
        );

        $eligibility->update(['status' => ResitEligibility::STATUS_RESULT_RECORDED]);
        $this->audit($eligibility->id, $eligibility->resit_examination_period_id, 'result_recorded', [
            'final_mark' => $final,
            'grade' => $record->grade,
            'capped' => $capped,
        ]);

        return $record;
    }

    public function publishPoolResults(ResitPool $pool): int
    {
        $published = 0;
        $eligibilities = $pool->eligibilities()->with(['resultRecord', 'student.user', 'course', 'sheet'])->get();
        $passMark = (float) $this->currentSettings()->pass_mark;

        foreach ($eligibilities as $eligibility) {
            $result = $eligibility->resultRecord;
            if (!$result || $result->final_mark === null) {
                continue;
            }

            $result->update([
                'is_published' => true,
                'published_at' => now(),
            ]);

            $passed = (float) $result->final_mark >= $passMark;
            $eligibility->update([
                'status' => $passed ? ResitEligibility::STATUS_PASSED : ResitEligibility::STATUS_FAILED,
            ]);

            $this->syncAcademicResitHistory($eligibility->fresh(['course', 'sheet', 'resultRecord', 'originalRecord']));
            $this->notifyStudent($eligibility->fresh(['student.user', 'course']), 'result');

            if (!$passed) {
                $this->openNextAttempt($eligibility->fresh(['sheet', 'originalRecord']));
            }

            $published++;
        }

        $this->audit(null, $pool->resit_examination_period_id, 'pool_results_published', [
            'pool_id' => $pool->id,
            'count' => $published,
        ]);

        return $published;
    }

    protected function openNextAttempt(ResitEligibility $failed): void
    {
        $settings = $this->currentSettings();
        $nextAttempt = (int) $failed->attempt_number + 1;

        $exists = ResitEligibility::where('student_id', $failed->student_id)
            ->where('course_result_record_id', $failed->course_result_record_id)
            ->where('attempt_number', $nextAttempt)
            ->exists();
        if ($exists) {
            return;
        }

        $result = $failed->resultRecord;
        $eligibility = ResitEligibility::create([
            'student_id' => $failed->student_id,
            'course_id' => $failed->course_id,
            'course_result_record_id' => $failed->course_result_record_id,
            'course_result_sheet_id' => $failed->course_result_sheet_id,
            'attempt_number' => $nextAttempt,
            'original_class_mark' => $result ? $result->class_mark : $failed->original_class_mark,
            'original_exam_mark' => $result ? $result->exam_mark : $failed->original_exam_mark,
            'original_final_mark' => $result ? $result->final_mark : $failed->original_final_mark,
            'original_grade' => $result ? $result->grade : $failed->original_grade,
            'pass_mark_used' => $settings->pass_mark,
            'resit_mode' => $settings->resit_mode,
            'grades_capped' => $settings->grades_capped,
            'cap_grade' => $settings->cap_grade,
            'status' => ResitEligibility::STATUS_ELIGIBLE,
            'eligible_at' => now(),
        ]);

        if ($failed->sheet) {
            $this->assignToOpenPeriod($eligibility, $failed->sheet);
        }

        $this->audit($eligibility->id, $eligibility->resit_examination_period_id, 'next_attempt_opened', [
            'previous_eligibility_id' => $failed->id,
            'attempt_number' => $nextAttempt,
        ]);
        $this->notifyStudent($eligibility->fresh(['student.user', 'course']), 'eligible');
    }

    /**
     * Overlay published resit marks onto original result records for GPA / slips.
     *
     * @param  Collection<int, CourseResultRecord>  $records
     * @return Collection<int, CourseResultRecord>
     */
    public function applyPublishedResitsToRecords(Collection $records): Collection
    {
        if ($records->isEmpty()) {
            return $records;
        }

        $latest = $this->latestPublishedResultsByOriginalRecord($records->pluck('id')->all());

        return $records->map(function (CourseResultRecord $record) use ($latest) {
            $resit = $latest->get($record->id);
            if (!$resit) {
                return $record;
            }

            $clone = clone $record;
            $clone->class_mark = $resit->class_mark;
            $clone->exam_mark = $resit->exam_mark;
            $clone->final_mark = $resit->final_mark;
            $clone->grade = $resit->grade;
            $clone->grade_point = $resit->grade_point;
            $clone->quality_points = $resit->quality_points;
            $clone->resit_applied = true;
            $clone->original_grade_before_resit = $record->grade;
            $clone->original_final_before_resit = $record->final_mark;

            return $clone;
        });
    }

    /**
     * @return Collection<int, ResitResultRecord>
     */
    public function latestPublishedResultsByOriginalRecord(array $recordIds): Collection
    {
        if (empty($recordIds)) {
            return collect();
        }

        $rows = ResitResultRecord::with('eligibility')
            ->where('is_published', true)
            ->whereHas('eligibility', function ($q) use ($recordIds) {
                $q->whereIn('course_result_record_id', $recordIds);
            })
            ->get();

        return $rows->sortByDesc(function (ResitResultRecord $row) {
            return (int) optional($row->eligibility)->attempt_number;
        })->unique(function (ResitResultRecord $row) {
            return optional($row->eligibility)->course_result_record_id;
        })->keyBy(function (ResitResultRecord $row) {
            return optional($row->eligibility)->course_result_record_id;
        });
    }

    public function eligibilitiesForStudent(Student $student): Collection
    {
        $rows = ResitEligibility::with(['course', 'period', 'invoice', 'registration', 'resultRecord', 'sheet'])
            ->where('student_id', $student->id)
            ->where('status', '!=', ResitEligibility::STATUS_CANCELLED)
            ->orderByDesc('id')
            ->get();

        foreach ($rows as $row) {
            $this->syncEligibilityPayment($row);
        }

        return ResitEligibility::with(['course', 'period', 'invoice', 'registration', 'resultRecord', 'sheet'])
            ->where('student_id', $student->id)
            ->where('status', '!=', ResitEligibility::STATUS_CANCELLED)
            ->orderByDesc('id')
            ->get();
    }

    public function latestEligibilityByRecordForStudent(Student $student): Collection
    {
        return $this->eligibilitiesForStudent($student)
            ->sortByDesc('attempt_number')
            ->unique('course_result_record_id')
            ->keyBy('course_result_record_id');
    }

    protected function syncAcademicResitHistory(ResitEligibility $eligibility): void
    {
        $sheet = $eligibility->sheet;
        $result = $eligibility->resultRecord;
        if (!$sheet || !$result) {
            return;
        }

        $academic = StudentAcademicRecord::firstOrCreate(
            [
                'student_id' => $eligibility->student_id,
                'academic_year' => $sheet->academic_year,
                'semester' => $sheet->semester,
            ]
        );

        $courseLabel = trim(optional($eligibility->course)->course_code . ' ' . optional($eligibility->course)->course_title);
        $history = is_array($academic->resits_history) ? $academic->resits_history : [];
        $history[] = [
            'course' => $courseLabel,
            'previous_grade' => $eligibility->original_grade,
            'new_grade' => $result->grade,
            'previous_mark' => $eligibility->original_final_mark,
            'new_mark' => $result->final_mark,
            'attempt' => $eligibility->attempt_number,
            'date' => optional($result->published_at)->format('Y-m-d') ?: now()->toDateString(),
        ];
        $academic->resits_history = $history;

        $results = is_array($academic->results) ? $academic->results : [];
        foreach ($results as $i => $row) {
            $label = (string) ($row['course'] ?? '');
            if ($label === $courseLabel || strpos($label, (string) optional($eligibility->course)->course_code) === 0) {
                $results[$i]['grade'] = $result->grade;
                $results[$i]['class_mark'] = $result->class_mark;
                $results[$i]['exam_mark'] = $result->exam_mark;
                $results[$i]['final_mark'] = $result->final_mark;
                $results[$i]['grade_point'] = $result->grade_point;
                $results[$i]['resit'] = true;
            }
        }
        $academic->results = $results;
        $academic->save();
    }

    protected function capForGrade(string $grade): ?array
    {
        $scheme = \App\Models\GradingScheme::defaultScheme();
        if (!$scheme) {
            return null;
        }
        $scheme->loadMissing('lines');
        $line = $scheme->lines->first(function ($row) use ($grade) {
            return strcasecmp((string) $row->grade, $grade) === 0;
        });
        if (!$line) {
            return null;
        }

        return [
            'grade' => $line->grade,
            'max_mark' => (float) $line->max_mark,
            'grade_point' => (float) $line->grade_point,
        ];
    }

    protected function boundedMark($value, float $max, string $field): float
    {
        if ($value === null || $value === '') {
            throw ValidationException::withMessages([$field => 'This mark is required.']);
        }
        $mark = round((float) $value, 2);
        if ($mark < 0 || $mark > $max) {
            throw ValidationException::withMessages([$field => "Mark must be between 0 and {$max}."]);
        }

        return $mark;
    }

    protected function assertStudentOwns(Student $student, ResitEligibility $eligibility): void
    {
        if ((int) $eligibility->student_id !== (int) $student->id) {
            abort(403, 'Unauthorized resit access.');
        }
    }

    protected function notifyStudent(ResitEligibility $eligibility, string $event): void
    {
        $student = $eligibility->student;
        $user = $student ? $student->user : null;
        $phone = $user ? $user->phone : null;
        if (!$phone && $student && is_array($student->biodata)) {
            $phone = $student->biodata['phone'] ?? null;
        }
        if (!$phone) {
            return;
        }

        $course = trim((optional($eligibility->course)->course_code ?: '') . ' ' . (optional($eligibility->course)->course_title ?: ''));
        $messages = [
            'eligible' => "Delexes SIP: You are eligible to resit {$course}. Log in to My Results to register.",
            'invoice' => "Delexes SIP: A resit fee invoice has been generated for {$course}. Pay in SIP to complete registration.",
            'registered' => "Delexes SIP: You are registered for the {$course} resit examination.",
            'result' => "Delexes SIP: Your resit result for {$course} has been published.",
        ];

        if (!isset($messages[$event])) {
            return;
        }

        try {
            $this->smsService->send($phone, $messages[$event]);
        } catch (\Throwable $e) {
            \Log::warning('Resit SMS failed', [
                'eligibility_id' => $eligibility->id,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function audit(?int $eligibilityId, ?int $periodId, string $action, array $details = []): void
    {
        ResitAuditLog::create([
            'resit_eligibility_id' => $eligibilityId,
            'resit_examination_period_id' => $periodId,
            'user_id' => Auth::id(),
            'action' => $action,
            'details' => json_encode($details),
        ]);

        $this->activityLogService->log([
            'user_id' => Auth::id(),
            'role' => optional(Auth::user())->role ?? 'system',
            'action' => 'resit_' . $action,
            'model_type' => ResitEligibility::class,
            'model_id' => $eligibilityId,
            'system_source' => 'SIP',
            'description' => 'Resit: ' . str_replace('_', ' ', $action),
            'new_value' => json_encode($details),
        ]);
    }
}
