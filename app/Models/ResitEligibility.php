<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResitEligibility extends Model
{
    public const STATUS_ELIGIBLE = 'eligible';
    public const STATUS_INVOICE_ISSUED = 'invoice_issued';
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAID = 'paid';
    public const STATUS_REGISTERED = 'registered';
    public const STATUS_ATTENDED = 'attended';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_RESULT_RECORDED = 'result_recorded';
    public const STATUS_PASSED = 'passed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'resit_pool_id',
        'resit_examination_period_id',
        'student_id',
        'course_id',
        'course_result_record_id',
        'course_result_sheet_id',
        'attempt_number',
        'original_class_mark',
        'original_exam_mark',
        'original_final_mark',
        'original_grade',
        'pass_mark_used',
        'resit_mode',
        'grades_capped',
        'cap_grade',
        'status',
        'invoice_id',
        'eligible_at',
        'cancelled_at',
    ];

    protected $casts = [
        'original_class_mark' => 'decimal:2',
        'original_exam_mark' => 'decimal:2',
        'original_final_mark' => 'decimal:2',
        'pass_mark_used' => 'decimal:2',
        'grades_capped' => 'boolean',
        'eligible_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function pool()
    {
        return $this->belongsTo(ResitPool::class, 'resit_pool_id');
    }

    public function period()
    {
        return $this->belongsTo(ResitExaminationPeriod::class, 'resit_examination_period_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function originalRecord()
    {
        return $this->belongsTo(CourseResultRecord::class, 'course_result_record_id');
    }

    public function sheet()
    {
        return $this->belongsTo(CourseResultSheet::class, 'course_result_sheet_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function registration()
    {
        return $this->hasOne(ResitRegistration::class);
    }

    public function resultRecord()
    {
        return $this->hasOne(ResitResultRecord::class);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function canStartRegistration(): bool
    {
        return in_array($this->status, [
            self::STATUS_ELIGIBLE,
            self::STATUS_INVOICE_ISSUED,
            self::STATUS_PENDING_PAYMENT,
        ], true);
    }

    public function statusLabel(): string
    {
        $labels = [
            self::STATUS_ELIGIBLE => 'Eligible',
            self::STATUS_INVOICE_ISSUED => 'Invoice issued',
            self::STATUS_PENDING_PAYMENT => 'Pending payment',
            self::STATUS_PAID => 'Paid — awaiting registration window',
            self::STATUS_REGISTERED => 'Registered',
            self::STATUS_ATTENDED => 'Attended',
            self::STATUS_ABSENT => 'Absent',
            self::STATUS_RESULT_RECORDED => 'Result recorded',
            self::STATUS_PASSED => 'Passed resit',
            self::STATUS_FAILED => 'Failed resit',
            self::STATUS_CANCELLED => 'Cancelled',
        ];

        return $labels[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }
}
