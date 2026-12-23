<?php

namespace App\Http\Controllers;

use App\Models\GradingScheme;
use App\Models\ResitAuditLog;
use App\Models\ResitEligibility;
use App\Models\ResitExaminationPeriod;
use App\Models\ResitPool;
use App\Models\ResitSetting;
use App\Models\SiteSetting;
use App\Services\CourseAssessmentService;
use App\Services\ResitManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResitManagementController extends Controller
{
    protected ResitManagementService $resitService;
    protected CourseAssessmentService $assessmentService;

    public function __construct(ResitManagementService $resitService, CourseAssessmentService $assessmentService)
    {
        $this->middleware(function ($request, $next) {
            $user = $request->user();
            if (!$user || (!$user->isAdmin() && !$user->isRegistrar())) {
                abort(403, 'Only Admin and Registrar can manage resits.');
            }
            return $next($request);
        });
        $this->resitService = $resitService;
        $this->assessmentService = $assessmentService;
    }

    public function settings()
    {
        $scheme = GradingScheme::defaultScheme();
        $grades = $scheme ? $scheme->lines->pluck('grade') : collect(['A', 'B+', 'B', 'C+', 'C', 'D+', 'D', 'E']);

        return view('resits.settings', $this->viewData([
            'settings' => $this->resitService->currentSettings(),
            'grades' => $grades,
        ]));
    }

    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'pass_mark' => 'required|numeric|min:0|max:100',
            'resit_fee' => 'required|numeric|min:0',
            'resit_mode' => 'required|in:exam_only,full_course',
            'grades_capped' => 'nullable|boolean',
            'cap_grade' => 'required|string|max:10',
        ]);
        $validated['grades_capped'] = $request->boolean('grades_capped');

        $this->resitService->saveSettings($validated, Auth::id());

        return redirect()
            ->route($this->routeName('settings'))
            ->with('success', 'Resit settings updated. New eligibilities and invoices will use these values.');
    }

    public function evaluatePublished()
    {
        $count = $this->resitService->evaluateAllPublishedSheets();

        return redirect()
            ->route($this->routeName('index'))
            ->with('success', "Published results evaluated. {$count} new resit eligibility record(s) created.");
    }

    public function index(Request $request)
    {
        $periodId = $request->get('period_id');
        $periods = ResitExaminationPeriod::orderByDesc('id')->get();
        $poolsQuery = ResitPool::with(['course.program', 'period'])
            ->withCount('eligibilities')
            ->orderByDesc('id');

        if ($periodId) {
            $poolsQuery->where('resit_examination_period_id', $periodId);
        }

        $stats = [
            'eligible' => ResitEligibility::where('status', ResitEligibility::STATUS_ELIGIBLE)->count(),
            'pending_payment' => ResitEligibility::whereIn('status', [
                ResitEligibility::STATUS_INVOICE_ISSUED,
                ResitEligibility::STATUS_PENDING_PAYMENT,
            ])->count(),
            'registered' => ResitEligibility::whereIn('status', [
                ResitEligibility::STATUS_REGISTERED,
                ResitEligibility::STATUS_ATTENDED,
                ResitEligibility::STATUS_PAID,
            ])->count(),
            'passed' => ResitEligibility::where('status', ResitEligibility::STATUS_PASSED)->count(),
            'failed' => ResitEligibility::where('status', ResitEligibility::STATUS_FAILED)->count(),
            'unassigned' => ResitEligibility::whereNull('resit_examination_period_id')
                ->where('status', '!=', ResitEligibility::STATUS_CANCELLED)
                ->count(),
        ];

        return view('resits.index', $this->viewData([
            'pools' => $poolsQuery->get(),
            'periods' => $periods,
            'periodId' => $periodId,
            'stats' => $stats,
            'settings' => $this->resitService->currentSettings(),
        ]));
    }

    public function periods()
    {
        return view('resits.periods', $this->viewData([
            'periods' => ResitExaminationPeriod::orderByDesc('id')->get(),
            'defaultYear' => SiteSetting::currentAcademicYear(),
        ]));
    }

    public function storePeriod(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'academic_year' => 'required|string|max:50',
            'semester' => 'required|string|max:50',
            'registration_opens_at' => 'nullable|date',
            'registration_closes_at' => 'nullable|date|after_or_equal:registration_opens_at',
            'exam_starts_at' => 'nullable|date',
            'venue_notes' => 'nullable|string|max:2000',
        ]);
        $validated['status'] = ResitExaminationPeriod::STATUS_DRAFT;
        $validated['created_by'] = Auth::id();

        $period = ResitExaminationPeriod::create($validated);
        $this->resitService->audit(null, $period->id, 'period_created', ['name' => $period->name]);

        return redirect()
            ->route($this->routeName('periods'))
            ->with('success', 'Resit examination period created.');
    }

    public function openPeriod(ResitExaminationPeriod $period)
    {
        $this->resitService->openPeriod($period);

        return redirect()
            ->route($this->routeName('periods'))
            ->with('success', 'Period opened. Eligible students for this sitting were added to course pools.');
    }

    public function closePeriod(ResitExaminationPeriod $period)
    {
        $this->resitService->closePeriod($period);

        return redirect()
            ->route($this->routeName('periods'))
            ->with('success', 'Period closed.');
    }

    public function showPool(ResitPool $pool)
    {
        $pool->load(['course.program', 'period', 'eligibilities.student.user', 'eligibilities.invoice', 'eligibilities.registration', 'eligibilities.resultRecord']);

        return view('resits.pool-show', $this->viewData([
            'pool' => $pool,
            'classTotal' => $this->assessmentService->classMarkTotal(),
            'examTotal' => $this->assessmentService->examMarkTotal(),
        ]));
    }

    public function attendance(Request $request, ResitEligibility $eligibility)
    {
        $validated = $request->validate([
            'attendance' => 'required|in:present,absent',
        ]);
        $this->resitService->markAttendance($eligibility, $validated['attendance']);

        return back()->with('success', 'Attendance updated.');
    }

    public function recordResult(Request $request, ResitEligibility $eligibility)
    {
        $rules = [
            'exam_mark' => 'required|numeric|min:0',
        ];
        if ($eligibility->resit_mode === ResitSetting::MODE_FULL_COURSE) {
            $rules['class_mark'] = 'required|numeric|min:0';
        }
        $validated = $request->validate($rules);
        $this->resitService->recordResult($eligibility, $validated, Auth::id());

        return back()->with('success', 'Resit result saved.');
    }

    public function publishPool(ResitPool $pool)
    {
        $count = $this->resitService->publishPoolResults($pool);

        return back()->with('success', "Published {$count} resit result(s). Original sittings remain on record.");
    }

    public function attendanceList(ResitPool $pool)
    {
        $pool->load(['course', 'period', 'eligibilities.student.user', 'eligibilities.registration']);
        $rows = $pool->eligibilities->filter(function ($row) {
            return $row->registration;
        });

        return view('resits.attendance', $this->viewData([
            'pool' => $pool,
            'rows' => $rows,
        ]));
    }

    public function reports()
    {
        $byStatus = ResitEligibility::selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byCourse = ResitEligibility::with('course')
            ->selectRaw('course_id, status, COUNT(*) as total')
            ->groupBy('course_id', 'status')
            ->get()
            ->groupBy('course_id');

        return view('resits.reports', $this->viewData([
            'byStatus' => $byStatus,
            'byCourse' => $byCourse,
            'settings' => $this->resitService->currentSettings(),
        ]));
    }

    public function audit(Request $request)
    {
        $logs = ResitAuditLog::with(['user', 'eligibility.student.user', 'eligibility.course', 'period'])
            ->orderByDesc('id')
            ->paginate(40);

        return view('resits.audit', $this->viewData([
            'logs' => $logs,
        ]));
    }

    protected function viewData(array $data): array
    {
        return array_merge($data, [
            'routePrefix' => $this->routePrefix(),
            'dashboardRoute' => $this->dashboardRoute(),
        ]);
    }

    protected function routePrefix(): string
    {
        return request()->routeIs('registrar.*') ? 'registrar.resits.' : 'admin.resits.';
    }

    protected function routeName(string $name): string
    {
        return $this->routePrefix() . $name;
    }

    protected function dashboardRoute(): string
    {
        return request()->routeIs('registrar.*') ? 'registrar.dashboard' : 'admin.dashboard';
    }
}
