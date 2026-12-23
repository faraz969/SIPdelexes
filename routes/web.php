<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\DashboardController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Auth::routes(['register' => false]);

// Disable direct self-signup and route users to PIN purchase flow
Route::get('/register', function () {
    return redirect()->route('registration.create');
})->name('register');

Route::middleware(['auth', 'staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/applications/registrar-approved', [App\Http\Controllers\AdminController::class, 'registrarApprovedApplications'])->name('applications.registrar-approved');
    Route::get('/applications/{id}', [App\Http\Controllers\AdminController::class, 'show'])->name('applications.show');
    Route::put('/applications/{id}/academic-program', [App\Http\Controllers\AdminController::class, 'updateAcademicProgram'])->name('applications.updateAcademicProgram');
    Route::post('/applications/{id}/status', [App\Http\Controllers\AdminController::class, 'updateStatus'])->name('applications.updateStatus');
    Route::put('/applications/{id}/preferences', [App\Http\Controllers\AdminController::class, 'updatePreferences'])->name('applications.updatePreferences');
    Route::delete('/applications/{id}', [App\Http\Controllers\AdminController::class, 'destroy'])->name('applications.destroy');
    
    // Department Management
    Route::resource('departments', App\Http\Controllers\Admin\DepartmentController::class);
    
    // Program Management
    Route::resource('programs', App\Http\Controllers\Admin\ProgramController::class);

    // Course Management
    Route::get('/courses/upload', [App\Http\Controllers\Admin\CourseController::class, 'uploadForm'])->name('courses.upload');
    Route::post('/courses/upload', [App\Http\Controllers\Admin\CourseController::class, 'uploadProcess'])->name('courses.upload.process');
    Route::get('/courses/upload/sample', [App\Http\Controllers\Admin\CourseController::class, 'downloadSampleCsv'])->name('courses.upload.sample');
    Route::resource('courses', App\Http\Controllers\Admin\CourseController::class);
    
    // User Management
    Route::resource('users', App\Http\Controllers\Admin\UserController::class);
    Route::post('/users/{user}/reset-password', [App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->name('users.resetPassword');
    
    // Form Type Management
    Route::resource('form-types', App\Http\Controllers\Admin\FormTypeController::class);
    
    // ERP Integration Management
    Route::prefix('erp')->name('erp.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Admin\ERPController::class, 'dashboard'])->name('dashboard');
        Route::get('/students', [App\Http\Controllers\Admin\ERPController::class, 'students'])->name('students');
        Route::get('/students/{student}', [App\Http\Controllers\Admin\ERPController::class, 'showStudent'])->name('students.show');
        Route::get('/invoices', [App\Http\Controllers\Admin\ERPController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/generate', [App\Http\Controllers\Admin\ERPController::class, 'showGenerateInvoiceForm'])->name('invoices.generate-form');
        Route::post('/invoices/generate', [App\Http\Controllers\Admin\ERPController::class, 'generateInvoice'])->name('invoices.generate');
        Route::get('/invoices/sync', [App\Http\Controllers\Admin\ERPController::class, 'showSyncInvoiceForm'])->name('invoices.sync-form');
        Route::post('/invoices/sync', [App\Http\Controllers\Admin\ERPController::class, 'syncInvoice'])->name('invoices.sync');
        Route::get('/invoices/{invoice}', [App\Http\Controllers\Admin\ERPController::class, 'showInvoice'])->name('invoices.show');
        Route::get('/payments', [App\Http\Controllers\Admin\ERPController::class, 'payments'])->name('payments');
        Route::post('/payments/{payment}/process', [App\Http\Controllers\Admin\ERPController::class, 'processPayment'])->name('payments.process');
        Route::get('/activity-logs', [App\Http\Controllers\Admin\ActivityLogController::class, 'index'])->name('activity-logs');
        Route::get('/activity-logs/{activityLog}', [App\Http\Controllers\Admin\ActivityLogController::class, 'show'])->name('activity-logs.show');
        Route::get('/student-emails', [App\Http\Controllers\Admin\ERPController::class, 'studentEmails'])->name('student-emails');
    });
    
    // Registration Rules Management
    Route::resource('registration-rules', App\Http\Controllers\Admin\RegistrationRuleController::class);

    // Current academic year (applications, receipts, ERP fallbacks)
    Route::get('academic-year-settings', [App\Http\Controllers\Admin\AcademicYearSettingsController::class, 'edit'])->name('academic-year-settings.edit');
    Route::put('academic-year-settings', [App\Http\Controllers\Admin\AcademicYearSettingsController::class, 'update'])->name('academic-year-settings.update');

    Route::get('resits/settings', [App\Http\Controllers\ResitManagementController::class, 'settings'])->name('resits.settings');
    Route::put('resits/settings', [App\Http\Controllers\ResitManagementController::class, 'updateSettings'])->name('resits.settings.update');
    Route::get('resits', [App\Http\Controllers\ResitManagementController::class, 'index'])->name('resits.index');
    Route::post('resits/evaluate', [App\Http\Controllers\ResitManagementController::class, 'evaluatePublished'])->name('resits.evaluate');
    Route::get('resits/periods', [App\Http\Controllers\ResitManagementController::class, 'periods'])->name('resits.periods');
    Route::post('resits/periods', [App\Http\Controllers\ResitManagementController::class, 'storePeriod'])->name('resits.periods.store');
    Route::post('resits/periods/{period}/open', [App\Http\Controllers\ResitManagementController::class, 'openPeriod'])->name('resits.periods.open');
    Route::post('resits/periods/{period}/close', [App\Http\Controllers\ResitManagementController::class, 'closePeriod'])->name('resits.periods.close');
    Route::get('resits/reports', [App\Http\Controllers\ResitManagementController::class, 'reports'])->name('resits.reports');
    Route::get('resits/audit', [App\Http\Controllers\ResitManagementController::class, 'audit'])->name('resits.audit');
    Route::get('resits/pools/{pool}', [App\Http\Controllers\ResitManagementController::class, 'showPool'])->name('resits.pools.show');
    Route::get('resits/pools/{pool}/attendance', [App\Http\Controllers\ResitManagementController::class, 'attendanceList'])->name('resits.pools.attendance');
    Route::post('resits/pools/{pool}/publish', [App\Http\Controllers\ResitManagementController::class, 'publishPool'])->name('resits.pools.publish');
    Route::post('resits/eligibilities/{eligibility}/attendance', [App\Http\Controllers\ResitManagementController::class, 'attendance'])->name('resits.eligibilities.attendance');
    Route::post('resits/eligibilities/{eligibility}/result', [App\Http\Controllers\ResitManagementController::class, 'recordResult'])->name('resits.eligibilities.result');

    // Admission Form Default Settings
    Route::get('admission-form-settings', [App\Http\Controllers\Admin\AdmissionFormSettingsController::class, 'edit'])->name('admission-form-settings.edit');
    Route::put('admission-form-settings', [App\Http\Controllers\Admin\AdmissionFormSettingsController::class, 'update'])->name('admission-form-settings.update');
    Route::get('admission-form-settings/preview', [App\Http\Controllers\Admin\AdmissionFormSettingsController::class, 'preview'])->name('admission-form-settings.preview');
    Route::get('admission-payments', [App\Http\Controllers\Admin\AdmissionPaymentController::class, 'index'])->name('admission-payments.index');
    Route::get('bank-payment-slips', [App\Http\Controllers\Admin\BankPaymentSlipController::class, 'index'])->name('bank-payment-slips.index');
    Route::get('bank-payment-slips/{payment}', [App\Http\Controllers\Admin\BankPaymentSlipController::class, 'show'])->name('bank-payment-slips.show');
    Route::get('bank-payment-slips/{payment}/slip', [App\Http\Controllers\Admin\BankPaymentSlipController::class, 'slip'])->name('bank-payment-slips.slip');

    Route::resource('sip-documents', App\Http\Controllers\Admin\SipDocumentController::class)->except(['show']);
    Route::get('sip-documents/{sip_document}/file', [App\Http\Controllers\Admin\SipDocumentController::class, 'file'])->name('sip-documents.file');

    Route::resource('sip-notes', App\Http\Controllers\Admin\SipNoteController::class)->except(['show']);
    
    // Lecturers Management
    Route::resource('lecturers', App\Http\Controllers\Admin\LecturerController::class);

    // Sessions, Campuses, and Intakes Management
    Route::resource('sessions', App\Http\Controllers\Admin\SessionController::class);
    Route::resource('campuses', App\Http\Controllers\Admin\CampusController::class);
    Route::resource('intakes', App\Http\Controllers\Admin\IntakeController::class);
});

// HOD Routes
Route::middleware(['auth', 'role:hod'])->prefix('hod')->name('hod.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\HODController::class, 'dashboard'])->name('dashboard');
    Route::get('/applications/pending', [App\Http\Controllers\HODController::class, 'pendingApplications'])->name('applications.pending');
    Route::get('/applications/approved', [App\Http\Controllers\HODController::class, 'approvedApplications'])->name('applications.approved');
    Route::get('/applications/rejected', [App\Http\Controllers\HODController::class, 'rejectedApplications'])->name('applications.rejected');
    Route::get('/applications/{application}', [App\Http\Controllers\HODController::class, 'showApplication'])->name('applications.show');
    Route::post('/applications/{application}/approve', [App\Http\Controllers\HODController::class, 'approveApplication'])->name('applications.approve');
    Route::post('/applications/{application}/reject', [App\Http\Controllers\HODController::class, 'rejectApplication'])->name('applications.reject');

    Route::get('/deferments', [App\Http\Controllers\HODController::class, 'deferments'])->name('deferments');
    Route::post('/deferments/{deferment}/approve', [App\Http\Controllers\HODController::class, 'approveDeferment'])->name('deferments.approve');
    Route::post('/deferments/{deferment}/reject', [App\Http\Controllers\HODController::class, 'rejectDeferment'])->name('deferments.reject');

    Route::resource('courses', App\Http\Controllers\HODCourseController::class);
    Route::get('/course-enrollments', [App\Http\Controllers\HODCourseController::class, 'enrollments'])->name('course-enrollments');
    Route::get('/course-enrollments/{course}/students', [App\Http\Controllers\HODCourseController::class, 'enrollmentStudents'])->name('course-enrollments.students');

    Route::resource('semester-offerings', App\Http\Controllers\SemesterCourseOfferingController::class);
    Route::post('/semester-offerings/{semester_offering}/toggle-publish', [App\Http\Controllers\SemesterCourseOfferingController::class, 'togglePublish'])->name('semester-offerings.toggle-publish');

    // Course Results (HOD approval)
    Route::get('/results', [App\Http\Controllers\HODResultsController::class, 'index'])->name('results.index');
    Route::get('/results/{sheet}', [App\Http\Controllers\HODResultsController::class, 'show'])->name('results.show');
    Route::post('/results/{sheet}/approve', [App\Http\Controllers\HODResultsController::class, 'approve'])->name('results.approve');
    Route::post('/results/{sheet}/return', [App\Http\Controllers\HODResultsController::class, 'returnSheet'])->name('results.return');
});

// President Routes
Route::middleware(['auth', 'role:president'])->prefix('president')->name('president.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\PresidentController::class, 'dashboard'])->name('dashboard');
    Route::get('/applications/{application}', [App\Http\Controllers\PresidentController::class, 'showApplication'])->name('applications.show');
    // Comment-only endpoint (status updates disabled)
    Route::post('/applications/{application}/comment', [App\Http\Controllers\PresidentController::class, 'commentApplication'])->name('applications.comment');
});

// Registrar Routes
Route::middleware(['auth', 'role:registrar'])->prefix('registrar')->name('registrar.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\RegistrarController::class, 'dashboard'])->name('dashboard');
    Route::get('/applications/pending', [App\Http\Controllers\RegistrarController::class, 'pendingApplications'])->name('applications.pending');
    Route::get('/applications/approved', [App\Http\Controllers\RegistrarController::class, 'approvedApplications'])->name('applications.approved');
    Route::get('/applications/rejected', [App\Http\Controllers\RegistrarController::class, 'rejectedApplications'])->name('applications.rejected');
    Route::get('/applications/{application}', [App\Http\Controllers\RegistrarController::class, 'showApplication'])->name('applications.show');
    Route::post('/applications/{application}/approve', [App\Http\Controllers\RegistrarController::class, 'approveApplication'])->name('applications.approve');
    Route::post('/applications/{application}/require-interview', [App\Http\Controllers\RegistrarController::class, 'requireInterview'])->name('applications.require-interview');
    Route::post('/applications/{application}/require-examination', [App\Http\Controllers\RegistrarController::class, 'requireExamination'])->name('applications.require-examination');
    Route::post('/applications/{application}/reissue-offer', [App\Http\Controllers\RegistrarController::class, 'reissueAdmissionOffer'])->name('applications.reissue-offer');
    Route::post('/applications/{application}/change-program', [App\Http\Controllers\RegistrarController::class, 'changeProgram'])->name('applications.change-program');
    Route::post('/applications/{application}/reject', [App\Http\Controllers\RegistrarController::class, 'rejectApplication'])->name('applications.reject');
    
    // Deferment Management
    Route::get('/deferments', [App\Http\Controllers\RegistrarController::class, 'deferments'])->name('deferments');
    Route::post('/deferments/{deferment}/approve', [App\Http\Controllers\RegistrarController::class, 'approveDeferment'])->name('deferments.approve');
    Route::post('/deferments/{deferment}/reject', [App\Http\Controllers\RegistrarController::class, 'rejectDeferment'])->name('deferments.reject');
    Route::post('/deferments/{deferment}/reactivate', [App\Http\Controllers\RegistrarController::class, 'reactivateStudent'])->name('deferments.reactivate');

    // Transcript requests
    Route::get('/transcripts', [App\Http\Controllers\RegistrarTranscriptController::class, 'index'])->name('transcripts.index');
    Route::post('/transcripts/{transcriptRequest}/approve', [App\Http\Controllers\RegistrarTranscriptController::class, 'approve'])->name('transcripts.approve');
    Route::post('/transcripts/{transcriptRequest}/reject', [App\Http\Controllers\RegistrarTranscriptController::class, 'reject'])->name('transcripts.reject');
    Route::get('/transcripts/{transcriptRequest}/download', [App\Http\Controllers\RegistrarTranscriptController::class, 'download'])->name('transcripts.download');

    Route::get('/course-enrollments', [App\Http\Controllers\RegistrarController::class, 'courseEnrollments'])->name('course-enrollments');
    Route::get('/course-enrollments/{course}/students', [App\Http\Controllers\RegistrarController::class, 'courseEnrollmentStudents'])->name('course-enrollments.students');

    // Admission Form Defaults (letter text, fees %, registrar signature, banks)
    Route::get('admission-form-settings', [App\Http\Controllers\Admin\AdmissionFormSettingsController::class, 'edit'])->name('admission-form-settings.edit');
    Route::put('admission-form-settings', [App\Http\Controllers\Admin\AdmissionFormSettingsController::class, 'update'])->name('admission-form-settings.update');
    Route::get('admission-form-settings/preview', [App\Http\Controllers\Admin\AdmissionFormSettingsController::class, 'preview'])->name('admission-form-settings.preview');

    Route::resource('semester-offerings', App\Http\Controllers\SemesterCourseOfferingController::class);
    Route::post('/semester-offerings/{semester_offering}/toggle-publish', [App\Http\Controllers\SemesterCourseOfferingController::class, 'togglePublish'])->name('semester-offerings.toggle-publish');

    // Course Results (Registrar final approval + publish)
    Route::get('/results', [App\Http\Controllers\RegistrarResultsController::class, 'index'])->name('results.index');
    Route::post('/results/publish-semester', [App\Http\Controllers\RegistrarResultsController::class, 'publishSemester'])->name('results.publish-semester');
    Route::get('/results/{sheet}', [App\Http\Controllers\RegistrarResultsController::class, 'show'])->name('results.show');
    Route::post('/results/{sheet}/approve', [App\Http\Controllers\RegistrarResultsController::class, 'approve'])->name('results.approve');
    Route::post('/results/{sheet}/return', [App\Http\Controllers\RegistrarResultsController::class, 'returnSheet'])->name('results.return');
    Route::post('/results/{sheet}/publish', [App\Http\Controllers\RegistrarResultsController::class, 'publish'])->name('results.publish');

    Route::get('resits/settings', [App\Http\Controllers\ResitManagementController::class, 'settings'])->name('resits.settings');
    Route::put('resits/settings', [App\Http\Controllers\ResitManagementController::class, 'updateSettings'])->name('resits.settings.update');
    Route::get('resits', [App\Http\Controllers\ResitManagementController::class, 'index'])->name('resits.index');
    Route::post('resits/evaluate', [App\Http\Controllers\ResitManagementController::class, 'evaluatePublished'])->name('resits.evaluate');
    Route::get('resits/periods', [App\Http\Controllers\ResitManagementController::class, 'periods'])->name('resits.periods');
    Route::post('resits/periods', [App\Http\Controllers\ResitManagementController::class, 'storePeriod'])->name('resits.periods.store');
    Route::post('resits/periods/{period}/open', [App\Http\Controllers\ResitManagementController::class, 'openPeriod'])->name('resits.periods.open');
    Route::post('resits/periods/{period}/close', [App\Http\Controllers\ResitManagementController::class, 'closePeriod'])->name('resits.periods.close');
    Route::get('resits/reports', [App\Http\Controllers\ResitManagementController::class, 'reports'])->name('resits.reports');
    Route::get('resits/audit', [App\Http\Controllers\ResitManagementController::class, 'audit'])->name('resits.audit');
    Route::get('resits/pools/{pool}', [App\Http\Controllers\ResitManagementController::class, 'showPool'])->name('resits.pools.show');
    Route::get('resits/pools/{pool}/attendance', [App\Http\Controllers\ResitManagementController::class, 'attendanceList'])->name('resits.pools.attendance');
    Route::post('resits/pools/{pool}/publish', [App\Http\Controllers\ResitManagementController::class, 'publishPool'])->name('resits.pools.publish');
    Route::post('resits/eligibilities/{eligibility}/attendance', [App\Http\Controllers\ResitManagementController::class, 'attendance'])->name('resits.eligibilities.attendance');
    Route::post('resits/eligibilities/{eligibility}/result', [App\Http\Controllers\ResitManagementController::class, 'recordResult'])->name('resits.eligibilities.result');
});

// Lecturer Routes
Route::middleware(['auth', 'role:lecturer'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\LecturerController::class, 'dashboard'])->name('dashboard');
    Route::get('/students/{lecturer}', [App\Http\Controllers\LecturerController::class, 'students'])->name('students');

    // Results / marks
    Route::get('/results', [App\Http\Controllers\LecturerResultsController::class, 'index'])->name('results.index');
    Route::post('/results/{lecturer}/open', [App\Http\Controllers\LecturerResultsController::class, 'open'])->name('results.open');
    Route::get('/results/{lecturer}/sheets/{sheet}', [App\Http\Controllers\LecturerResultsController::class, 'sheet'])->name('results.sheet');
    Route::get('/results/{lecturer}/sheets/{sheet}/components/{component}/enter', [App\Http\Controllers\LecturerResultsController::class, 'enterForm'])->name('results.enter');
    Route::post('/results/{lecturer}/sheets/{sheet}/components/{component}/enter', [App\Http\Controllers\LecturerResultsController::class, 'saveMarks'])->name('results.enter.save');
    Route::get('/results/{lecturer}/sheets/{sheet}/components/{component}/csv', [App\Http\Controllers\LecturerResultsController::class, 'csvForm'])->name('results.csv');
    Route::get('/results/{lecturer}/sheets/{sheet}/components/{component}/csv/template', [App\Http\Controllers\LecturerResultsController::class, 'downloadTemplate'])->name('results.csv.template');
    Route::post('/results/{lecturer}/sheets/{sheet}/components/{component}/csv/validate', [App\Http\Controllers\LecturerResultsController::class, 'validateCsv'])->name('results.csv.validate');
    Route::post('/results/{lecturer}/sheets/{sheet}/components/{component}/csv/import', [App\Http\Controllers\LecturerResultsController::class, 'importCsv'])->name('results.csv.import');
    Route::post('/results/{lecturer}/sheets/{sheet}/submit', [App\Http\Controllers\LecturerResultsController::class, 'submit'])->name('results.submit');

    // Course materials
    Route::get('/materials', [App\Http\Controllers\LecturerCourseMaterialController::class, 'index'])->name('materials.index');
    Route::get('/materials/{lecturer}', [App\Http\Controllers\LecturerCourseMaterialController::class, 'show'])->name('materials.show');
    Route::post('/materials/{lecturer}', [App\Http\Controllers\LecturerCourseMaterialController::class, 'store'])->name('materials.store');
    Route::put('/materials/{lecturer}/{material}', [App\Http\Controllers\LecturerCourseMaterialController::class, 'update'])->name('materials.update');
    Route::delete('/materials/{lecturer}/{material}', [App\Http\Controllers\LecturerCourseMaterialController::class, 'destroy'])->name('materials.destroy');
    Route::get('/materials/{lecturer}/{material}/download', [App\Http\Controllers\LecturerCourseMaterialController::class, 'download'])->name('materials.download');

    // Quizzes
    Route::get('/quizzes', [App\Http\Controllers\LecturerQuizController::class, 'index'])->name('quizzes.index');
    Route::get('/quizzes/{lecturer}', [App\Http\Controllers\LecturerQuizController::class, 'course'])->name('quizzes.course');
    Route::post('/quizzes/{lecturer}', [App\Http\Controllers\LecturerQuizController::class, 'store'])->name('quizzes.store');
    Route::get('/quizzes/{lecturer}/{quiz}', [App\Http\Controllers\LecturerQuizController::class, 'show'])->name('quizzes.show');
    Route::put('/quizzes/{lecturer}/{quiz}', [App\Http\Controllers\LecturerQuizController::class, 'update'])->name('quizzes.update');
    Route::delete('/quizzes/{lecturer}/{quiz}', [App\Http\Controllers\LecturerQuizController::class, 'destroy'])->name('quizzes.destroy');
    Route::post('/quizzes/{lecturer}/{quiz}/questions', [App\Http\Controllers\LecturerQuizController::class, 'storeQuestion'])->name('quizzes.questions.store');
    Route::delete('/quizzes/{lecturer}/{quiz}/questions/{question}', [App\Http\Controllers\LecturerQuizController::class, 'destroyQuestion'])->name('quizzes.questions.destroy');
    Route::get('/quizzes/{lecturer}/{quiz}/attempts/{attempt}', [App\Http\Controllers\LecturerQuizController::class, 'attempt'])->name('quizzes.attempt');
    Route::post('/quizzes/{lecturer}/{quiz}/attempts/{attempt}/grade', [App\Http\Controllers\LecturerQuizController::class, 'grade'])->name('quizzes.grade');
});

// Bank Routes
Route::middleware(['auth', 'role:bank'])->prefix('bank')->name('bank.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\BankController::class, 'dashboard'])->name('dashboard');
    Route::get('/users/create', [App\Http\Controllers\BankController::class, 'createUser'])->name('users.create');
    Route::post('/users', [App\Http\Controllers\BankController::class, 'storeUser'])->name('users.store');
    Route::get('/users/{user}/receipt', [App\Http\Controllers\BankController::class, 'downloadReceipt'])->name('users.receipt');
});

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

// Public admission form
Route::get('/admission', function () {
    $departments = \App\Models\Department::where('is_active', true)
        ->with(['activePrograms' => function($query) {
            $query->orderBy('sort_order');
        }])
        ->orderBy('sort_order')
        ->get();
    
    // Fetch all active programs for order of preferences
    $allPrograms = \App\Models\Program::where('is_active', true)
        ->orderBy('name')
        ->pluck('name')
        ->toArray();
    
    // Fetch dynamic sessions, campuses, and intakes
    $sessions = \App\Models\Session::active()->ordered()->get();
    $campuses = \App\Models\Campus::active()->ordered()->get();
    $intakes = \App\Models\Intake::active()->ordered()->get();
    
    return view('admission.form', compact('departments', 'allPrograms', 'sessions', 'campuses', 'intakes'));
})->name('admission.form');

// Public registration (buy form)
Route::get('/registration', [RegistrationController::class, 'show'])->name('registration.create');
Route::post('/registration', [RegistrationController::class, 'store'])->name('registration.store');

// Payment routes
Route::post('/payment/initiate', [App\Http\Controllers\PaymentController::class, 'initiatePayment'])->name('payment.initiate');
Route::get('/payment/success', [App\Http\Controllers\PaymentController::class, 'paymentSuccess'])->name('payment.success');
Route::get('/payment/cancelled', [App\Http\Controllers\PaymentController::class, 'paymentCancelled'])->name('payment.cancelled');
Route::post('/payment/ipn', [App\Http\Controllers\PaymentController::class, 'handleIpn'])->name('payment.ipn');

// Portal (user)
Route::middleware(['auth'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'dashboard'])->name('dashboard');
    Route::get('/application', [DashboardController::class, 'applicationForm'])->name('application');
    Route::post('/application/save', [DashboardController::class, 'applicationSave'])->name('application.save');
    Route::post('/application/submit', [DashboardController::class, 'applicationSubmit'])->name('application.submit');
    Route::get('/application/print', [DashboardController::class, 'applicationPrint'])->name('application.print');
    Route::get('/results', [DashboardController::class, 'results'])->name('results');
    Route::post('/waec/fetch', [\App\Http\Controllers\WaecController::class, 'fetchResults'])->name('waec.fetch');
});

// SIP Login Redirect (for convenience)
Route::get('/sip/login', function () {
    return redirect()->route('login')->with('info', 'Please login to access the Student Information Portal.');
})->name('sip.login');

// SIP Portal Routes
Route::middleware(['auth'])->prefix('sip')->name('sip.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\SIPController::class, 'dashboard'])->name('dashboard');
    Route::get('/profile', [App\Http\Controllers\SIPController::class, 'profile'])->name('profile');
    Route::get('/notes', [App\Http\Controllers\SIPController::class, 'notes'])->name('notes');
    Route::get('/academic-records', [App\Http\Controllers\SIPController::class, 'academicRecords'])->name('academic-records');
    Route::get('/results', [App\Http\Controllers\SIPController::class, 'results'])->name('results');
    Route::get('/resits', [App\Http\Controllers\SIPResitController::class, 'index'])->name('resits.index');
    Route::post('/resits/{eligibility}/register', [App\Http\Controllers\SIPResitController::class, 'register'])->name('resits.register');
    Route::get('/resits/confirmation/{registration}', [App\Http\Controllers\SIPResitController::class, 'confirmation'])->name('resits.confirmation');
    Route::get('/downloads', [App\Http\Controllers\SIPController::class, 'downloads'])->name('downloads');
    Route::get('/downloads/{download}/file', [App\Http\Controllers\SIPController::class, 'downloadDocument'])->name('downloads.file');
    Route::get('/downloads/{download}/pdf', [App\Http\Controllers\SIPController::class, 'downloadAdmissionFormPdf'])->name('downloads.pdf');
    Route::post('/downloads/{download}/accept-offer', [App\Http\Controllers\SIPController::class, 'acceptAdmissionOffer'])->name('downloads.accept-offer');
    Route::get('/documents/{sip_document}/file', [App\Http\Controllers\SIPController::class, 'downloadSharedDocument'])->name('documents.file');
    
    // Payments
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/invoices', [App\Http\Controllers\SIPPaymentController::class, 'invoices'])->name('invoices');
        Route::get('/history', [App\Http\Controllers\SIPPaymentController::class, 'paymentHistory'])->name('history');
        Route::get('/pay/{invoice}', [App\Http\Controllers\SIPPaymentController::class, 'showPaymentForm'])->name('pay');
        Route::post('/pay/{invoice}', [App\Http\Controllers\SIPPaymentController::class, 'processPayment'])->name('process');
        Route::get('/paystack/callback', [App\Http\Controllers\SIPPaymentController::class, 'paystackCallback'])->name('paystack.callback');
    });
    
    // Quizzes
    Route::prefix('quizzes')->name('quizzes.')->group(function () {
        Route::get('/', [App\Http\Controllers\SIPQuizController::class, 'index'])->name('index');
        Route::get('/{quiz}', [App\Http\Controllers\SIPQuizController::class, 'show'])->name('show');
        Route::post('/{quiz}/start', [App\Http\Controllers\SIPQuizController::class, 'start'])->name('start');
        Route::get('/{quiz}/attempts/{attempt}', [App\Http\Controllers\SIPQuizController::class, 'attempt'])->name('attempt');
        Route::post('/{quiz}/attempts/{attempt}/save', [App\Http\Controllers\SIPQuizController::class, 'save'])->name('save');
        Route::post('/{quiz}/attempts/{attempt}/submit', [App\Http\Controllers\SIPQuizController::class, 'submit'])->name('submit');
        Route::get('/{quiz}/attempts/{attempt}/result', [App\Http\Controllers\SIPQuizController::class, 'result'])->name('result');
    });

    // Course Materials
    Route::prefix('course-materials')->name('course-materials.')->group(function () {
        Route::get('/', [App\Http\Controllers\SIPCourseMaterialController::class, 'index'])->name('index');
        Route::get('/course/{course}', [App\Http\Controllers\SIPCourseMaterialController::class, 'course'])->name('course');
        Route::get('/{material}/download', [App\Http\Controllers\SIPCourseMaterialController::class, 'download'])->name('download');
    });

    // Course Registration
    Route::prefix('course-registration')->name('course-registration.')->group(function () {
        Route::get('/', [App\Http\Controllers\SIPCourseRegistrationController::class, 'showRegistrationForm'])->name('show');
        Route::post('/', [App\Http\Controllers\SIPCourseRegistrationController::class, 'registerCourses'])->name('register');
        Route::get('/list', [App\Http\Controllers\SIPCourseRegistrationController::class, 'showRegisteredCourses'])->name('list');
        Route::get('/{registration}/proof', [App\Http\Controllers\SIPCourseRegistrationController::class, 'downloadProof'])->name('proof');
    });
    
    // Exam PIN
    Route::prefix('exam')->name('exam.')->group(function () {
        Route::get('/pins', [App\Http\Controllers\SIPExamController::class, 'viewExamPins'])->name('pins');
        Route::post('/generate-pin', [App\Http\Controllers\SIPExamController::class, 'generateExamPin'])->name('generate-pin');
    });
    
    // Deferment
    Route::prefix('deferment')->name('deferment.')->group(function () {
        Route::get('/', [App\Http\Controllers\SIPDefermentController::class, 'showDefermentForm'])->name('form');
        Route::post('/', [App\Http\Controllers\SIPDefermentController::class, 'submitDeferment'])->name('submit');
        Route::get('/status', [App\Http\Controllers\SIPDefermentController::class, 'viewDefermentStatus'])->name('status');
    });

    // Official Transcript requests
    Route::prefix('transcript')->name('transcript.')->group(function () {
        Route::get('/', [App\Http\Controllers\SIPTranscriptController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\SIPTranscriptController::class, 'store'])->name('store');
        Route::get('/{transcriptRequest}/view', [App\Http\Controllers\SIPTranscriptController::class, 'view'])->name('view');
    });
    
    // Password Change (for first-time login)
    Route::get('/change-password', [App\Http\Controllers\SIPController::class, 'showChangePasswordForm'])->name('change-password');
    Route::post('/change-password', [App\Http\Controllers\SIPController::class, 'changePassword'])->name('change-password.post');
});

// Staff WAEC utilities (Admin, HOD, Registrar, President)
Route::middleware(['auth', 'staff'])->prefix('waec')->name('waec.')->group(function () {
    Route::get('/search', [\App\Http\Controllers\WaecController::class, 'searchForm'])->name('search');
    Route::post('/fetch', [\App\Http\Controllers\WaecController::class, 'fetchResults'])->name('fetch');
    Route::get('/export', [\App\Http\Controllers\WaecController::class, 'exportCsv'])->name('export');
});
