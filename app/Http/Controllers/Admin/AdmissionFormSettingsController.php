<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionFormData;
use App\Models\AdmissionFormDefault;
use App\Services\AdmissionFormService;
use App\Support\AdmissionLetterContent;
use Illuminate\Http\Request;

class AdmissionFormSettingsController extends Controller
{
    /**
     * Show the admission form default settings for a given academic year.
     */
    public function edit(Request $request)
    {
        $academicYear = $request->get('academic_year');

        if ($academicYear) {
            $settings = AdmissionFormDefault::where('academic_year', $academicYear)->first();
        } else {
            $settings = AdmissionFormDefault::orderBy('academic_year', 'desc')->first();
            $academicYear = $settings->academic_year ?? '';
        }

        if (!$settings) {
            $settings = new AdmissionFormDefault(['academic_year' => $academicYear]);
        }

        $availableYears = AdmissionFormDefault::whereNotNull('academic_year')
            ->orderBy('academic_year')
            ->pluck('academic_year')
            ->unique();

        $letterContent = $settings->exists
            ? $settings->letterContent()
            : AdmissionLetterContent::defaults();

        return view('admin.admission-form-settings.edit', [
            'settings' => $settings,
            'academicYear' => $academicYear,
            'availableYears' => $availableYears,
            'letterContent' => $letterContent,
            'editRoute' => $this->settingsEditRoute(),
            'updateRoute' => $this->settingsUpdateRoute(),
            'previewRoute' => $this->settingsPreviewRoute(),
            'dashboardRoute' => $this->settingsDashboardRoute(),
        ]);
    }

    /**
     * Preview the admission letter using current defaults + sample student data.
     */
    public function preview(Request $request, AdmissionFormService $admissionFormService)
    {
        $academicYear = trim((string) $request->get('academic_year', ''));
        $offerType = AdmissionFormData::normalizeOfferType($request->get('offer_type', 'regular'));
        $conditionalSubject = trim((string) $request->get('conditional_subject', 'Core Mathematics'));

        $settings = null;
        if ($academicYear !== '') {
            $settings = AdmissionFormDefault::where('academic_year', $academicYear)->first();
        }
        if (!$settings) {
            $settings = AdmissionFormDefault::orderBy('academic_year', 'desc')->first();
        }
        if (!$settings) {
            $settings = new AdmissionFormDefault([
                'academic_year' => $academicYear !== '' ? $academicYear : '2025/2026',
            ]);
        }

        $data = $admissionFormService->buildPreviewLetterData(
            $settings,
            $offerType,
            $conditionalSubject !== '' ? $conditionalSubject : null
        );

        $student = (object) [
            'student_id' => $data['student_id'],
        ];
        $formData = null;
        $download = null;
        $isPreview = true;
        $previewBackUrl = route($this->settingsEditRoute(), [
            'academic_year' => $settings->academic_year ?? $academicYear,
        ]);
        $previewOfferType = $offerType;

        return view('sip.admission-form', compact(
            'student',
            'data',
            'formData',
            'download',
            'isPreview',
            'previewBackUrl',
            'previewOfferType'
        ));
    }

    /**
     * Update the admission form default settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'academic_year' => 'required|string|max:50',
            'level' => 'nullable|string|max:50',
            'minimum_fee_percentage' => 'nullable|numeric|min:0|max:100',
            'balance_percentage' => 'nullable|numeric|min:0|max:100',
            'paid_fees_by_date' => 'nullable|string|max:255',
            'registration_begins' => 'nullable|string|max:255',
            'orientation_new_students' => 'nullable|string|max:255',
            'faculty_orientation' => 'nullable|string|max:255',
            'lectures_begin' => 'nullable|string|max:255',
            'registrar_name' => 'nullable|string|max:255',
            'registrar_title' => 'nullable|string|max:255',
            'registrar_signature' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_name' => 'nullable|string|max:255',
            'bank_branch' => 'nullable|string|max:255',
            'bank_account_no' => 'nullable|string|max:255',
            'payment_reference' => 'nullable|string|max:255',
            'bank_name_2' => 'nullable|string|max:255',
            'bank_account_name_2' => 'nullable|string|max:255',
            'bank_branch_2' => 'nullable|string|max:255',
            'bank_account_no_2' => 'nullable|string|max:255',
            'payment_reference_2' => 'nullable|string|max:255',
            'letter' => 'nullable|array',
        ]);

        $settings = AdmissionFormDefault::firstOrNew([
            'academic_year' => $validated['academic_year'],
        ]);

        if ($request->hasFile('registrar_signature') && $request->file('registrar_signature')->isValid()) {
            // Keep the previous default image on disk. Issued letters may still
            // reference it until their own snapshot copy is created.
            $validated['registrar_signature'] = $request->file('registrar_signature')->store('registrar_signatures', 'public');
        } else {
            unset($validated['registrar_signature']);
        }

        $letterInput = $request->input('letter', []);
        $validated['letter_content'] = $this->normalizeLetterContentInput($letterInput);
        unset($validated['letter']);

        $settings->fill($validated);
        $settings->save();

        return redirect()
            ->route($this->settingsEditRoute(), ['academic_year' => $settings->academic_year])
            ->with('success', 'Admission form defaults updated successfully.');
    }

    protected function settingsEditRoute(): string
    {
        return request()->routeIs('registrar.*')
            ? 'registrar.admission-form-settings.edit'
            : 'admin.admission-form-settings.edit';
    }

    protected function settingsUpdateRoute(): string
    {
        return request()->routeIs('registrar.*')
            ? 'registrar.admission-form-settings.update'
            : 'admin.admission-form-settings.update';
    }

    protected function settingsPreviewRoute(): string
    {
        return request()->routeIs('registrar.*')
            ? 'registrar.admission-form-settings.preview'
            : 'admin.admission-form-settings.preview';
    }

    protected function settingsDashboardRoute(): string
    {
        return request()->routeIs('registrar.*')
            ? 'registrar.dashboard'
            : 'admin.dashboard';
    }

    protected function normalizeLetterContentInput(array $input): array
    {
        $defaults = AdmissionLetterContent::defaults();

        $offerTitles = [];
        $offerBodies = [];
        foreach (['regular', 'conditional', 'mature', 'top-up', 'access'] as $type) {
            $offerTitles[$type] = trim((string) data_get($input, "offer_titles.{$type}", $defaults['offer_titles'][$type]));
            $offerBodies[$type] = trim((string) data_get($input, "offer_bodies.{$type}", $defaults['offer_bodies'][$type]));
        }

        $terms = [];
        for ($i = 0; $i < 4; $i++) {
            $terms[] = trim((string) data_get($input, "terms.{$i}", $defaults['terms'][$i] ?? ''));
        }

        return [
            'header_university_name' => trim((string) ($input['header_university_name'] ?? $defaults['header_university_name'])),
            'header_address' => trim((string) ($input['header_address'] ?? $defaults['header_address'])),
            'header_contact' => trim((string) ($input['header_contact'] ?? $defaults['header_contact'])),
            'offer_titles' => $offerTitles,
            'offer_bodies' => $offerBodies,
            'fees_section_title' => trim((string) ($input['fees_section_title'] ?? $defaults['fees_section_title'])),
            'fees_paragraph' => trim((string) ($input['fees_paragraph'] ?? $defaults['fees_paragraph'])),
            'dates_section_title' => trim((string) ($input['dates_section_title'] ?? $defaults['dates_section_title'])),
            'date_label_registration' => trim((string) ($input['date_label_registration'] ?? $defaults['date_label_registration'])),
            'date_label_orientation' => trim((string) ($input['date_label_orientation'] ?? $defaults['date_label_orientation'])),
            'date_label_faculty_orientation' => trim((string) ($input['date_label_faculty_orientation'] ?? $defaults['date_label_faculty_orientation'])),
            'date_label_lectures_begin' => trim((string) ($input['date_label_lectures_begin'] ?? $defaults['date_label_lectures_begin'])),
            'terms' => $terms,
            'footer_text' => trim((string) ($input['footer_text'] ?? $defaults['footer_text'])),
        ];
    }
}

