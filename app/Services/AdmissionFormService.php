<?php

namespace App\Services;

use App\Models\Student;
use App\Models\AdmissionFormData;
use App\Models\AdmissionFormDefault;
use App\Support\AdmissionLetterContent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdmissionFormService
{
    /**
     * Get admission form data for display
     */
    public function getAdmissionFormData(Student $student, AdmissionFormData $formData)
    {
        // Get student and application data
        $student->load(['user', 'program', 'department', 'application.admissionForm']);
        $application = $student->application;
        $admissionForm = $application->admissionForm ?? null;
        $user = $student->user;

        // Get preferred session and campus from admission form
        $preferredSession = $admissionForm->preferred_session ?? '';
        $preferredCampus = $admissionForm->preferred_campus ?? '';
        
        // Format gender
        $genderDisplay = '';
        if ($admissionForm->gender) {
            $genderDisplay = strtoupper(substr($admissionForm->gender, 0, 1)) === 'M' ? 'M' : 'F';
        }

        // Determine total fees from program (price) or fall back to admission form data
        $totalFees = $student->program && $student->program->price !== null
            ? (float) $student->program->price
            : ($formData->total_fees !== null ? (float) $formData->total_fees : null);

        $defaults = $this->getDefaultsForStudent($student);

        // Freeze signature/name/letter text on first render for older letters
        $this->ensureRegistrarSnapshot($formData, $student, $defaults);
        $this->ensureLetterContentSnapshot($formData, $defaults);
        $formData->refresh();

        $registrarName = trim((string) ($formData->registrar_name ?: ($defaults->registrar_name ?? '')));
        $registrarTitle = trim((string) ($formData->registrar_title ?: ($defaults->registrar_title ?? '')));
        $registrarSignature = $formData->registrarSignatureSrc()
            ?: ($defaults ? $defaults->registrarSignatureSrc() : null);
        $level = \App\Models\Student::normalizeLevel($student->level ?? null);

        $minimumFeePercentage = $formData->minimum_fee_percentage !== null
            ? (float) $formData->minimum_fee_percentage
            : 60.0;
        $balancePercentage = $formData->balance_percentage !== null
            ? (float) $formData->balance_percentage
            : ($totalFees !== null ? max(0, 100 - $minimumFeePercentage) : null);

        $minimumFeeAmount = $totalFees !== null
            ? round($totalFees * $minimumFeePercentage / 100, 2)
            : null;
        $balanceAmount = $totalFees !== null && $balancePercentage !== null
            ? round($totalFees * $balancePercentage / 100, 2)
            : null;

        $offerType = AdmissionFormData::normalizeOfferType($formData->offer_type ?? 'regular');
        $courseTitle = strtoupper((string) ($student->program->name ?? ''));
        $bankPaymentLines = $this->buildBankPaymentLines($defaults);
        $bankPaymentHtml = '';
        if (!empty($bankPaymentLines)) {
            $parts = [];
            foreach ($bankPaymentLines as $bankLine) {
                $parts[] = '<strong>' . e($bankLine) . '</strong>';
            }
            $bankPaymentHtml = ', through any Branch of ' . implode(' or ', $parts);
        }

        $letterTemplates = AdmissionLetterContent::merge($formData->letter_content_snapshot);
        $placeholders = [
            'course_title' => $courseTitle,
            'level' => $level,
            'programme_start_date' => !empty($formData->lectures_begin)
                ? $formData->lectures_begin
                : $this->formatLongDate($student->admission_date ?? now()),
            'conditional_subject' => trim((string) ($formData->conditional_subject ?? '')),
            'academic_year' => $student->academic_year ?? '',
            'program_duration' => trim((string) ($student->program->duration ?? '')) ?: '4 year',
            'admission_date' => $student->admission_date ? $student->admission_date->format('d/m/Y') : now()->format('d/m/Y'),
            'total_fees' => $totalFees !== null ? number_format($totalFees, 2) : '',
            'minimum_fee_percentage' => number_format($minimumFeePercentage, 2) . '%',
            'minimum_fee_amount' => $minimumFeeAmount !== null ? number_format($minimumFeeAmount, 2) : '',
            'balance_percentage' => $balancePercentage !== null ? number_format($balancePercentage, 2) . '%' : '',
            'balance_amount' => $balanceAmount !== null ? number_format($balanceAmount, 2) : '',
            'bank_payment' => $bankPaymentHtml,
        ];

        $offerTitleTemplate = $letterTemplates['offer_titles'][$offerType]
            ?? $letterTemplates['offer_titles']['regular'];
        $offerBodyTemplate = $letterTemplates['offer_bodies'][$offerType]
            ?? $letterTemplates['offer_bodies']['regular'];

        return [
            // Header Information
            'university_name' => $letterTemplates['header_university_name'],
            'address' => $letterTemplates['header_address'],
            'contact' => $letterTemplates['header_contact'],

            // Student Information
            'student_name' => $user->name ?? ($admissionForm->full_name ?? ''),
            'student_id' => $student->student_id ?? '',
            'email' => $user->email ?? ($admissionForm->email ?? ''),
            'phone' => $user->phone ?? ($admissionForm->telephone ?? ''),
            'program' => $student->program->name ?? '',
            'course_title' => $student->program->name ?? '',
            'program_duration' => $placeholders['program_duration'],
            'department' => $student->department->name ?? '',
            'academic_year' => $student->academic_year ?? '',
            'level' => $level,
            'date_of_birth' => $admissionForm->dob ? \Carbon\Carbon::parse($admissionForm->dob)->format('d/m/Y') : '',
            'gender' => $genderDisplay,
            'nationality' => $admissionForm->nationality ?? ($user->nationality ?? ''),
            'address_full' => $admissionForm->mailing_address ?? '',
            'admission_date' => $placeholders['admission_date'],
            'programme_start_date' => $placeholders['programme_start_date'],
            'preferred_session' => $preferredSession,
            'preferred_campus' => $preferredCampus,
            'date' => ($formData->created_at ?? $student->admission_date ?? now())->format('d/m/Y'),
            'offer_type' => $offerType,
            'conditional_subject' => $placeholders['conditional_subject'],

            // Admission Form Data
            'total_fees' => $placeholders['total_fees'],
            'minimum_fee_percentage' => $placeholders['minimum_fee_percentage'],
            'minimum_fee_amount' => $placeholders['minimum_fee_amount'],
            'balance_percentage' => $placeholders['balance_percentage'],
            'balance_amount' => $placeholders['balance_amount'],
            'paid_fees_by_date' => $formData->paid_fees_by_date ?? '',
            'registration_begins' => $formData->registration_begins ?? '',
            'orientation_new_students' => $formData->orientation_new_students ?? '',
            'faculty_orientation' => $formData->faculty_orientation ?? '',
            'lectures_begin' => $formData->lectures_begin ?? '',

            // Additional fields
            'application_pin' => $user->serial_number ?? '',
            'registrar_name' => $registrarName !== '' ? $registrarName : 'A TEYE ABERMOR',
            'registrar_title' => $registrarTitle !== '' ? $registrarTitle : 'Deputy Registrar',
            'registrar_signature' => $registrarSignature,
            'bank_payment_lines' => $bankPaymentLines,
            'bank_name' => $defaults ? trim((string) $defaults->bank_name) : '',
            'bank_account_name' => $defaults ? trim((string) $defaults->bank_account_name) : '',
            'bank_branch' => $defaults ? trim((string) $defaults->bank_branch) : '',
            'bank_account_no' => $defaults ? trim((string) $defaults->bank_account_no) : '',
            'payment_reference' => $defaults ? trim((string) $defaults->payment_reference) : '',
            'bank_name_2' => $defaults ? trim((string) $defaults->bank_name_2) : '',
            'bank_account_name_2' => $defaults ? trim((string) $defaults->bank_account_name_2) : '',
            'bank_branch_2' => $defaults ? trim((string) $defaults->bank_branch_2) : '',
            'bank_account_no_2' => $defaults ? trim((string) $defaults->bank_account_no_2) : '',
            'payment_reference_2' => $defaults ? trim((string) $defaults->payment_reference_2) : '',

            // Editable letter prose (rendered)
            'letter_offer_title' => AdmissionLetterContent::render($offerTitleTemplate, $placeholders),
            'letter_offer_body' => AdmissionLetterContent::render($offerBodyTemplate, $placeholders, ['bank_payment']),
            'letter_fees_section_title' => $letterTemplates['fees_section_title'],
            'letter_fees_paragraph' => AdmissionLetterContent::render(
                $letterTemplates['fees_paragraph'],
                $placeholders,
                ['bank_payment']
            ),
            'letter_dates_section_title' => $letterTemplates['dates_section_title'],
            'letter_date_label_registration' => $letterTemplates['date_label_registration'],
            'letter_date_label_orientation' => $letterTemplates['date_label_orientation'],
            'letter_date_label_faculty_orientation' => $letterTemplates['date_label_faculty_orientation'],
            'letter_date_label_lectures_begin' => $letterTemplates['date_label_lectures_begin'],
            'letter_terms' => $letterTemplates['terms'],
            'letter_footer_text' => $letterTemplates['footer_text'],
        ];
    }

    /**
     * Build sample admission letter data from defaults (admin/registrar preview).
     */
    public function buildPreviewLetterData(
        ?AdmissionFormDefault $defaults,
        string $offerType = 'regular',
        ?string $conditionalSubject = null
    ): array {
        $offerType = AdmissionFormData::normalizeOfferType($offerType);
        $letterTemplates = $defaults
            ? $defaults->letterContent()
            : AdmissionLetterContent::defaults();

        $academicYear = $defaults && $defaults->academic_year
            ? $defaults->academic_year
            : '2025/2026';
        $level = $defaults && trim((string) $defaults->level) !== ''
            ? trim((string) $defaults->level)
            : '100';
        $totalFees = 3500.00;
        $minimumFeePercentage = $defaults && $defaults->minimum_fee_percentage !== null
            ? (float) $defaults->minimum_fee_percentage
            : 60.0;
        $balancePercentage = $defaults && $defaults->balance_percentage !== null
            ? (float) $defaults->balance_percentage
            : max(0, 100 - $minimumFeePercentage);
        $minimumFeeAmount = round($totalFees * $minimumFeePercentage / 100, 2);
        $balanceAmount = round($totalFees * $balancePercentage / 100, 2);

        $programmeStart = !empty($defaults->lectures_begin ?? null)
            ? $defaults->lectures_begin
            : $this->formatLongDate(now()->addWeeks(2));

        $bankPaymentLines = $this->buildBankPaymentLines($defaults);
        $bankPaymentHtml = '';
        if (!empty($bankPaymentLines)) {
            $parts = [];
            foreach ($bankPaymentLines as $bankLine) {
                $parts[] = '<strong>' . e($bankLine) . '</strong>';
            }
            $bankPaymentHtml = ', through any Branch of ' . implode(' or ', $parts);
        }

        $courseTitle = 'COMPUTER SCIENCE';
        $placeholders = [
            'course_title' => $courseTitle,
            'level' => $level,
            'programme_start_date' => $programmeStart,
            'conditional_subject' => $conditionalSubject
                ?: 'Core Mathematics',
            'academic_year' => $academicYear,
            'program_duration' => '4 year',
            'admission_date' => now()->format('d/m/Y'),
            'total_fees' => number_format($totalFees, 2),
            'minimum_fee_percentage' => number_format($minimumFeePercentage, 2) . '%',
            'minimum_fee_amount' => number_format($minimumFeeAmount, 2),
            'balance_percentage' => number_format($balancePercentage, 2) . '%',
            'balance_amount' => number_format($balanceAmount, 2),
            'bank_payment' => $bankPaymentHtml,
        ];

        $offerTitleTemplate = $letterTemplates['offer_titles'][$offerType]
            ?? $letterTemplates['offer_titles']['regular'];
        $offerBodyTemplate = $letterTemplates['offer_bodies'][$offerType]
            ?? $letterTemplates['offer_bodies']['regular'];

        $registrarName = trim((string) ($defaults->registrar_name ?? ''));
        $registrarTitle = trim((string) ($defaults->registrar_title ?? ''));

        return [
            'university_name' => $letterTemplates['header_university_name'],
            'address' => $letterTemplates['header_address'],
            'contact' => $letterTemplates['header_contact'],
            'student_name' => 'SAMPLE STUDENT NAME',
            'student_id' => 'DUC/PREVIEW/0001',
            'email' => 'ducpreview0001@delexesuniversity.edu.gh',
            'phone' => '0240000000',
            'program' => 'Computer Science',
            'course_title' => 'Computer Science',
            'program_duration' => '4 year',
            'department' => 'Sample Department',
            'academic_year' => $academicYear,
            'level' => $level,
            'date_of_birth' => '01/01/2005',
            'gender' => 'M',
            'nationality' => 'Ghanaian',
            'address_full' => 'Sample Address, Accra',
            'admission_date' => $placeholders['admission_date'],
            'programme_start_date' => $placeholders['programme_start_date'],
            'preferred_session' => 'Morning',
            'preferred_campus' => 'Main Campus',
            'date' => now()->format('d/m/Y'),
            'offer_type' => $offerType,
            'conditional_subject' => $placeholders['conditional_subject'],
            'total_fees' => $placeholders['total_fees'],
            'minimum_fee_percentage' => $placeholders['minimum_fee_percentage'],
            'minimum_fee_amount' => $placeholders['minimum_fee_amount'],
            'balance_percentage' => $placeholders['balance_percentage'],
            'balance_amount' => $placeholders['balance_amount'],
            'paid_fees_by_date' => $defaults->paid_fees_by_date ?? '',
            'registration_begins' => $defaults->registration_begins ?? 'TBA',
            'orientation_new_students' => $defaults->orientation_new_students ?? 'TBA',
            'faculty_orientation' => $defaults->faculty_orientation ?? 'TBA',
            'lectures_begin' => $defaults->lectures_begin ?? 'TBA',
            'application_pin' => 'PREVIEW-PIN',
            'registrar_name' => $registrarName !== '' ? $registrarName : 'A TEYE ABERMOR',
            'registrar_title' => $registrarTitle !== '' ? $registrarTitle : 'Deputy Registrar',
            'registrar_signature' => $defaults ? $defaults->registrarSignatureSrc() : null,
            'bank_payment_lines' => $bankPaymentLines,
            'letter_offer_title' => AdmissionLetterContent::render($offerTitleTemplate, $placeholders),
            'letter_offer_body' => AdmissionLetterContent::render($offerBodyTemplate, $placeholders, ['bank_payment']),
            'letter_fees_section_title' => $letterTemplates['fees_section_title'],
            'letter_fees_paragraph' => AdmissionLetterContent::render(
                $letterTemplates['fees_paragraph'],
                $placeholders,
                ['bank_payment']
            ),
            'letter_dates_section_title' => $letterTemplates['dates_section_title'],
            'letter_date_label_registration' => $letterTemplates['date_label_registration'],
            'letter_date_label_orientation' => $letterTemplates['date_label_orientation'],
            'letter_date_label_faculty_orientation' => $letterTemplates['date_label_faculty_orientation'],
            'letter_date_label_lectures_begin' => $letterTemplates['date_label_lectures_begin'],
            'letter_terms' => $letterTemplates['terms'],
            'letter_footer_text' => $letterTemplates['footer_text'],
        ];
    }

    /**
     * Freeze current letter templates onto the issued letter.
     */
    public function ensureLetterContentSnapshot(
        AdmissionFormData $formData,
        ?AdmissionFormDefault $defaults = null,
        bool $force = false
    ): AdmissionFormData {
        if (!$force && !empty($formData->letter_content_snapshot)) {
            return $formData;
        }

        $student = $formData->student;
        $defaults = $defaults ?: ($student ? $this->getDefaultsForStudent($student) : null);
        $content = $defaults
            ? $defaults->letterContent()
            : AdmissionLetterContent::defaults();

        $formData->letter_content_snapshot = $content;
        $formData->save();

        return $formData;
    }

    protected function formatLongDate($date): string
    {
        if (!$date) {
            return '';
        }

        $carbon = $date instanceof \Carbon\Carbon
            ? $date
            : \Carbon\Carbon::parse($date);

        return $carbon->format('jS F, Y');
    }

    protected function buildBankPaymentLines(?AdmissionFormDefault $defaults): array
    {
        if (!$defaults) {
            return [];
        }

        return array_values(array_filter([
            $this->formatBankPaymentLine(
                $defaults->bank_name,
                $defaults->bank_account_name,
                $defaults->bank_account_no,
                $defaults->bank_branch
            ),
            $this->formatBankPaymentLine(
                $defaults->bank_name_2,
                $defaults->bank_account_name_2,
                $defaults->bank_account_no_2,
                $defaults->bank_branch_2
            ),
        ]));
    }

    protected function formatBankPaymentLine(?string $bankName, ?string $accountName, ?string $accountNo, ?string $branch): ?string
    {
        $bankName = trim((string) $bankName);
        if ($bankName === '') {
            return null;
        }

        $accountName = trim((string) $accountName) ?: 'Delexes University College';
        $accountNo = trim((string) $accountNo);
        $branch = trim((string) $branch);

        return "{$bankName} (Account Name: {$accountName} and Account Number: {$accountNo} Branch: {$branch})";
    }

    protected function getDefaultsForStudent(Student $student): ?AdmissionFormDefault
    {
        $academicYear = $student->academic_year;
        $defaults = null;

        if ($academicYear) {
            $defaults = AdmissionFormDefault::where('academic_year', $academicYear)->first();
        }

        if (!$defaults) {
            $defaults = AdmissionFormDefault::first();
        }

        return $defaults;
    }

    /**
     * Copy current registrar signature/name onto the student's letter so later
     * admin signature updates do not rewrite previously issued letters.
     */
    public function ensureRegistrarSnapshot(
        AdmissionFormData $formData,
        ?Student $student = null,
        ?AdmissionFormDefault $defaults = null,
        bool $force = false
    ): AdmissionFormData {
        $hasUsableSignature = !empty($formData->registrar_signature)
            && is_file(storage_path('app/public/' . ltrim($formData->registrar_signature, '/')));

        if (
            !$force
            && $hasUsableSignature
            && trim((string) $formData->registrar_name) !== ''
            && trim((string) $formData->registrar_title) !== ''
        ) {
            return $formData;
        }

        $student = $student ?: $formData->student;
        if (!$student) {
            return $formData;
        }

        $defaults = $defaults ?: $this->getDefaultsForStudent($student);
        if (!$defaults) {
            return $formData;
        }

        $updates = [];

        if ($force || trim((string) $formData->registrar_name) === '') {
            $name = trim((string) $defaults->registrar_name);
            if ($name !== '') {
                $updates['registrar_name'] = $name;
            }
        }

        if ($force || trim((string) $formData->registrar_title) === '') {
            $title = trim((string) $defaults->registrar_title);
            if ($title !== '') {
                $updates['registrar_title'] = $title;
            }
        }

        if ($force || !$hasUsableSignature) {
            $sourceRelative = $defaults->registrar_signature;
            if (!empty($sourceRelative) && Storage::disk('public')->exists($sourceRelative)) {
                $extension = pathinfo($sourceRelative, PATHINFO_EXTENSION) ?: 'png';
                $destRelative = 'admission_letter_signatures/'
                    . ($formData->id ?: ('s' . $student->id)) . '_'
                    . Str::random(8) . '.'
                    . strtolower($extension);

                Storage::disk('public')->copy($sourceRelative, $destRelative);

                if (!empty($formData->registrar_signature)
                    && $formData->registrar_signature !== $sourceRelative
                    && Storage::disk('public')->exists($formData->registrar_signature)
                ) {
                    Storage::disk('public')->delete($formData->registrar_signature);
                }

                $updates['registrar_signature'] = $destRelative;
            }
        }

        if (!empty($updates)) {
            $formData->fill($updates);
            $formData->save();
        }

        return $formData;
    }

    /**
     * Create download record for admission form (HTML/PDF - no file path needed)
     */
    public function createDownloadRecord(Student $student)
    {
        return \App\Models\Download::create([
            'student_id' => $student->id,
            'document_type' => 'admission_form',
            'file_path' => 'html', // Mark as HTML view
            'file_name' => 'Admission Form - ' . $student->student_id,
            'academic_year' => $student->academic_year,
        ]);
    }
}
