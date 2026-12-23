<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResitExaminationPeriod extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'name',
        'academic_year',
        'semester',
        'registration_opens_at',
        'registration_closes_at',
        'exam_starts_at',
        'venue_notes',
        'status',
        'created_by',
    ];

    protected $casts = [
        'registration_opens_at' => 'datetime',
        'registration_closes_at' => 'datetime',
        'exam_starts_at' => 'datetime',
    ];

    public function pools()
    {
        return $this->hasMany(ResitPool::class);
    }

    public function eligibilities()
    {
        return $this->hasMany(ResitEligibility::class);
    }

    public function isOpenForRegistration(): bool
    {
        if ($this->status !== self::STATUS_OPEN) {
            return false;
        }

        $now = now();
        if ($this->registration_opens_at && $now->lt($this->registration_opens_at)) {
            return false;
        }
        if ($this->registration_closes_at && $now->gt($this->registration_closes_at)) {
            return false;
        }

        return true;
    }

    public static function openForSitting(?string $academicYear, ?string $semester): ?self
    {
        $query = static::query()->where('status', self::STATUS_OPEN)->orderByDesc('id');

        if ($academicYear) {
            $match = (clone $query)
                ->where('academic_year', $academicYear)
                ->when($semester, function ($q) use ($semester) {
                    $q->where('semester', $semester);
                })
                ->first();
            if ($match) {
                return $match;
            }
        }

        return $query->first();
    }
}
