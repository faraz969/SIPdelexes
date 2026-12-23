<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResitRegistration extends Model
{
    protected $fillable = [
        'resit_eligibility_id',
        'confirmation_number',
        'registered_at',
        'attendance',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
    ];

    public function eligibility()
    {
        return $this->belongsTo(ResitEligibility::class, 'resit_eligibility_id');
    }
}
