<?php

namespace App\Http\Controllers;

use App\Models\ResitEligibility;
use App\Models\ResitRegistration;
use App\Models\Student;
use App\Services\ResitManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SIPResitController extends Controller
{
    protected ResitManagementService $resitService;

    public function __construct(ResitManagementService $resitService)
    {
        $this->middleware('auth');
        $this->resitService = $resitService;
    }

    public function index()
    {
        $student = $this->getStudent();
        $student->load(['user', 'program']);
        $eligibilities = $this->resitService->eligibilitiesForStudent($student);
        $settings = $this->resitService->currentSettings();

        return view('sip.resits.index', compact('student', 'eligibilities', 'settings'));
    }

    public function register(Request $request, ResitEligibility $eligibility)
    {
        $student = $this->getStudent();
        $result = $this->resitService->startRegistration($student, $eligibility);

        if (!empty($result['registered'])) {
            return redirect()
                ->route('sip.resits.confirmation', $result['eligibility']->registration)
                ->with('success', 'You are registered for this resit examination.');
        }

        if (!empty($result['invoice'])) {
            return redirect()
                ->route('sip.payments.pay', $result['invoice'])
                ->with('info', 'Pay the resit fee to complete examination registration. Payment is confirmed only after verification.');
        }

        return redirect()->route('sip.resits.index')->with('error', 'Unable to start resit registration.');
    }

    public function confirmation(ResitRegistration $registration)
    {
        $student = $this->getStudent();
        $registration->load(['eligibility.course', 'eligibility.period', 'eligibility.student.user', 'eligibility.invoice']);
        $eligibility = $registration->eligibility;

        if (!$eligibility || (int) $eligibility->student_id !== (int) $student->id) {
            abort(403, 'Unauthorized access.');
        }

        return view('sip.resits.confirmation', compact('student', 'registration', 'eligibility'));
    }

    protected function getStudent(): Student
    {
        $student = Student::where('user_id', Auth::id())->first();
        if (!$student || !$student->sip_account_created) {
            abort(403, 'SIP account not found.');
        }

        return $student;
    }
}
