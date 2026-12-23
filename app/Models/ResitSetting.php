<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ResitSetting extends Model
{
    public const MODE_EXAM_ONLY = 'exam_only';
    public const MODE_FULL_COURSE = 'full_course';

    public const MODES = [
        self::MODE_EXAM_ONLY,
        self::MODE_FULL_COURSE,
    ];

    protected $fillable = [
        'pass_mark',
        'resit_fee',
        'resit_mode',
        'grades_capped',
        'cap_grade',
        'updated_by',
    ];

    protected $casts = [
        'pass_mark' => 'decimal:2',
        'resit_fee' => 'decimal:2',
        'grades_capped' => 'boolean',
    ];

    public static function current(): self
    {
        return Cache::remember('resit_settings.current', 300, function () {
            $row = static::query()->orderBy('id')->first();
            if ($row) {
                return $row;
            }

            return static::query()->create([
                'pass_mark' => 50,
                'resit_fee' => 0,
                'resit_mode' => self::MODE_EXAM_ONLY,
                'grades_capped' => false,
                'cap_grade' => 'D',
            ]);
        });
    }

    public static function forgetCache(): void
    {
        Cache::forget('resit_settings.current');
    }

    public function isExamOnly(): bool
    {
        return $this->resit_mode !== self::MODE_FULL_COURSE;
    }

    public function feeAmount(): float
    {
        return round((float) $this->resit_fee, 2);
    }
}
