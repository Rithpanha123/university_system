<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountRegistrationController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UniversityStudentController;
use App\Http\Controllers\ClassesController;
use App\Http\Controllers\StudentScoreController;
use App\Http\Controllers\StudentCourseController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\MajorController;
use App\Http\Controllers\ClassAttendanceController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TuitionPosController;
use App\Http\Controllers\TuitionInvoiceController;
use App\Http\Controllers\TuitionWebhookController;
use App\Http\Controllers\TuitionReceiptController;
use App\Http\Controllers\TuitionReportController;
use App\Http\Controllers\TuitionReportExcelController;
use App\Http\Controllers\TuitionTelegramController;
use App\Http\Controllers\TuitionSettingsController;
use App\Http\Controllers\TuitionPublicController;
use App\Http\Controllers\StudentTuitionController;
use App\Http\Controllers\StudentAccessController;
use App\Http\Controllers\Admin\TermSettingsController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\StudentAccessController as AdminStudentAccessController;
use App\Http\Controllers\Admin\InvoiceDesignerController;
use App\Http\Controllers\Admin\ReportDesignerController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Home
Route::redirect('/', '/login');

// Authentication
Route::controller(AuthController::class)->group(function () {

    // Login
    Route::get('/login', 'index')->name('login');
    Route::post('/login', 'login')->name('login.post');

    // Google OAuth
    Route::get('/auth/google', 'redirectToGoogle')
        ->name('google.redirect');

    Route::get('/auth/google/callback', 'handleGoogleCallback')
        ->name('google.callback');

    // Forgot Password
    Route::get('/forgot-password', 'showForgotPasswordForm')
        ->name('password.otp.request');

    Route::post('/forgot-password', 'sendPasswordResetOtp')
        ->name('password.otp.send');

    Route::post('/reset-password/otp', 'resetPasswordWithOtp')
        ->name('password.otp.verify');

    // Logout
    Route::post('/logout', 'logout')
        ->name('logout');
});

Route::controller(AccountRegistrationController::class)->group(function () {
    Route::get('/account-registration', 'create')->name('account-registration.create');
    Route::post('/account-registration', 'store')->name('account-registration.store');
    Route::get('/account-registration/pending', 'pending')->name('account-registration.pending');
});

Route::middleware(['auth', 'role:Admin,Administrator,រដ្ឋបាល', 'permission:users'])
    ->prefix('admin')
    ->name('admin.')
    ->controller(AccountRegistrationController::class)
    ->group(function () {
        Route::get('/account-requests', 'index')->name('account-requests.index');
        Route::post('/account-requests/{registrationRequest}/approve', 'approve')
            ->name('account-requests.approve');
        Route::post('/account-requests/{registrationRequest}/reject', 'reject')
            ->name('account-requests.reject');
    });


/*
|--------------------------------------------------------------------------
| Tuition payments — public (signed URLs) and webhooks
|--------------------------------------------------------------------------
| The pay page is shared through a temporary signed URL (Telegram "Share" or
| a copy/paste link), so no login is required for the parent, but the URL
| cannot be forged. Webhooks are CSRF-exempt (see bootstrap/app.php) and never
| trust the request body: every confirmation is done with a server-side API call.
*/

Route::middleware(['signed', 'throttle:60,1'])
    ->prefix('pay')
    ->controller(TuitionPublicController::class)
    ->group(function () {
        Route::get('/{invoice}', 'show')->name('tuition.pay');
        Route::get('/{invoice}/status', 'status')->name('tuition.pay.status');
    });

Route::post('/tuition/webhooks/payway', [TuitionWebhookController::class, 'payway'])
    ->middleware('throttle:120,1')
    ->name('tuition.webhooks.payway');

// KHQRPay (ABA Pay KHQRcc): success_url redirect (GET) + pushback (POST)
Route::match(['get', 'post'], '/tuition/webhooks/khqrpay', [TuitionWebhookController::class, 'khqrpay'])
    ->middleware('throttle:120,1')
    ->name('tuition.webhooks.khqrpay');

Route::post('/telegram/webhook/{secret?}', [TuitionWebhookController::class, 'telegram'])
    ->middleware('throttle:120,1')
    ->name('telegram.webhook');


/*
|--------------------------------------------------------------------------
| Protected Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'student.access'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard')
        ->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | Cashier Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:Cashier,អ្នកគិតលុយ,Admin,Administrator,រដ្ឋបាល,Manager,អ្នកគ្រប់គ្រង', 'permission:payments'])
        ->resource('payments', PaymentController::class)
        ->except(['show']);

    Route::middleware(['role:Cashier,អ្នកគិតលុយ', 'permission:invoices'])->group(function () {

        Route::view('/invoices', 'invoices.index')
            ->name('invoices');

        Route::view('/bills', 'bills.index')
            ->name('bills');
    });


    /*
    |--------------------------------------------------------------------------
    | Classes Management
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'role:Teacher,គ្រូ,Admin,Administrator,Staff,បុគ្គលិក',
        'permission:classes',
    ])->group(function () {

        Route::resource('classes', ClassesController::class);

        // Add Students to Class
        Route::post('/classes/{class}/students',
            [ClassesController::class, 'addStudents']
        )->name('classes.students.store');

        // Remove Student from Class
        Route::delete('/classes/{class}/students/{student}',
            [ClassesController::class, 'removeStudent']
        )->name('classes.students.destroy');

    });


    /*
    |--------------------------------------------------------------------------
    | University Student Management
    |--------------------------------------------------------------------------
    */

    Route::middleware(['permission:students'])
        ->resource('students', UniversityStudentController::class);

    /*
    |--------------------------------------------------------------------------
    | Student Course Enrollment
    |--------------------------------------------------------------------------
    */

    Route::middleware(['permission:student_courses'])
        ->resource('student-courses', StudentCourseController::class)
        ->parameters(['student-courses' => 'studentCourse'])
        ->except(['show']);

    /*
    |--------------------------------------------------------------------------
    | Student Scores
    |--------------------------------------------------------------------------
    */

    Route::middleware(['permission:student_scores'])->group(function () {

        Route::get('/student-scores', [StudentScoreController::class, 'index'])
            ->name('student-scores.index');
        Route::get('/student-scores/classes/{class}', [StudentScoreController::class, 'showClass'])
            ->name('student-scores.classes.show');
        Route::get('/student-scores/classes/{class}/courses/{course}', [StudentScoreController::class, 'showCourse'])
            ->name('student-scores.classes.courses.show');
        Route::get('/student-scores/classes/{class}/summary', [StudentScoreController::class, 'summary'])
            ->name('student-scores.classes.summary');
        Route::post('/student-scores/classes/{class}/scores', [StudentScoreController::class, 'saveClassScores'])
            ->name('student-scores.classes.scores.save');
        Route::put('/student-scores/classes/{class}/weights', [StudentScoreController::class, 'updateWeights'])
            ->name('student-scores.classes.weights.update');
        Route::post('/student-scores/{studentScore}/reopen', [StudentScoreController::class, 'reopen'])
            ->name('student-scores.reopen');

    });

    /*
    |--------------------------------------------------------------------------
    | Student Attendance (manual entry phase)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:Teacher,គ្រូ,Admin,Administrator,រដ្ឋបាល', 'permission:attendance'])
        ->prefix('attendance')
        ->name('attendance.')
        ->controller(ClassAttendanceController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/sessions', 'store')->name('sessions.store');
            Route::middleware(['role:Admin,Administrator,រដ្ឋបាល'])->group(function () {
                Route::put('/settings/daily-limit', 'updateDailyLimit')->name('settings.daily-limit.update');
                Route::delete('/sessions/{session}', 'destroy')->name('sessions.destroy');
            });
            Route::get('/sessions/{session}', 'show')->name('sessions.show');
            Route::get('/sessions/{session}/qr', 'issueQr')->name('sessions.qr');
            Route::get('/sessions/{session}/live', 'live')->name('sessions.live');
            Route::put('/sessions/{session}/records', 'updateRecords')->name('sessions.records.update');
            Route::post('/sessions/{session}/close', 'close')->name('sessions.close');
        });

    Route::middleware(['permission:attendance'])->group(function () {

        Route::get('/attendance/scan', [ClassAttendanceController::class, 'scanPage'])
            ->name('attendance.scan.page');
        Route::get('/attendance/scan/validate/{session}', [ClassAttendanceController::class, 'validateQr'])
            ->middleware(['signed', 'throttle:120,1'])
            ->name('attendance.scan.validate');
        Route::post('/attendance/sessions/{session}/scan', [ClassAttendanceController::class, 'scan'])
            ->middleware('throttle:120,1')
            ->name('attendance.sessions.scan');

    });

    /*
    |--------------------------------------------------------------------------
    | Course Management
    |--------------------------------------------------------------------------
    */

    Route::middleware(['permission:courses'])->group(function () {

        Route::get('/courses/index', [CourseController::class, 'index'])
            ->name('courses.index.legacy');
        Route::resource('courses', CourseController::class)
            ->parameters(['courses' => 'course'])
            ->except(['show']);

    });

    Route::middleware(['permission:majors'])
        ->resource('majors', MajorController::class)
        ->parameters(['majors' => 'major'])
        ->except(['show']);

    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:departments'])
        ->resource('departments', DepartmentController::class)
        ->parameters(['departments' => 'department'])
        ->except(['show']);


    /*
    |--------------------------------------------------------------------------
    | Admin Management
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->name('admin.')
        ->group(function () {

            Route::middleware(['permission:users'])
                ->resource('users', UserController::class);

        });


    /*
    |--------------------------------------------------------------------------
    | Staff Management
    |--------------------------------------------------------------------------
    */

    Route::middleware(['permission:staff'])->controller(StaffController::class)->group(function () {

        // Staff List
        Route::get('/staffs', 'index')
            ->name('staff.index');

        // Create Staff
        Route::get('/staffs/create', 'create')
            ->name('staff.create');

        // Store Staff
        Route::post('/staffs', 'store')
            ->name('staff.store');

        // Show Staff
        Route::get('/staffs/{staff}', 'show')
            ->name('staff.show');

        // Edit Staff
        Route::get('/staffs/{staff}/edit', 'edit')
            ->name('staff.edit');

        // Update Staff
        Route::match(['put', 'patch'], '/staffs/{staff}', 'update')
            ->name('staff.update');

        // Delete Staff
        Route::delete('/staffs/{staff}', 'destroy')
            ->name('staff.destroy');

    });


    /*
    |--------------------------------------------------------------------------
    | Tuition payments (Bakong KHQR / ABA PayWay / Cash)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:Cashier,អ្នកគិតលុយ,Admin,Administrator,រដ្ឋបាល,Manager,អ្នកគ្រប់គ្រង', 'permission:tuition_pos'])
        ->prefix('tuition')
        ->name('tuition.')
        ->controller(TuitionPosController::class)
        ->group(function () {
            Route::get('/pos', 'index')->name('pos');
            Route::get('/students/search', 'searchStudents')->name('students.search');
            Route::get('/students/{student}/fees', 'studentFees')->name('students.fees');
            Route::post('/checkout', 'checkout')->name('checkout');
            Route::get('/transactions/{transaction}/status', 'status')->name('transactions.status');
            Route::post('/transactions/{transaction}/send-telegram', 'sendTelegramQr')->name('transactions.telegram');
            Route::post('/students/{student}/telegram-link', 'telegramLink')->name('students.telegram-link');
            Route::post('/invoices/{invoice}/cancel', 'cancelInvoice')->name('invoices.cancel');
        });

    Route::middleware(['role:Cashier,អ្នកគិតលុយ,Admin,Administrator,រដ្ឋបាល,Manager,អ្នកគ្រប់គ្រង', 'permission:invoices'])
        ->prefix('tuition/invoices')
        ->name('tuition.invoices.')
        ->controller(TuitionInvoiceController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{invoice}/print', 'print')->name('print');
            Route::get('/{invoice}/pdf', 'pdf')->name('pdf');
        });

    Route::middleware(['role:Cashier,អ្នកគិតលុយ,Admin,Administrator,រដ្ឋបាល,Manager,អ្នកគ្រប់គ្រង', 'permission:tuition_pos'])
        ->prefix('tuition/receipts')
        ->name('tuition.receipt.')
        ->controller(TuitionReceiptController::class)
        ->group(function () {
            Route::get('/{payment}/print', 'print')->name('print');
            Route::get('/{payment}/pdf', 'pdf')->name('pdf');
            Route::post('/{payment}/telegram', 'telegram')->name('telegram');
        });

    /*
    | The permission panel (Admin → Permissions → feature «Tuition reports»)
    | decides who really opens these pages, so every role that may be granted
    | the feature is listed here — including Cashier. Roles that should never
    | see the financial report (Student / Teacher / Staff) stay out.
    */
    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល,Manager,អ្នកគ្រប់គ្រង,Cashier,អ្នកគិតលុយ', 'permission:tuition_reports'])
        ->prefix('tuition')
        ->name('tuition.')
        ->controller(TuitionReportController::class)
        ->group(function () {
            Route::get('/reports', 'index')->name('reports');
            Route::get('/reports/export', 'export')->name('reports.export');
        });

    /*
    |--------------------------------------------------------------------------
    | Tuition payment report — standard Excel export
    |--------------------------------------------------------------------------
    | The workbook is built from the Admin's Report Designer template, so the
    | file matches the Live Preview (Khmer font, header colour, column order,
    | paper setup, SUM formulas). Admin designs it; Admin, Manager and Cashier
    | may download it — cancelled payments are never counted.
    */

    Route::middleware([
        'role:'.implode(',', (array) config('report_designer.exports.roles', ['Admin', 'Cashier'])),
        'permission:report_excel_export',
    ])
        ->prefix('tuition/report-excel')
        ->name('tuition.report-excel.')
        ->controller(TuitionReportExcelController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/download', 'download')->name('download');
            Route::get('/card-fee', 'downloadCardFee')->name('card-fee');
        });

    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:tuition_settings'])
        ->prefix('tuition/telegram')
        ->name('tuition.telegram.')
        ->controller(TuitionTelegramController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/students/{student}/link', 'link')->name('link');
            Route::post('/webhook', 'setWebhook')->name('set-webhook');
            Route::delete('/chats/{chatLink}', 'destroyLink')->name('chats.destroy');
        });

    // Admin-only payment settings (Bakong / ABA PayWay / Telegram + group chat ids)
    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:tuition_settings'])
        ->prefix('tuition/settings')
        ->name('tuition.settings.')
        ->controller(TuitionSettingsController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
            Route::post('/bakong-renew', 'renewBakongToken')->name('bakong-renew');
            Route::post('/test-telegram', 'testTelegram')->name('test-telegram');
        });

    // Student self-service tuition payment (ឆមាសទី១ / ឆមាសទី២ / ១ ឆ្នាំ + ថ្លៃធ្វើកាត / ថ្លៃផ្សេងៗ)
    Route::middleware(['role:Student,សិស្ស', 'permission:student_tuition'])
        ->prefix('student/tuition')
        ->name('student.tuition.')
        ->controller(StudentTuitionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/checkout', 'checkout')->name('checkout');
            Route::get('/transactions/{transaction}/status', 'status')->name('transactions.status');
            Route::get('/receipts/{payment}', 'receipt')->name('receipt');
        });

    /*
    |--------------------------------------------------------------------------
    | Student access — always reachable (profile + "Please pay" page)
    |--------------------------------------------------------------------------
    | These two pages are whitelisted in EnsureStudentAccess: an unpaid or
    | expired student can always open their profile, fees, payment/QR, invoices
    | and receipts, and is redirected here for every other feature.
    */

    Route::controller(StudentAccessController::class)->group(function () {
        Route::get('/student/access-required', 'required')->name('student.access.required');
        Route::get('/student/profile', 'profile')->name('student.profile');
    });

    /*
    |--------------------------------------------------------------------------
    | Admin — Term Settings (academic years, semesters, prices, grace days)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:term_settings'])
        ->prefix('admin/terms')
        ->name('admin.terms.')
        ->controller(TermSettingsController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/years', 'storeYear')->name('years.store');
            Route::put('/years/{year}/current', 'setCurrent')->name('years.current');
            Route::put('/years/{year}/terms', 'saveTerms')->name('years.terms');
            Route::put('/access-settings', 'saveAccessSettings')->name('access-settings');
        });

    /*
    |--------------------------------------------------------------------------
    | Admin — Permission panel (roles x features matrix + user overrides)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:permission_panel'])
        ->prefix('admin/permissions')
        ->name('admin.permissions.')
        ->controller(PermissionController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/matrix', 'saveMatrix')->name('matrix');
            Route::post('/roles', 'storeRole')->name('roles.store');
            Route::get('/users/{user}', 'userOverrides')->name('user');
            Route::put('/users/{user}', 'saveUserOverrides')->name('user.save');
        });

    /*
    |--------------------------------------------------------------------------
    | Admin — Student access (status list + temporary access grants)
    |--------------------------------------------------------------------------
    */

    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:access_control'])
        ->prefix('admin/access')
        ->name('admin.access.')
        ->controller(AdminStudentAccessController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/grants', 'storeGrant')->name('grants.store');
            Route::delete('/grants/{grant}', 'revokeGrant')->name('grants.revoke');
        });

    /*
    |--------------------------------------------------------------------------
    | Admin — Invoice Designer (HTML templates for print / PDF)
    |--------------------------------------------------------------------------
    | Admin only (role middleware) + the invoice_designer feature. Every write
    | is sanitized server-side; templates are never rendered as Blade/PHP and
    | editing a template never changes an invoice that was already issued.
    */

    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:invoice_designer'])
        ->prefix('admin/invoice-designer')
        ->name('admin.invoice-designer.')
        ->controller(InvoiceDesignerController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/media/{file}', 'media')->name('media')->where('file', '[A-Za-z0-9._-]+');
            Route::post('/{template}/preview', 'preview')->name('preview');
            Route::post('/{template}/upload', 'upload')->name('upload');
            Route::get('/{template}/print', 'print')->name('print');
            Route::get('/{template}/edit', 'edit')->name('edit');
            Route::put('/{template}', 'update')->name('update');
            Route::post('/{template}/duplicate', 'duplicate')->name('duplicate');
            Route::put('/{template}/default', 'setDefault')->name('default');
            Route::delete('/{template}', 'destroy')->name('destroy');
        });

    /*
    |--------------------------------------------------------------------------
    | Admin — Report Designer (payment report Excel design)
    |--------------------------------------------------------------------------
    | Admin only (role middleware) + the report_designer feature. The browser
    | only sends the structured layout (blocks + ordered columns); every write
    | is sanitised server-side and a template is never rendered as Blade/PHP.
    | Editing a template never changes a payment that was already recorded.
    */

    Route::middleware(['role:Admin,Administrator,រដ្ឋបាល', 'permission:report_designer'])
        ->prefix('admin/report-designer')
        ->name('admin.report-designer.')
        ->controller(ReportDesignerController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/media/{file}', 'media')->name('media')->where('file', '[A-Za-z0-9._-]+');
            Route::post('/{template}/preview', 'preview')->name('preview');
            Route::post('/{template}/upload', 'upload')->name('upload');
            Route::get('/{template}/print', 'print')->name('print');
            Route::get('/{template}/edit', 'edit')->name('edit');
            Route::put('/{template}', 'update')->name('update');
            Route::post('/{template}/duplicate', 'duplicate')->name('duplicate');
            Route::put('/{template}/default', 'setDefault')->name('default');
            Route::delete('/{template}', 'destroy')->name('destroy');
        });


    /*
    |--------------------------------------------------------------------------
    | Other Management Routes
    |--------------------------------------------------------------------------
    */

    Route::view('/plates', 'plates.index')
        ->middleware('permission:plates')
        ->name('plates');

    Route::view('/transport', 'transport.index')
        ->middleware('permission:transport')
        ->name('transport');

});