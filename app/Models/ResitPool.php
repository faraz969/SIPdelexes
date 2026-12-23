<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResitPool extends Model
{
    protected $fillable = [
        'resit_examination_period_id',
        'course_id',
        'original_academic_year',
        'original_semester',
        'course_result_sheet_id',
    ];

    public function period()
    {
        return $this->belongsTo(ResitExaminationPeriod::class, 'resit_examination_period_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function sheet()
    {
        return $this->belongsTo(CourseResultSheet::class, 'course_result_sheet_id');
    }

    public function eligibilities()
    {
        return $this->hasMany(ResitEligibility::class);
    }
}
