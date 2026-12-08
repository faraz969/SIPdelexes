<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Application;
use App\Models\Course;
use App\Models\Department;
use App\Models\AdmissionFormData;
use App\Models\Program;
use App\Models\SiteSetting;
use App\Services\SIPAutomationService;
use App\Services\AdmissionFormService;
use App\Services\CourseEnrollmentService;
use App\Services\SmsService;

class RegistrarController extends Controller
{
    protected $sipAutomationService;
    protected $admissionFormService;
    protected $smsService;

    public function __construct(
        SIPAutomationService $sipAutomationService,
        AdmissionFormService $admissionFormService,
        SmsService $smsService
    ) {
        $this->sipAutomationService = $sipAutomationService;
        $this->admissionFormService = $admissionFormService;
        $this->smsService = $smsService;
    }
    public function dashboard(Request $request)
    {
        $academicYear = trim((string) $request->get('academic_year', ''));
        $departmentId = $request->get('department_id');
        $programId = $request->get('program_id');
        $search = trim((string) $request->get('search', ''));

        $departments = Department::orderBy('name')->get();

        $academicYears = Application::where('status', '!=', 'draft')
            ->whereNotNull('academic_year')
            ->where('academic_year', '!=', '')
            ->distinct()
            ->orderBy('academic_year', 'desc')
            ->pluck('academic_year');

        $programsQuery = Program::where('is_active', true)->orderBy('name');
        if (!empty($departmentId)) {
            $programsQuery->where('department_id', $departmentId);
        }
        $programs = $programsQuery->get();

        if (!empty($programId) && !$programs->contains('id', (int) $programId)) {
            $programId = null;
        }

        $baseQuery = Application::query()->where('status', '!=', 'draft');

        if ($academicYear !== '') {
            $baseQuery->where('academic_year', $academicYear);
        }

        if (!empty($departmentId)) {
            $baseQuery->where(function ($query) use ($departmentId) {
                $query->where('department_id', $departmentId)
                    ->orWhereJsonContains('department_ids', (int) $departmentId)
                    ->orWhereJsonContains('department_ids', (string) $departmentId);
            });
        }

        if (!empty($programId)) {
            $baseQuery->whereSelectedProgram($programId);
        }

        if ($search !== '') {
            $baseQuery->search($search);
        }

        $pendingApplications = (clone $baseQuery)
            ->with(['user', 'department', 'examRecords.subjects', 'admissionForm'])
            ->where('hod_status', 'approved')
            ->whereIn('registrar_status', Application::REGISTRAR_ACTIONABLE)
            ->orderBy('hod_reviewed_at', 'desc')
            ->get();

        $reviewedApplications = (clone $baseQuery)
            ->with(['user', 'department', 'examRecords.subjects', 'admissionForm'])
            ->whereIn('registrar_status', ['approved', 'rejected'])
            ->orderBy('registrar_reviewed_at', 'desc')
            ->get();

        $allApplications = (clone $baseQuery)
            ->with(['user', 'department', 'examRecords.subjects', 'admissionForm'])
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'pending' => (clone $baseQuery)
                ->where('hod_status', 'approved')
                ->whereIn('registrar_status', Application::REGISTRAR_ACTIONABLE)
                ->count(),
            'interview_required' => (clone $baseQuery)
                ->where('registrar_status', 'interview_required')
                ->count(),
            'examination_required' => (clone $baseQuery)
                ->where('registrar_status', 'examination_required')
                ->count(),
            'approved' => (clone $baseQuery)->where('registrar_status', 'approved')->count(),
            'rejected' => (clone $baseQuery)->where('registrar_status', 'rejected')->count(),
            'total_applications' => (clone $baseQuery)->count(),
        ];

        return view('registrar.dashboard', compact(
            'pendingApplications',
            'reviewedApplications',
            'allApplications',
            'stats',
            'departments',
            'academicYears',
            'academicYear',
            'departmentId',
            'programs',
            'programId',
            'search'
        ));
    }

    /**
     * List applications by registrar review status.
     */
    public function applications(Request $request, $status)
    {
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            abort(404);
        }

        $academicYear = trim((string) $request->get('academic_year', ''));
        $departmentId = $request->get('department_id');
        $programId = $request->get('program_id');
        $search = trim((string) $request->get('search', ''));

        $departments = Department::orderBy('name')->get();

        $academicYears = Application::where('status', '!=', 'draft')
            ->whereNotNull('academic_year')
            ->where('academic_year', '!=', '')
            ->distinct()
            ->orderBy('academic_year', 'desc')
            ->pluck('academic_year');

        $programsQuery = Program::where('is_active', true)->orderBy('name');
        if (!empty($departmentId)) {
            $programsQuery->where('department_id', $departmentId);
        }
        $programs = $programsQuery->get();

        if (!empty($programId) && !$programs->contains('id', (int) $programId)) {
            $programId = null;
        }

        $baseQuery = Application::query()->where('status', '!=', 'draft');

        if ($academicYear !== '') {
            $baseQuery->where('academic_year', $academicYear);
        }

        if (!empty($departmentId)) {
            $baseQuery->where(function ($query) use ($departmentId) {
                $query->where('department_id', $departmentId)
                    ->orWhereJsonContains('department_ids', (int) $departmentId)
                    ->orWhereJsonContains('department_ids', (string) $departmentId);
            });
        }

        if (!empty($programId)) {
            $baseQuery->whereSelectedProgram($programId);
        }

        if ($search !== '') {
            $baseQuery->search($search);
        }

        if ($status === 'pending') {
            $baseQuery->where('hod_status', 'approved')
                ->whereIn('registrar_status', Application::REGISTRAR_ACTIONABLE);
            $baseQuery->orderBy('hod_reviewed_at', 'desc');
        } else {
            $baseQuery->where('registrar_status', $status);
            $baseQuery->orderBy('registrar_reviewed_at', 'desc');
        }

        $applications = $baseQuery
            ->with(['user', 'department', 'examRecords.subjects', 'admissionForm', 'admissionFormData', 'student.admissionFormData'])
            ->get();

        $titles = [
            'pending' => 'Pending Applications',
            'interview_required' => 'Interview Required',
            'examination_required' => 'Examination Required',
            'approved' => 'Approved Applications',
            'rejected' => 'Rejected Applications',
        ];

        return view('registrar.applications.index', [
            'applications' => $applications,
            'status' => $status,
            'pageTitle' => $titles[$status],
            'departments' => $departments,
            'academicYears' => $academicYears,
            'academicYear' => $academicYear,
            'departmentId' => $departmentId,
            'programs' => $programs,
            'programId' => $programId,
            'search' => $search,
        ]);
    }

    public function pendingApplications(Request $request)
    {
        return $this->applications($request, 'pending');
    }

    public function approvedApplications(Request $request)
    {
        return $this->applications($request, 'approved');
    }

    public function rejectedApplications(Request $request)
    {
        return $this->applications($request, 'rejected');
    }

    public function showApplication(Application $application)
    {
        // Prevent registrar from viewing draft applications
        if ($application->status === 'draft') {
            abort(403, 'You cannot view draft applications.');
        }
        
        $application->load(['user', 'department', 'admissionForm', 'student.admissionFormData', 'student.program']);
        $examRecords = \App\Models\ExamRecord::with('subjects')
            ->where('application_id', $application->id)
            ->get();

        $student = $application->student;
        $admissionFormData = $student ? $student->admissionFormData : null;
        $programs = Program::with('department')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $data = is_array($application->data) ? $application->data : [];
        $pendingReadmit = (isset($data['_pending_readmit']) && is_array($data['_pending_readmit']))
            ? $data['_pending_readmit']
            : [];
        $needsReadmit = $application->registrar_status === 'approved' && !$student;
        
        return view('registrar.application.show', compact(
            'application',
            'examRecords',
            'student',
            'admissionFormData',
            'programs',
            'pendingReadmit',
            'needsReadmit'
        ));
    }

    public function approveApplication(Request $request, Application $application)
    {
        // Prevent registrar from approving draft applications
        if ($application->status === 'draft') {
            abort(403, 'You cannot approve draft applications.');
        }
        
        // Ensure registrar can only approve applications that have been approved by HOD
        if ($application->hod_status !== 'approved') {
            return redirect()->route('registrar.dashboard')
                ->with('error', 'You can only approve applications that have been approved by HOD.');
        }

        if (!in_array($application->registrar_status, Application::REGISTRAR_ACTIONABLE, true)) {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'This application is already finalized and cannot be approved again.');
        }

        $request->validate([
            'level' => 'required|in:' . implode(',', \App\Models\Student::LEVELS),
            'offer_type' => 'required|in:' . implode(',', AdmissionFormData::OFFER_TYPES),
            'conditional_subject' => 'required_if:offer_type,conditional|nullable|string|max:255',
            'comments' => 'nullable|string|max:1000',
        ]);

        try {
            $student = $this->sipAutomationService->processAdmissionApproval(
                $application,
                $request->comments,
                $request->level
            );
            
            // Apply admission form defaults (set by admin) for this student, by academic year
            $academicYear = $application->academic_year;
            $defaults = \App\Models\AdmissionFormDefault::where('academic_year', $academicYear)->first();
            if (!$defaults) {
                // Fallback to any default if specific academic year not found
                $defaults = \App\Models\AdmissionFormDefault::first();
            }
            $program = $student->program;
            $totalFees = $program && $program->price !== null ? $program->price : null;
            $offerType = AdmissionFormData::normalizeOfferType($request->offer_type);

            $formData = AdmissionFormData::updateOrCreate(
                ['student_id' => $student->id],
                [
                    'application_id' => $application->id,
                    'offer_type' => $offerType,
                    'conditional_subject' => $offerType === 'conditional'
                        ? trim((string) $request->conditional_subject)
                        : null,
                    'total_fees' => $totalFees,
                    'minimum_fee_percentage' => $defaults->minimum_fee_percentage ?? null,
                    'balance_percentage' => $defaults->balance_percentage ?? null,
                    'paid_fees_by_date' => $defaults->paid_fees_by_date ?? null,
                    'registration_begins' => $defaults->registration_begins ?? null,
                    'orientation_new_students' => $defaults->orientation_new_students ?? null,
                    'faculty_orientation' => $defaults->faculty_orientation ?? null,
                    'lectures_begin' => $defaults->lectures_begin ?? null,
                ]
            );

            // Freeze registrar signature/name/letter text on this letter so later
            // default updates do not rewrite previously issued admission forms.
            $this->admissionFormService->ensureRegistrarSnapshot($formData, $student, $defaults, true);
            $this->admissionFormService->ensureLetterContentSnapshot($formData, $defaults, true);

            // Create download record for admission form (HTML/PDF view)
            try {
                $this->admissionFormService->createDownloadRecord($student);
                
                \Log::info("Admission form download record created", [
                    'student_id' => $student->student_id,
                ]);
            } catch (\Exception $e) {
                \Log::error('Failed to create admission form download record', [
                    'student_id' => $student->student_id,
                    'error' => $e->getMessage(),
                ]);
                // Don't fail the approval if download record creation fails
            }
            
            return redirect()->route('registrar.dashboard')
                ->with('success', 'Admission approved successfully. SIP account created and admission letter generated.');
        } catch (\Exception $e) {
            \Log::error('Registrar Approval Failed', [
                'application_id' => $application->id,
                'error' => $e->getMessage(),
            ]);

            $data = is_array($application->data) ? $application->data : [];
            $data['_erp_last_error'] = $e->getMessage();
            $data['_erp_last_error_at'] = now()->toDateTimeString();
            $application->data = $data;
            $application->save();
            
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Mark application as requiring an interview (no SIP/letter yet). Sends SMS.
     */
    public function requireInterview(Request $request, Application $application)
    {
        if ($application->status === 'draft') {
            abort(403, 'You cannot update draft applications.');
        }

        if ($application->hod_status !== 'approved') {
            return redirect()->route('registrar.dashboard')
                ->with('error', 'You can only update applications that have been approved by HOD.');
        }

        if (!in_array($application->registrar_status, Application::REGISTRAR_ACTIONABLE, true)) {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'This application is already finalized.');
        }

        $validated = $request->validate([
            'interview_scheduled_at' => 'required|string|max:255',
            'interview_details' => 'required|string|max:2000',
            'comments' => 'nullable|string|max:1000',
        ]);

        $application->update([
            'registrar_status' => 'interview_required',
            'interview_scheduled_at' => trim($validated['interview_scheduled_at']),
            'interview_details' => trim($validated['interview_details']),
            'registrar_comments' => $validated['comments'] ?? $application->registrar_comments,
            'registrar_reviewed_at' => now(),
        ]);

        $smsSent = $this->sendPreAdmissionSms(
            $application,
            'interview',
            $application->interview_scheduled_at,
            $application->interview_details
        );

        return redirect()->route('registrar.applications.show', $application->id)
            ->with('success', 'Interview required set.'
                . ($smsSent ? ' SMS sent to the applicant.' : ' SMS could not be sent — please notify the applicant manually.'));
    }

    /**
     * Mark application as requiring an entrance examination (no SIP/letter yet). Sends SMS.
     */
    public function requireExamination(Request $request, Application $application)
    {
        if ($application->status === 'draft') {
            abort(403, 'You cannot update draft applications.');
        }

        if ($application->hod_status !== 'approved') {
            return redirect()->route('registrar.dashboard')
                ->with('error', 'You can only update applications that have been approved by HOD.');
        }

        if (!in_array($application->registrar_status, Application::REGISTRAR_ACTIONABLE, true)) {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'This application is already finalized.');
        }

        $validated = $request->validate([
            'examination_scheduled_at' => 'required|string|max:255',
            'examination_details' => 'required|string|max:2000',
            'comments' => 'nullable|string|max:1000',
        ]);

        $application->update([
            'registrar_status' => 'examination_required',
            'examination_scheduled_at' => trim($validated['examination_scheduled_at']),
            'examination_details' => trim($validated['examination_details']),
            'registrar_comments' => $validated['comments'] ?? $application->registrar_comments,
            'registrar_reviewed_at' => now(),
        ]);

        $smsSent = $this->sendPreAdmissionSms(
            $application,
            'examination',
            $application->examination_scheduled_at,
            $application->examination_details
        );

        return redirect()->route('registrar.applications.show', $application->id)
            ->with('success', 'Examination required set.'
                . ($smsSent ? ' SMS sent to the applicant.' : ' SMS could not be sent — please notify the applicant manually.'));
    }

    protected function sendPreAdmissionSms(Application $application, string $type, string $when, string $details): bool
    {
        $application->loadMissing(['user', 'admissionForm']);
        $user = $application->user;
        $phone = $user->phone
            ?? optional($application->admissionForm)->telephone
            ?? null;

        if (!$user || empty($phone)) {
            \Log::warning('Pre-admission SMS skipped: no phone', [
                'application_id' => $application->id,
                'type' => $type,
            ]);
            return false;
        }

        $name = $user->name ?: 'Applicant';
        if ($type === 'interview') {
            $message = "Dear {$name}, Delexes University College requires you to attend an admission interview on {$when}. Details: {$details}. Please contact Admissions if you have questions.";
        } else {
            $message = "Dear {$name}, Delexes University College requires you to take an entrance examination on {$when}. Details: {$details}. Please contact Admissions if you have questions.";
        }

        try {
            return (bool) $this->smsService->send($phone, $message);
        } catch (\Exception $e) {
            \Log::error('Pre-admission SMS failed', [
                'application_id' => $application->id,
                'type' => $type,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Reissue / update admission offer letter for an already-approved application.
     * Does not recreate SIP/ERP accounts — only updates offer wording (and optional level).
     */
    public function reissueAdmissionOffer(Request $request, Application $application)
    {
        if ($application->status === 'draft') {
            abort(403, 'You cannot reissue offers for draft applications.');
        }

        if ($application->registrar_status !== 'approved') {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'You can only reissue an admission letter after the application has been approved.');
        }

        $request->validate([
            'level' => 'required|in:' . implode(',', \App\Models\Student::LEVELS),
            'offer_type' => 'required|in:' . implode(',', AdmissionFormData::OFFER_TYPES),
            'conditional_subject' => 'required_if:offer_type,conditional|nullable|string|max:255',
            'comments' => 'nullable|string|max:1000',
            'require_reaccept' => 'nullable|boolean',
        ]);

        $student = $application->student;
        if (!$student) {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'No student record found for this application. Approve the application first.');
        }

        $formData = $student->admissionFormData;
        if (!$formData) {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'Admission form data not found for this student.');
        }

        $offerType = AdmissionFormData::normalizeOfferType($request->offer_type);
        $conditionalSubject = $offerType === 'conditional'
            ? trim((string) $request->conditional_subject)
            : null;

        $oldOfferType = $formData->offer_type;
        $oldSubject = $formData->conditional_subject;
        $oldLevel = $student->level;
        $offerChanged = $oldOfferType !== $offerType
            || (string) ($oldSubject ?? '') !== (string) ($conditionalSubject ?? '');

        $student->update([
            'level' => $request->level,
        ]);

        $updates = [
            'offer_type' => $offerType,
            'conditional_subject' => $conditionalSubject,
        ];

        // If the offer wording changed, require the student to accept again (default on).
        $requireReaccept = $request->boolean('require_reaccept', true);
        if ($offerChanged && $requireReaccept) {
            $updates['offer_accepted_at'] = null;
        }

        $formData->update($updates);

        if ($request->filled('comments')) {
            $application->update([
                'registrar_comments' => trim(
                    trim((string) $application->registrar_comments)
                    . "\n[Reissue " . now()->format('Y-m-d H:i') . '] '
                    . $request->comments
                ),
            ]);
        }

        try {
            \App\Models\Download::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'document_type' => 'admission_form',
                ],
                [
                    'file_path' => 'html',
                    'file_name' => 'Admission Form - ' . $student->student_id,
                    'academic_year' => $student->academic_year,
                ]
            );
        } catch (\Exception $e) {
            \Log::warning('Reissue: ensure admission download record failed', [
                'student_id' => $student->student_id,
                'error' => $e->getMessage(),
            ]);
        }

        \Log::info('Admission offer reissued by registrar', [
            'application_id' => $application->id,
            'student_id' => $student->student_id,
            'old_offer_type' => $oldOfferType,
            'new_offer_type' => $offerType,
            'old_level' => $oldLevel,
            'new_level' => $request->level,
            'registrar_id' => Auth::id(),
        ]);

        $message = 'Admission letter reissued as '
            . ucfirst(str_replace('-', ' ', $offerType))
            . '. The student will see the updated letter in SIP.';
        if ($offerChanged && $requireReaccept && $formData->fresh()->offer_accepted_at === null) {
            $message .= ' They must accept the new offer again before downloading the PDF.';
        }

        return redirect()->route('registrar.applications.show', $application->id)
            ->with('success', $message);
    }

    /**
     * Change admitted student's program: delete SIP/ERP student and re-admit.
     * Also used to complete re-admission when the SIP student is missing after a failed change.
     */
    public function changeProgram(Request $request, Application $application)
    {
        if ($application->status === 'draft') {
            abort(403, 'You cannot change program for draft applications.');
        }

        if ($application->registrar_status !== 'approved') {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'You can only change program after the application has been approved.');
        }

        $needsReadmit = !$application->student;

        $request->validate([
            'program_id' => 'required|exists:programs,id',
            'level' => 'nullable|in:' . implode(',', \App\Models\Student::LEVELS),
            'offer_type' => 'nullable|in:' . implode(',', AdmissionFormData::OFFER_TYPES),
            'conditional_subject' => 'required_if:offer_type,conditional|nullable|string|max:255',
            'comments' => 'nullable|string|max:1000',
            'confirm_readmit' => $needsReadmit ? 'nullable' : 'accepted',
        ], [
            'confirm_readmit.accepted' => 'You must confirm that the student will be deleted and re-admitted.',
        ]);

        $program = Program::with('department')->findOrFail($request->program_id);

        try {
            if ($needsReadmit) {
                $student = $this->sipAutomationService->completeReadmitForApprovedApplication(
                    $application,
                    $program,
                    $request->input('level'),
                    $request->input('offer_type'),
                    $request->input('conditional_subject'),
                    $request->input('comments')
                );

                return redirect()->route('registrar.applications.show', $application->id)
                    ->with(
                        'success',
                        'Re-admission completed for '
                        . $program->name
                        . '. Student ID: '
                        . $student->student_id
                        . '. Login credentials were sent by SMS/email.'
                    );
            }

            $student = $this->sipAutomationService->changeProgramAndReadmit(
                $application,
                $program,
                $request->input('level'),
                $request->input('offer_type'),
                $request->input('conditional_subject'),
                $request->input('comments')
            );

            return redirect()->route('registrar.applications.show', $application->id)
                ->with(
                    'success',
                    'Program changed and student re-admitted as '
                    . $program->name
                    . '. Student ID: '
                    . $student->student_id
                    . '. New login credentials were sent by SMS/email.'
                );
        } catch (\Exception $e) {
            \Log::error('Registrar program change / readmit failed', [
                'application_id' => $application->id,
                'program_id' => $program->id,
                'needs_readmit' => $needsReadmit,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', $e->getMessage());
        }
    }

    public function rejectApplication(Request $request, Application $application)
    {
        // Prevent registrar from rejecting draft applications
        if ($application->status === 'draft') {
            abort(403, 'You cannot reject draft applications.');
        }
        
        // Ensure registrar can only reject applications that have been approved by HOD
        if ($application->hod_status !== 'approved') {
            return redirect()->route('registrar.dashboard')
                ->with('error', 'You can only reject applications that have been approved by HOD.');
        }

        if (!in_array($application->registrar_status, Application::REGISTRAR_ACTIONABLE, true)) {
            return redirect()->route('registrar.applications.show', $application->id)
                ->with('error', 'This application is already finalized.');
        }

        $request->validate([
            'comments' => 'required|string|max:1000'
        ]);

        $application->update([
            'registrar_status' => 'rejected',
            'registrar_comments' => $request->comments,
            'registrar_reviewed_at' => now(),
        ]);

        // Update main status based on workflow
        $application->updateMainStatus();

        return redirect()->route('registrar.dashboard')
            ->with('success', 'Application rejected.');
    }

    /**
     * View deferment requests
     */
    public function deferments()
    {
        $pendingDeferments = \App\Models\Deferment::with(['student.user', 'student.program', 'hodReviewer'])
            ->where('status', 'pending')
            ->where('hod_status', 'approved')
            ->where('registrar_status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        $allDeferments = \App\Models\Deferment::with(['student.user', 'student.program', 'approver', 'hodReviewer'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('registrar.deferments', compact('pendingDeferments', 'allDeferments'));
    }

    /**
     * Approve deferment
     */
    public function approveDeferment(Request $request, \App\Models\Deferment $deferment)
    {
        if (!$deferment->isPendingRegistrarReview()) {
            return redirect()->route('registrar.deferments')
                ->with('error', 'This deferment must be approved by the HOD before registrar review.');
        }

        $request->validate([
            'comments' => 'nullable|string|max:1000',
        ]);

        $deferment->update([
            'status' => 'approved',
            'registrar_status' => 'approved',
            'registrar_comments' => $request->comments,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        // Update student status
        $student = $deferment->student;
        $student->update([
            'academic_status' => 'deferred',
            'deferred_at' => now(),
        ]);

        // Notify ERP
        try {
            $erpService = app(\App\Services\ERPIntegrationService::class);
            $erpService->notifyDeferment($student->student_id, [
                'defer_from' => $deferment->defer_from,
                'defer_to' => $deferment->defer_to,
                'reason' => $deferment->reason,
            ]);
        } catch (\Exception $e) {
            \Log::error('ERP Deferment Notification Error: ' . $e->getMessage());
        }

        return redirect()->route('registrar.deferments')
            ->with('success', 'Deferment approved successfully.');
    }

    /**
     * Reject deferment
     */
    public function rejectDeferment(Request $request, \App\Models\Deferment $deferment)
    {
        if (!$deferment->isPendingRegistrarReview()) {
            return redirect()->route('registrar.deferments')
                ->with('error', 'This deferment must be approved by the HOD before registrar review.');
        }

        $request->validate([
            'comments' => 'required|string|max:1000',
        ]);

        $deferment->update([
            'status' => 'rejected',
            'registrar_status' => 'rejected',
            'registrar_comments' => $request->comments,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('registrar.deferments')
            ->with('success', 'Deferment rejected.');
    }

    /**
     * Reactivate student
     */
    public function reactivateStudent(Request $request, \App\Models\Deferment $deferment)
    {
        $request->validate([
            'comments' => 'nullable|string|max:1000',
        ]);

        $deferment->update([
            'status' => 'reactivated',
            'reactivated_at' => now(),
        ]);

        $student = $deferment->student;
        $student->update([
            'academic_status' => 'active',
            'reactivated_at' => now(),
        ]);

        // Notify ERP to resume billing
        try {
            $erpService = app(\App\Services\ERPIntegrationService::class);
            $erpService->notifyDeferment($student->student_id, [
                'action' => 'reactivate',
            ]);
        } catch (\Exception $e) {
            \Log::error('ERP Reactivation Notification Error: ' . $e->getMessage());
        }

        return redirect()->route('registrar.deferments')
            ->with('success', 'Student reactivated successfully.');
    }

    public function courseEnrollments(Request $request, CourseEnrollmentService $enrollmentService)
    {
        $filters = [
            'department_id' => $request->filled('department_id') ? (int) $request->department_id : null,
            'program_id' => $request->filled('program_id') ? (int) $request->program_id : null,
            'semester' => $request->get('semester'),
            'academic_year' => $request->get('academic_year', SiteSetting::currentAcademicYear()),
        ];

        $rows = $enrollmentService->getEnrollmentRows($filters);
        $options = $enrollmentService->filterOptions($filters['department_id']);
        $departments = Department::orderBy('name')->get();
        $programsQuery = Program::where('is_active', true)->orderBy('name');
        if (!empty($filters['department_id'])) {
            $programsQuery->where('department_id', $filters['department_id']);
        }
        $programs = $programsQuery->get();

        return view('shared.course-enrollments.index', [
            'rows' => $rows,
            'departments' => $departments,
            'programs' => $programs,
            'semesters' => $options['semesters'],
            'academicYears' => $options['academicYears'],
            'semester' => $filters['semester'] ?? '',
            'academicYear' => $filters['academic_year'] ?? '',
            'programId' => $filters['program_id'],
            'departmentId' => $filters['department_id'],
            'showStudentsRoute' => 'registrar.course-enrollments.students',
            'filterRoute' => 'registrar.course-enrollments',
            'pageTitle' => 'Course Enrollments',
        ]);
    }

    public function courseEnrollmentStudents(Request $request, Course $course, CourseEnrollmentService $enrollmentService)
    {
        $semester = trim((string) $request->get('semester', ''));
        $academicYear = trim((string) $request->get('academic_year', ''));

        if ($semester === '' || $academicYear === '') {
            return redirect()->route('registrar.course-enrollments')
                ->with('error', 'Semester and academic year are required.');
        }

        $students = $enrollmentService->getRegisteredStudents($course, $semester, $academicYear);
        $course->load(['program.department']);

        return view('shared.course-enrollments.students', [
            'course' => $course,
            'students' => $students,
            'semester' => $semester,
            'academicYear' => $academicYear,
            'backRoute' => 'registrar.course-enrollments',
        ]);
    }
}
