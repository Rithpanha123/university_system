<?php

/*
|--------------------------------------------------------------------------
| Report Designer (Admin → Report Designer · Payment report Excel)
|--------------------------------------------------------------------------
| Same idea as config/invoice_designer.php: a payment report template is a
| structured layout (JSON blocks + ordered columns) that Admin edits with
| boxes / buttons / toggles. It is rendered by ReportDocumentRenderer (Live
| Preview / Print) and by PaymentReportExcel (standard .xlsx export), so the
| Excel file and the preview always come from the same design.
|
| Templates are NEVER rendered as Blade/PHP and editing one never touches a
| payment that was already recorded.
*/

return [

    /*
    | Paper sizes in millimetres (portrait). `custom` uses the two mm fields.
    */
    'papers' => [
        'A3' => ['label' => 'A3', 'width' => 297.0, 'height' => 420.0],
        'A4' => ['label' => 'A4', 'width' => 210.0, 'height' => 297.0],
        'A5' => ['label' => 'A5', 'width' => 148.0, 'height' => 210.0],
        'Letter' => ['label' => 'Letter', 'width' => 215.9, 'height' => 279.4],
        'Legal' => ['label' => 'Legal', 'width' => 215.9, 'height' => 355.6],
        'custom' => ['label' => 'Custom (mm)'],
    ],

    'defaults' => [
        'paper_size' => 'A4',
        'orientation' => 'landscape',
        'custom_width_mm' => 297.0,
        'custom_height_mm' => 210.0,
        'margin_top' => 10.0,
        'margin_right' => 10.0,
        'margin_bottom' => 10.0,
        'margin_left' => 10.0,
    ],

    'limits' => [
        'name' => 100,
        'min_mm' => 20,
        'max_mm' => 1200,
        'max_margin_mm' => 60,
        'max_label' => 60,
        // Rows written to one Excel sheet (the rest is cut with a note).
        'max_rows' => 6000,
        'max_templates' => 30,
    ],

    /*
    | School header text ({{school_*}} placeholders). Falls back to the same
    | environment values that the Invoice Designer / receipt already use.
    */
    'organization' => [
        'name' => env('REPORT_ORG_NAME', env('INVOICE_ORG_NAME', env('RECEIPT_ORG_NAME', env('APP_NAME', 'School')))),
        'name_kh' => env('REPORT_ORG_NAME_KH', env('INVOICE_ORG_NAME_KH', env('RECEIPT_ORG_NAME_KH', ''))),
        'address' => env('REPORT_ORG_ADDRESS', env('INVOICE_ORG_ADDRESS', env('RECEIPT_ADDRESS', ''))),
        'phone' => env('REPORT_ORG_PHONE', env('INVOICE_ORG_PHONE', env('RECEIPT_PHONE', ''))),
    ],

    /*
    | Table columns the Admin can switch on/off, rename, reorder and resize.
    |   transactions : daily report (one line per payment)
    |   summary      : monthly / yearly report (totals per period + method)
    | `format` decides the Excel number format and the preview alignment.
    */
    'columns' => [
        'transactions' => [
            'date' => ['label' => 'កាលបរិច្ឆេទ', 'format' => 'datetime', 'align' => 'left', 'width' => 18],
            'receipt_no' => ['label' => 'លេខបង្កាន់ដៃ', 'format' => 'code', 'align' => 'left', 'width' => 18],
            'student_code' => ['label' => 'អត្តលេខនិស្សិត', 'format' => 'code', 'align' => 'left', 'width' => 16],
            'student_name' => ['label' => 'ឈ្មោះនិស្សិត', 'format' => 'text', 'align' => 'left', 'width' => 26],
            'student_name_kh' => ['label' => 'ឈ្មោះ (ខ្មែរ)', 'format' => 'text', 'align' => 'left', 'width' => 24],
            'class_name' => ['label' => 'ថ្នាក់', 'format' => 'text', 'align' => 'left', 'width' => 16],
            'invoice_no' => ['label' => 'លេខវិក្កយបត្រ', 'format' => 'code', 'align' => 'left', 'width' => 18],
            'fee_type' => ['label' => 'ប្រភេទថ្លៃ', 'format' => 'text', 'align' => 'left', 'width' => 20],
            'method' => ['label' => 'វិធីបង់ប្រាក់', 'format' => 'text', 'align' => 'left', 'width' => 18],
            'currency' => ['label' => 'រូបិយប័ណ្ណ', 'format' => 'text', 'align' => 'center', 'width' => 11],
            'amount' => ['label' => 'ទឹកប្រាក់', 'format' => 'money', 'align' => 'right', 'width' => 16],
            'remarks' => ['label' => 'កំណត់សម្គាល់', 'format' => 'text', 'align' => 'left', 'width' => 24],
            'created_by' => ['label' => 'អ្នកបញ្ចូល', 'format' => 'text', 'align' => 'left', 'width' => 14],
        ],
        'summary' => [
            'period' => ['label' => 'កាលបរិច្ឆេទ / ខែ', 'format' => 'text', 'align' => 'left', 'width' => 16],
            'method' => ['label' => 'វិធីបង់ប្រាក់', 'format' => 'text', 'align' => 'left', 'width' => 20],
            'currency' => ['label' => 'រូបិយប័ណ្ណ', 'format' => 'text', 'align' => 'center', 'width' => 11],
            'count' => ['label' => 'ប្រតិបត្តិការ', 'format' => 'int', 'align' => 'right', 'width' => 13],
            'total' => ['label' => 'សរុប', 'format' => 'money', 'align' => 'right', 'width' => 18],
        ],

        /*
        | Students who already paid the student-card fee (ថ្លៃធ្វើកាត) —
        | one row per student and currency.
        */
        'card_fee' => [
            'student_code' => ['label' => 'អត្តលេខនិស្សិត', 'format' => 'code', 'align' => 'left', 'width' => 16],
            'student_name_kh' => ['label' => 'ឈ្មោះនិស្សិត (ខ្មែរ)', 'format' => 'text', 'align' => 'left', 'width' => 26],
            'student_name' => ['label' => 'ឈ្មោះ (EN)', 'format' => 'text', 'align' => 'left', 'width' => 24],
            'gender' => ['label' => 'ភេទ', 'format' => 'text', 'align' => 'center', 'width' => 10],
            'class_name' => ['label' => 'ថ្នាក់', 'format' => 'text', 'align' => 'left', 'width' => 18],
            'major' => ['label' => 'ជំនាញ', 'format' => 'text', 'align' => 'left', 'width' => 20],
            'phone' => ['label' => 'ទូរស័ព្ទ', 'format' => 'text', 'align' => 'left', 'width' => 14],
            'invoice_no' => ['label' => 'លេខវិក្កយបត្រ', 'format' => 'code', 'align' => 'left', 'width' => 18],
            'receipt_no' => ['label' => 'លេខបង្កាន់ដៃ', 'format' => 'code', 'align' => 'left', 'width' => 18],
            'method' => ['label' => 'វិធីបង់ប្រាក់', 'format' => 'text', 'align' => 'left', 'width' => 16],
            'currency' => ['label' => 'រូបិយប័ណ្ណ', 'format' => 'text', 'align' => 'center', 'width' => 11],
            'amount' => ['label' => 'ថ្លៃកាត', 'format' => 'money', 'align' => 'right', 'width' => 14],
            'paid_at' => ['label' => 'កាលបរិច្ឆេទបង់', 'format' => 'datetime', 'align' => 'left', 'width' => 18],
            'payments_count' => ['label' => 'ចំនួនបង់', 'format' => 'int', 'align' => 'right', 'width' => 11],
        ],
    ],

    /*
    | The student-card fee (ថ្លៃធ្វើកាត). A fee type counts as the card fee when
    | its code is listed below OR its name contains one of the keywords, so the
    | report keeps working with the old IDCARD fee type and with any new one.
    */
    'card_fee' => [
        'codes' => ['IDCARD', 'CARD', 'CARDFEE', 'CARD_FEE'],
        'keywords' => ['កាត', 'card'],
    ],

    /*
    | Excel number formats (English format codes — Excel stores them that way,
    | so the file opens correctly in every locale).
    */
    'formats' => [
        'usd' => '#,##0.00',
        'khr' => '#,##0',
        'money' => '#,##0.00',
        'int' => '#,##0',
        'code' => '@',
        'text' => '@',
        'date' => 'dd/mm/yyyy',
        'datetime' => 'dd/mm/yyyy hh:mm',
    ],

    /*
    | Khmer font files (public/fonts). The first existing file is used in the
    | preview and named in the Excel cells.
    */
    'fonts' => [
        'khmer' => ['fonts/Kh-Battambang.ttf'],
        'excel' => env('REPORT_EXCEL_FONT', 'Kh Battambang'),
    ],

    'exports' => [
        // Roles allowed to download the designed Excel (Admin designs, Cashier exports).
        'roles' => ['Admin', 'Administrator', 'រដ្ឋបាល', 'Manager', 'អ្នកគ្រប់គ្រង', 'Cashier', 'អ្នកគិតលុយ'],

        // Payments that were cancelled / voided are never counted.
        'exclude_invoice_statuses' => ['cancelled'],
        'exclude_transaction_statuses' => ['cancelled', 'failed', 'expired'],

        // Directory under storage/app/private for the generated files.
        'directory' => 'exports/reports',
    ],
];
