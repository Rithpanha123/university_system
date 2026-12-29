<?php

namespace App\Http\Middleware;

use App\Services\Access\StudentAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * STUDENT ACCESS (payment required) — enforced on the server for every
 * authenticated request, not only by hiding menus.
 *
 * A Student login without an active paid period (semester 1 / semester 2 /
 * full year) or an Admin temporary grant can only open:
 *   • their profile (student.profile) and the "Please pay" page,
 *   • fees, payment / QR and receipts (student.tuition.*),
 *   • logout / password reset.
 * Everything else is redirected to the "Please pay" page.
 *
 * Access unlocks automatically when a payment is verified as PAID
 * (StudentAccessService::activateForPayment) and locks again when the paid
 * period plus the Admin's grace days ends.
 */
class EnsureStudentAccess
{
    /**
     * Route name patterns that stay reachable while access is locked.
     */
    private const ALWAYS_ALLOWED = [
        'student.access.*',
        'student.profile',
        'student.tuition.*',
        'logout',
        'password.*',
    ];

    public function __construct(
        private readonly StudentAccessService $access,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isStudent()) {
            return $next($request);
        }

        if ($this->isAlwaysAllowed($request)) {
            return $next($request);
        }

        $student = $this->access->studentForUser($user);

        // A Student login that is not linked to a student record keeps its
        // previous behaviour (those pages already answer 403 themselves).
        if (! $student) {
            return $next($request);
        }

        $status = $this->access->status($student);

        if ($status['active']) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'ការបង់ប្រាក់ត្រូវបានទាមទារ។ (Payment is required to use this feature.)');
        }

        return redirect()
            ->route((string) config('tuition.access.pay_route', 'student.access.required'))
            ->with('access_locked', true);
    }

    private function isAlwaysAllowed(Request $request): bool
    {
        $name = $request->route()?->getName();

        if ($name === null) {
            // No route name = not on the whitelist → still gated for students.
            return false;
        }

        foreach (self::ALWAYS_ALLOWED as $pattern) {
            if ($request->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }
}
