<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResitResultRecord extends Model
{
    protected $fillable = [
        'resit_eligibility_id',
        'class_mark',
        'exam_mark',
        'final_mark',
        'grade',
        'grade_point',
        'credit_hours',
        'quality_points',
        'is_capped',
        'is_published',
        'published_at',
        'entered_by',
    ];

    protected $casts = [
        'class_mark' => 'decimal:2',
        'exam_mark' => 'decimal:2',
        'final_mark' => 'decimal:2',
        'grade_point' => 'decimal:2',
        'credit_hours' => 'decimal:2',
        'quality_points' => 'decimal:2',
        'is_capped' => 'boolean',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function eligibility()
    {
        return $this->belongsTo(ResitEligibility::class, 'resit_eligibility_id');
    }
}
