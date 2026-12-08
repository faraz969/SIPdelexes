<?php

namespace App\Models;

use App\Support\AdmissionLetterContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdmissionFormDefault extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_year',
        'level',
        'minimum_fee_percentage',
        'balance_percentage',
        'paid_fees_by_date',
        'registration_begins',
        'orientation_new_students',
        'faculty_orientation',
        'lectures_begin',
        'registrar_name',
        'registrar_title',
        'registrar_signature',
        'bank_name',
        'bank_account_name',
        'bank_branch',
        'bank_account_no',
        'payment_reference',
        'bank_name_2',
        'bank_account_name_2',
        'bank_branch_2',
        'bank_account_no_2',
        'payment_reference_2',
        'letter_content',
    ];

    protected $casts = [
        'academic_year' => 'string',
        'minimum_fee_percentage' => 'decimal:2',
        'balance_percentage' => 'decimal:2',
        'paid_fees_by_date' => 'string',
        'registration_begins' => 'string',
        'orientation_new_students' => 'string',
        'faculty_orientation' => 'string',
        'lectures_begin' => 'string',
        'letter_content' => 'array',
    ];

    /**
     * Merged letter templates (stored overrides + built-in defaults).
     */
    public function letterContent(): array
    {
        return AdmissionLetterContent::merge($this->letter_content);
    }

    /**
     * Data URI for the registrar signature image (works in HTML, print, and PDF).
     */
    public function registrarSignatureSrc(): ?string
    {
        if (empty($this->registrar_signature)) {
            return null;
        }

        $fullPath = storage_path('app/public/' . $this->registrar_signature);
        if (!file_exists($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($fullPath));
    }
}

