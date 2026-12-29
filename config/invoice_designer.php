<?php

/*
|--------------------------------------------------------------------------
| Invoice Designer (Admin → Invoice Designer)
|--------------------------------------------------------------------------
| Paper sizes, margins and the whitelist of placeholders that can be used in
| the Header / Body / Footer of an invoice template ({{invoice_no}}, ...).
|
| Templates are plain HTML + CSS stored in `invoice_templates`. They are NEVER
| rendered as Blade/PHP: only the placeholders listed under `placeholders`
| are replaced (see App\Services\InvoiceDesigner\DocumentContext).
*/

return [

    /*
    | Paper sizes in millimetres (portrait). `roll` sizes are thermal receipt
    | rolls: landscape is ignored and the height grows with the content.
    */
    'papers' => [
        'A3' => ['label' => 'A3', 'width' => 297.0, 'height' => 420.0],
        'A4' => ['label' => 'A4', 'width' => 210.0, 'height' => 297.0],
        'A5' => ['label' => 'A5', 'width' => 148.0, 'height' => 210.0],
        'A6' => ['label' => 'A6', 'width' => 105.0, 'height' => 148.0],
        'B5' => ['label' => 'B5', 'width' => 176.0, 'height' => 250.0],
        'Letter' => ['label' => 'Letter', 'width' => 215.9, 'height' => 279.4],
        'Legal' => ['label' => 'Legal', 'width' => 215.9, 'height' => 355.6],
        '58mm' => ['label' => '58mm (Thermal)', 'width' => 58.0, 'height' => 210.0, 'roll' => true],
        '80mm' => ['label' => '80mm (Thermal)', 'width' => 80.0, 'height' => 250.0, 'roll' => true],
        'custom' => ['label' => 'Custom (mm)'],
    ],

    'defaults' => [
        'paper_size' => 'A4',
        'orientation' => 'portrait',
        'custom_width_mm' => 210.0,
        'custom_height_mm' => 297.0,
        'margin_top' => 12.0,
        'margin_right' => 12.0,
        'margin_bottom' => 12.0,
        'margin_left' => 12.0,
    ],

    'limits' => [
        'name' => 100,
        'min_mm' => 20,
        'max_mm' => 1200,
        'max_margin_mm' => 60,
        // Rich-text boxes (TinyMCE): notes / footer note / custom text blocks.
        'max_rich_html' => 20000,
        'max_templates' => 60,
    ],

    /*
    | School header text used by the {{school_*}} placeholders. Falls back to
    | the receipt settings that already exist in config/tuition.php.
    */
    'organization' => [
        'name' => env('INVOICE_ORG_NAME', env('RECEIPT_ORG_NAME', env('APP_NAME', 'School'))),
        'name_kh' => env('INVOICE_ORG_NAME_KH', env('RECEIPT_ORG_NAME_KH', '')),
        'address' => env('INVOICE_ORG_ADDRESS', env('RECEIPT_ADDRESS', '')),
        'phone' => env('INVOICE_ORG_PHONE', env('RECEIPT_PHONE', '')),
        'email' => env('INVOICE_ORG_EMAIL', env('RECEIPT_EMAIL', '')),
    ],

    'bank' => [
        'name' => env('INVOICE_BANK_NAME', ''),
        'account_name' => env('INVOICE_BANK_ACCOUNT_NAME', ''),
        'account_number' => env('INVOICE_BANK_ACCOUNT_NUMBER', ''),
    ],

    /*
    | Placeholder whitelist shown in the "បញ្ចូលទិន្នន័យ" menu of the editor.
    | key => Khmer/English label. Any {{other}} token is left untouched.
    */
    'placeholders' => [
        'org' => [
            'label' => 'សាលា · Organization',
            'items' => [
                'logo' => 'Logo',
                'school_name' => 'ឈ្មោះសាលា (EN)',
                'school_name_kh' => 'ឈ្មោះសាលា (ខ្មែរ)',
                'school_address' => 'អាសយដ្ឋាន',
                'school_phone' => 'ទូរស័ព្ទ',
                'school_email' => 'អ៊ីមែល',
            ],
        ],
        'invoice' => [
            'label' => 'វិក្កយបត្រ · Invoice',
            'items' => [
                'document_title' => 'ចំណងជើងឯកសារ',
                'invoice_no' => 'លេខវិក្កយបត្រ',
                'invoice_date' => 'កាលបរិច្ឆេទ',
                'due_date' => 'ថ្ងៃកំណត់បង់',
                'receipt_no' => 'លេខបង្កាន់ដៃ',
                'payment_method' => 'វិធីបង់ប្រាក់',
                'payment_date' => 'កាលបរិច្ឆេទបង់ប្រាក់',
                'status' => 'ស្ថានភាព',
                'currency' => 'រូបិយប័ណ្ណ',
                'exchange_rate' => 'អត្រាប្តូរប្រាក់',
                'printed_at' => 'ពេលបោះពុម្ព',
                'page_number' => 'លេខទំព័រ',
            ],
        ],
        'student' => [
            'label' => 'និស្សិត · Student',
            'items' => [
                'student_name' => 'ឈ្មោះនិស្សិត (EN)',
                'student_name_kh' => 'ឈ្មោះនិស្សិត (ខ្មែរ)',
                'student_code' => 'លេខកូដនិស្សិត',
                'student_gender' => 'ភេទ',
                'student_dob' => 'ថ្ងៃកំណើត',
                'student_phone' => 'ទូរស័ព្ទ',
                'student_email' => 'អ៊ីមែល',
                'faculty' => 'មហាវិទ្យាល័យ',
                'department' => 'ដេប៉ាតឺម៉ង់',
                'major' => 'ជំនាញ',
                'class_name' => 'ថ្នាក់រៀន',
                'academic_year' => 'ឆ្នាំសិក្សា',
                'term' => 'ឆមាស',
            ],
        ],
        'amounts' => [
            'label' => 'តារាង និងទឹកប្រាក់ · Items & totals',
            'items' => [
                'items_table' => 'តារាងថ្លៃសិក្សា (thead ឡើងវិញគ្រប់ទំព័រ)',
                'subtotal' => 'សរុបរង',
                'discount' => 'បញ្ចុះតម្លៃ',
                'total' => 'ត្រូវបង់សរុប',
                'paid' => 'បានបង់',
                'balance' => 'នៅខ្វះ (រូបិយប័ណ្ណវិក្កយបត្រ)',
                'balance_usd' => 'នៅខ្វះ USD',
                'balance_khr' => 'នៅខ្វះ KHR',
                'amount_in_words' => 'ទឹកប្រាក់ជាអក្សរ (EN)',
                'amount_in_words_kh' => 'ទឹកប្រាក់ជាអក្សរ (ខ្មែរ)',
                'notes' => 'កំណត់ចំណាំ',
            ],
        ],
        'footer' => [
            'label' => 'Footer · ក្បាលចុង',
            'items' => [
                'footer_note' => 'សារអរគុណ / កំណត់ចំណាំ',
                'bank_name' => 'ឈ្មោះធនាគារ',
                'bank_account_name' => 'ឈ្មោះគណនី',
                'bank_account_number' => 'លេខគណនី',
                'qr' => 'QR បង់ប្រាក់ (KHQR)',
                'signature_cashier' => 'ហត្ថលេខាអ្នកគិតលុយ',
                'signature_student' => 'ហត្ថលេខានិស្សិត / អាណាព្យាបាល',
                'stamp' => 'ត្រា',
            ],
        ],
    ],

    /*
    | "បញ្ចូលទិន្នន័យ" buttons shown under every rich-text box. Admin clicks a
    | button and the {{placeholder}} is inserted — no need to type braces.
    */
    'chips' => [
        'student_name', 'student_name_kh', 'student_code', 'invoice_no', 'invoice_date', 'due_date',
        'receipt_no', 'payment_method', 'payment_date',
        'total', 'paid', 'balance', 'balance_usd', 'balance_khr', 'amount_in_words_kh',
        'term', 'academic_year', 'major', 'class_name',
    ],

    /*
    | PDF engine: the template HTML (the same one as Preview/Print) is printed
    | by headless Chrome/Edge. When no browser is installed, Dompdf is used as
    | a fallback so Telegram receipts still go out.
    */
    'pdf' => [
        'chrome' => env('INVOICE_PDF_CHROME'),
        'chrome_candidates' => [
            'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
            'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
            '/usr/bin/google-chrome',
            '/usr/bin/google-chrome-stable',
            '/usr/bin/chromium',
            '/usr/bin/chromium-browser',
            '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        ],
        'timeout' => (int) env('INVOICE_PDF_TIMEOUT', 90),
        'dompdf_fallback' => (bool) env('INVOICE_PDF_DOMPDF_FALLBACK', true),
    ],

    'uploads' => [
        // Max upload size in kilobytes (logo / QR / signature / stamp / images).
        'max_kb' => 1536,
    ],

    /*
    | Khmer font files that are copied to the server (public/fonts). The first
    | existing file is used in the preview and in the PDF.
    */
    'fonts' => [
        'khmer' => ['fonts/Kh-Battambang.ttf'],
    ],
];
