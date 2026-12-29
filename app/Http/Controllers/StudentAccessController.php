<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Access\StudentAccessService;
use App\Services\Access\TermService;
use App\Services\Tuition\TuitionPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * The two pages a Student may always open, even while access is locked:
 *   • "Please pay" (student.access.required) — the payment-required page the
 *     EnsureStudentAccess middleware redirects to;
 *   • their own profile (student.profile) with the access status.
 */
class StudentAccessController extends Controller
{
    public function __construct(
        private readonly StudentAccessService $access,
        private readonly TermService $terms,
        private readonly TuitionPlanService $plans,
    ) {}

    public function required(): Response|RedirectResponse
    {
        $student = $this->access->studentForUser(Auth::user());
        $status = $student ? $this->access->status($student) : null;

        // Access is active → no reason to show the locked page.
        if ($status && $status['active']) {
            return redirect()->route('student.tuition.index');
        }

        return response()->view('layouts.student.please-pay', [
            'student' => $student,
            'status' => $status,
            'plans' => $student ? $this->plans->plansFor($student) : [],
            'academicYear' => $this->terms->currentYear()?->name,
            'graceDays' => $this->access->graceDays(),
        ]);
    }

    public function profile(): Response
    {
        $user = Auth::user();
        $student = $this->access->studentForUser($user);

        if ($student) {
            $student->load(['gender', 'major', 'status', 'classes']);
        }

        $payments = $student
            ? Payment::query()
                ->with(['paymentMethod', 'moneyType', 'invoice'])
                ->where('student_id', $student->student_id)
                ->orderByDesc('payment_date')
                ->orderByDesc('payment_id')
                ->limit(10)
                ->get()
            : collect();

        return response()->view('layouts.student.profile', [
            'user' => $user,
            'student' => $student,
            'status' => $student ? $this->access->status($student) : null,
            'payments' => $payments,
            'periods' => $student ? $this->access->periodsForStudent((int) $student->student_id) : collect(),
            'academicYear' => $this->terms->currentYear()?->name,
        ]);
    }
}
