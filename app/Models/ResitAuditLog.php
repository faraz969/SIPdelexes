<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResitAuditLog extends Model
{
    protected $fillable = [
        'resit_eligibility_id',
        'resit_examination_period_id',
        'user_id',
        'action',
        'details',
    ];

    public function eligibility()
    {
        return $this->belongsTo(ResitEligibility::class, 'resit_eligibility_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function period()
    {
        return $this->belongsTo(ResitExaminationPeriod::class, 'resit_examination_period_id');
    }
}
