<?php

return [
    'role_aliases' => [
        'admin' => ['administrator', 'adm', 'រដ្ឋបាល'],
        'manager' => ['អ្នកគ្រប់គ្រង'],
        'staff' => ['បុគ្គលិក'],
        'cashier' => ['អ្នកគិតលុយ'],
        'teacher' => ['គ្រូ'],
        'student' => ['សិស្ស'],
    ],
    'admin' => [
        'modules' => ['*'],
        'denied_routes' => [],
    ],
    'manager' => [
        'modules' => [
            'dashboard',
            'reports',
            'classes',
            'students',
            'staff',
            'invoices',
            'bills',
            'transport',
        ],
        'denied_routes' => [],
    ],
    'staff' => [
        'modules' => [
            'dashboard',
            'classes',
            'students',
        ],
        'denied_routes' => [
            'sales.pending',
            'sales.confirm',
            'sales.destroy',
        ],
    ],
    'cashier' => [
        'modules' => ['dashboard', 'invoices', 'bills', 'tuition'],
        'denied_routes' => [],
    ],
    'teacher' => [
        'modules' => ['dashboard', 'classes', 'scores', 'schedules','student-scores'],
        'denied_routes' => [],
    ],
    'student' => [
        'modules' => ['dashboard', 'scores', 'schedules','student-scores','tuition'],
        'denied_routes' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Features shown in the Admin permission panel (roles x features)
    |--------------------------------------------------------------------------
    | key   : stored in role_feature_permissions.feature_key and
    |         user_permission_overrides.feature_key
    | label : shown in the checkbox matrix
    | group : visual grouping in the matrix
    | module: legacy module name (config('permissions.{role}.modules')) used as
    |         the fallback while a role has no explicit row in the matrix yet
    | payment: true → a payment page, always reachable for a student even when
    |         the paid period has ended (see EnsureStudentAccess)
    */
    'features' => [
        'dashboard' => ['label' => 'Dashboard', 'group' => 'General', 'module' => 'dashboard'],
        'plates' => ['label' => 'Plates', 'group' => 'General', 'module' => 'dashboard'],
        'transport' => ['label' => 'Transport', 'group' => 'General', 'module' => 'transport'],

        'students' => ['label' => 'Students (list / profile)', 'group' => 'Academic', 'module' => 'students'],
        'classes' => ['label' => 'Classes', 'group' => 'Academic', 'module' => 'classes'],
        'courses' => ['label' => 'Courses', 'group' => 'Academic', 'module' => 'classes'],
        'majors' => ['label' => 'Majors', 'group' => 'Academic', 'module' => 'students'],
        'departments' => ['label' => 'Departments', 'group' => 'Academic', 'module' => 'students'],
        'student_courses' => ['label' => 'Student course enrollment', 'group' => 'Academic', 'module' => 'students'],
        'student_scores' => ['label' => 'Student scores', 'group' => 'Academic', 'module' => 'student-scores'],
        'attendance' => ['label' => 'Attendance (entry & QR scan)', 'group' => 'Academic', 'module' => 'scores'],

        'staff' => ['label' => 'Staff', 'group' => 'Human resources', 'module' => 'staff'],
        'users' => ['label' => 'Users & account requests', 'group' => 'Administration', 'module' => 'users'],
        'term_settings' => ['label' => 'Academic years & term prices', 'group' => 'Administration', 'module' => 'users'],
        'permission_panel' => ['label' => 'Permission panel (roles & overrides)', 'group' => 'Administration', 'module' => 'users'],
        'access_control' => ['label' => 'Student access & temporary grants', 'group' => 'Administration', 'module' => 'users'],
        'tuition_settings' => ['label' => 'Payment settings (Bakong / PayWay / Telegram)', 'group' => 'Administration', 'module' => 'users'],
        'invoice_designer' => ['label' => 'Invoice Designer (print / PDF templates, Admin only)', 'group' => 'Administration', 'module' => 'users'],
        'report_designer' => ['label' => 'Report Designer (payment report Excel design, Admin only)', 'group' => 'Administration', 'module' => 'users'],

        'payments' => ['label' => 'Payments (cashier)', 'group' => 'Finance', 'module' => 'bills'],
        'invoices' => ['label' => 'Invoices & bills', 'group' => 'Finance', 'module' => 'invoices'],
        'tuition_pos' => ['label' => 'Tuition POS / QR checkout', 'group' => 'Finance', 'module' => 'tuition'],
        'tuition_reports' => ['label' => 'Tuition reports', 'group' => 'Finance', 'module' => 'reports'],
        'report_excel_export' => ['label' => 'Payment report Excel export (Admin & Cashier)', 'group' => 'Finance', 'module' => 'bills'],

        'student_tuition' => ['label' => 'My tuition, fees & receipts (always allowed)', 'group' => 'Student', 'module' => 'tuition', 'payment' => true],
    ],
];
