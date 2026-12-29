<?php

namespace App\Http\Middleware;

use App\Services\Access\PermissionService;
use App\Services\Access\StudentAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Permission panel enforcement: `permission:{feature}` (the action is derived
 * from the HTTP method: GET = view, POST = create, PUT/PATCH = edit,
 * DELETE = delete) or `permission:{feature},{action}` for an explicit action.
 *
 * A student feature works only when BOTH the permission is allowed AND the
 * student's payment is active. Payment pages (feature `payment: true`) stay
 * reachable so an unpaid student can always pay.
 */
class EnsureFeaturePermission
{
    public function __construct(
        private readonly PermissionService $permissions,
        private readonly StudentAccessService $access,
    ) {}

    public function handle(Request $request, Closure $next, string $feature, ?string $action = null): Response
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        $action = $action !== null && $action !== ''
            ? $action
            : $this->permissions->actionForMethod($request->method());

        abort_unless(
            $this->permissions->allows($user, $feature, $action),
            403,
            'អ្នកមិនមានសិទ្ធិប្រើមុខងារនេះទេ។ (You do not have permission for this action.)'
        );

        if ($user->isStudent() && ! $this->permissions->isPaymentFeature($feature)) {
            $student = $this->access->studentForUser($user);

            if ($student && ! $this->access->status($student)['active']) {
                if ($request->expectsJson()) {
                    abort(403, 'ការបង់ប្រាក់ត្រូវបានទាមទារ។ (Payment is required to use this feature.)');
                }

                return redirect()->route((string) config('tuition.access.pay_route', 'student.access.required'));
            }
        }

        return $next($request);
    }
}
