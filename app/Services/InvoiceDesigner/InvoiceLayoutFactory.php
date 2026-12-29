<?php

namespace App\Services\InvoiceDesigner;

/**
 * The visual Invoice Designer stores a structured layout (JSON) instead of
 * raw HTML: every section is an ordered list of blocks that Admin edits with
 * boxes / buttons / toggles. The layout is rendered to HTML by
 * InvoiceDocumentRenderer (shared by the live preview, Print and PDF).
 */
class InvoiceLayoutFactory
{
    /** Blocks that print a fixed value/text (edited with a box, not HTML). */
    public const BOUND_KEYS = [
        'school_name', 'school_name_kh', 'school_address', 'school_phone', 'document_title',
        'notes', 'footer_note', 'bank_name', 'bank_account_name', 'bank_account_number',
        'invoice_no', 'invoice_date', 'due_date',
    ];

    /** Bound keys whose value is rich text (TinyMCE box). */
    public const RICH_KEYS = ['notes', 'footer_note'];

    /** Bound keys filled from the invoice itself (not from a text box). */
    public const CONTEXT_KEYS = ['invoice_no', 'invoice_date', 'due_date'];

    /** Fixed upload slots (custom images use their block id as slot). */
    public const UPLOAD_KEYS = ['logo', 'qr', 'signature', 'stamp'];

    public const BLOCK_TYPES = [
        'bound', 'logo', 'qr', 'signature', 'stamp', 'image', 'line', 'text',
        'student_info', 'items_table', 'totals', 'page_number',
    ];

    /** Custom blocks added with "+ បន្ថែម" (can be deleted). */
    public const CUSTOM_TYPES = ['text', 'image', 'line'];

    public const FONTS = ['kh', 'sans', 'serif'];

    /**
     * @return array<int, array{name: string, paper_size: string, orientation: string, margins: array{0: float, 1: float, 2: float, 3: float}, is_default: bool, layout: array}>
     */
    public function presets(): array
    {
        return [
            [
                'name' => 'A4 · វិក្កយបត្រស្តង់ដារ (Burgundy)',
                'paper_size' => 'A4',
                'orientation' => 'portrait',
                'margins' => [12.0, 12.0, 10.0, 12.0],
                'is_default' => true,
                'layout' => $this->classicA4(),
            ],
            [
                'name' => 'A5 · វិក្កយបត្រសង្ខេប (Compact)',
                'paper_size' => 'A5',
                'orientation' => 'portrait',
                'margins' => [10.0, 9.0, 9.0, 9.0],
                'is_default' => false,
                'layout' => $this->compactA5(),
            ],
            [
                'name' => '80mm · Thermal (POS)',
                'paper_size' => '80mm',
                'orientation' => 'portrait',
                'margins' => [4.0, 3.0, 6.0, 3.0],
                'is_default' => false,
                'layout' => $this->thermalRoll(),
            ],
        ];
    }

    /**
     * Default layout for a template that has no stored layout yet.
     */
    public function defaultFor(string $paperSize): array
    {
        return match ($paperSize) {
            'A5' => $this->compactA5(),
            '80mm', '58mm' => $this->thermalRoll(),
            default => $this->classicA4(),
        };
    }

    /**
     * @return array<string, string>
     */
    public function defaultFields(): array
    {
        $org = (array) config('invoice_designer.organization', []);
        $bank = (array) config('invoice_designer.bank', []);

        return [
            'school_name' => (string) ($org['name'] ?? 'Bour Kry University'),
            'school_name_kh' => (string) ($org['name_kh'] ?? ''),
            'school_address' => (string) ($org['address'] ?? ''),
            'school_phone' => (string) ($org['phone'] ?? ''),
            'document_title' => 'INVOICE / វិក្កយបត្រ',
            'notes' => '<p>សូមរក្សាវិក្កយបត្រនេះទុកជាភស្តុតាងនៃការបង់ប្រាក់។</p>',
            'bank_name' => (string) ($bank['name'] ?? ''),
            'bank_account_name' => (string) ($bank['account_name'] ?? ''),
            'bank_account_number' => (string) ($bank['account_number'] ?? ''),
            'footer_note' => '<p>សូមអរគុណ! Thank you for your payment.</p>',
        ];
    }

    /** A4 portrait — classic official invoice. */
    public function classicA4(): array
    {
        $accent = '#7a1424';
        $muted = '#6b7280';

        return [
            'theme' => ['font' => 'kh', 'font_size' => 10.5, 'text_color' => '#1f2937', 'accent_color' => $accent, 'gap' => 2.5],
            'fields' => $this->defaultFields(),
            'columns' => ['index' => true, 'description' => true, 'quantity' => true, 'unit' => true, 'amount' => true],
            'uploads' => ['logo' => null, 'qr' => null, 'signature' => null, 'stamp' => null],
            'sections' => [
                'header' => ['blocks' => [
                    $this->block('h_logo', 'logo', ['width_mm' => 18, 'style' => $this->style(['align' => 'center'])]),
                    $this->block('h_name', 'bound', ['key' => 'school_name', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 15, 'color' => $accent])]),
                    $this->block('h_name_kh', 'bound', ['key' => 'school_name_kh', 'style' => $this->style(['align' => 'center', 'size' => 11.5, 'color' => $accent])]),
                    $this->block('h_address', 'bound', ['key' => 'school_address', 'style' => $this->style(['align' => 'center', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('h_phone', 'bound', ['key' => 'school_phone', 'style' => $this->style(['align' => 'center', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('h_title', 'bound', ['key' => 'document_title', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 14, 'color' => $accent])]),
                    $this->block('h_line', 'line', ['thickness' => 2]),
                    $this->block('h_no', 'bound', ['key' => 'invoice_no', 'style' => $this->style(['align' => 'right', 'size' => 9.5])]),
                    $this->block('h_date', 'bound', ['key' => 'invoice_date', 'style' => $this->style(['align' => 'right', 'size' => 9.5])]),
                    $this->block('h_due', 'bound', ['key' => 'due_date', 'enabled' => false, 'style' => $this->style(['align' => 'right', 'size' => 9.5])]),
                ]],
                'body' => ['blocks' => [
                    $this->block('b_student', 'student_info', ['options' => ['name' => true, 'code' => true, 'major' => true, 'class' => true, 'term' => true, 'year' => true]]),
                    $this->block('b_items', 'items_table'),
                    $this->block('b_totals', 'totals', ['options' => [
                        'subtotal' => true, 'discount' => true, 'total' => true, 'paid' => true, 'balance' => true,
                        'balance_usd' => true, 'balance_khr' => true, 'words_en' => true, 'words_kh' => true,
                    ]]),
                    $this->block('b_notes', 'bound', ['key' => 'notes', 'style' => $this->style(['size' => 9, 'color' => $muted])]),
                ]],
                'footer' => ['blocks' => [
                    $this->block('f_line', 'line', ['thickness' => 1]),
                    $this->block('f_bank_name', 'bound', ['key' => 'bank_name', 'style' => $this->style(['bold' => true, 'size' => 9, 'color' => $accent])]),
                    $this->block('f_bank_account', 'bound', ['key' => 'bank_account_name', 'style' => $this->style(['size' => 8.5])]),
                    $this->block('f_bank_number', 'bound', ['key' => 'bank_account_number', 'style' => $this->style(['size' => 8.5])]),
                    $this->block('f_qr', 'qr', ['width_mm' => 22, 'style' => $this->style(['align' => 'right'])]),
                    $this->block('f_signature', 'signature', ['width_mm' => 32, 'style' => $this->style(['align' => 'left'])]),
                    $this->block('f_stamp', 'stamp', ['width_mm' => 26, 'style' => $this->style(['align' => 'center'])]),
                    $this->block('f_note', 'bound', ['key' => 'footer_note', 'style' => $this->style(['align' => 'center', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('f_page', 'page_number', ['style' => $this->style(['align' => 'center', 'size' => 8, 'color' => $muted])]),
                ]],
            ],
        ];
    }

    /** A5 portrait — compact receipt-style invoice. */
    public function compactA5(): array
    {
        $accent = '#0f766e';
        $muted = '#6b7280';

        return [
            'theme' => ['font' => 'kh', 'font_size' => 9.5, 'text_color' => '#1f2937', 'accent_color' => $accent, 'gap' => 2.0],
            'fields' => $this->defaultFields(),
            'columns' => ['index' => true, 'description' => true, 'quantity' => true, 'unit' => true, 'amount' => true],
            'uploads' => ['logo' => null, 'qr' => null, 'signature' => null, 'stamp' => null],
            'sections' => [
                'header' => ['blocks' => [
                    $this->block('h_logo', 'logo', ['width_mm' => 14, 'style' => $this->style(['align' => 'center'])]),
                    $this->block('h_name', 'bound', ['key' => 'school_name', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 12.5, 'color' => $accent])]),
                    $this->block('h_name_kh', 'bound', ['key' => 'school_name_kh', 'enabled' => false, 'style' => $this->style(['align' => 'center', 'size' => 10, 'color' => $accent])]),
                    $this->block('h_address', 'bound', ['key' => 'school_address', 'style' => $this->style(['align' => 'center', 'size' => 8, 'color' => $muted])]),
                    $this->block('h_phone', 'bound', ['key' => 'school_phone', 'style' => $this->style(['align' => 'center', 'size' => 8, 'color' => $muted])]),
                    $this->block('h_title', 'bound', ['key' => 'document_title', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 11.5, 'color' => $accent])]),
                    $this->block('h_line', 'line', ['thickness' => 2]),
                    $this->block('h_no', 'bound', ['key' => 'invoice_no', 'style' => $this->style(['align' => 'right', 'size' => 9])]),
                    $this->block('h_date', 'bound', ['key' => 'invoice_date', 'style' => $this->style(['align' => 'right', 'size' => 9])]),
                    $this->block('h_due', 'bound', ['key' => 'due_date', 'enabled' => false, 'style' => $this->style(['align' => 'right', 'size' => 9])]),
                ]],
                'body' => ['blocks' => [
                    $this->block('b_student', 'student_info', ['options' => ['name' => true, 'code' => true, 'major' => true, 'class' => false, 'term' => true, 'year' => false]]),
                    $this->block('b_items', 'items_table'),
                    $this->block('b_totals', 'totals', ['options' => [
                        'subtotal' => true, 'discount' => true, 'total' => true, 'paid' => true, 'balance' => true,
                        'balance_usd' => false, 'balance_khr' => true, 'words_en' => false, 'words_kh' => true,
                    ]]),
                    $this->block('b_notes', 'bound', ['key' => 'notes', 'style' => $this->style(['size' => 8.5, 'color' => $muted])]),
                ]],
                'footer' => ['blocks' => [
                    $this->block('f_line', 'line', ['thickness' => 1]),
                    $this->block('f_bank_name', 'bound', ['key' => 'bank_name', 'style' => $this->style(['bold' => true, 'size' => 8.5, 'color' => $accent])]),
                    $this->block('f_bank_account', 'bound', ['key' => 'bank_account_name', 'style' => $this->style(['size' => 8])]),
                    $this->block('f_bank_number', 'bound', ['key' => 'bank_account_number', 'style' => $this->style(['size' => 8])]),
                    $this->block('f_qr', 'qr', ['width_mm' => 20, 'style' => $this->style(['align' => 'center'])]),
                    $this->block('f_signature', 'signature', ['enabled' => false, 'width_mm' => 28, 'style' => $this->style(['align' => 'left'])]),
                    $this->block('f_stamp', 'stamp', ['enabled' => false, 'width_mm' => 22, 'style' => $this->style(['align' => 'right'])]),
                    $this->block('f_note', 'bound', ['key' => 'footer_note', 'style' => $this->style(['align' => 'center', 'size' => 8, 'color' => $muted])]),
                    $this->block('f_page', 'page_number', ['style' => $this->style(['align' => 'center', 'size' => 7.5, 'color' => $muted])]),
                ]],
            ],
        ];
    }

    /** 80mm / 58mm thermal roll — description + amount only. */
    public function thermalRoll(): array
    {
        $accent = '#111827';
        $muted = '#6b7280';

        return [
            'theme' => ['font' => 'kh', 'font_size' => 8, 'text_color' => '#111827', 'accent_color' => $accent, 'gap' => 1.5],
            'fields' => $this->defaultFields(),
            'columns' => ['index' => false, 'description' => true, 'quantity' => false, 'unit' => false, 'amount' => true],
            'uploads' => ['logo' => null, 'qr' => null, 'signature' => null, 'stamp' => null],
            'sections' => [
                'header' => ['blocks' => [
                    $this->block('h_logo', 'logo', ['width_mm' => 12, 'style' => $this->style(['align' => 'center'])]),
                    $this->block('h_name', 'bound', ['key' => 'school_name', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 9.5])]),
                    $this->block('h_name_kh', 'bound', ['key' => 'school_name_kh', 'style' => $this->style(['align' => 'center', 'size' => 8.5])]),
                    $this->block('h_address', 'bound', ['key' => 'school_address', 'style' => $this->style(['align' => 'center', 'size' => 7, 'color' => $muted])]),
                    $this->block('h_phone', 'bound', ['key' => 'school_phone', 'style' => $this->style(['align' => 'center', 'size' => 7, 'color' => $muted])]),
                    $this->block('h_title', 'bound', ['key' => 'document_title', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 8.5])]),
                    $this->block('h_line', 'line', ['thickness' => 1]),
                    $this->block('h_no', 'bound', ['key' => 'invoice_no', 'style' => $this->style(['align' => 'center', 'size' => 7.5])]),
                    $this->block('h_date', 'bound', ['key' => 'invoice_date', 'style' => $this->style(['align' => 'center', 'size' => 7.5])]),
                    $this->block('h_due', 'bound', ['key' => 'due_date', 'enabled' => false, 'style' => $this->style(['align' => 'center', 'size' => 7.5])]),
                ]],
                'body' => ['blocks' => [
                    $this->block('b_student', 'student_info', ['options' => ['name' => true, 'code' => false, 'major' => false, 'class' => false, 'term' => true, 'year' => false]]),
                    $this->block('b_items', 'items_table'),
                    $this->block('b_totals', 'totals', ['options' => [
                        'subtotal' => true, 'discount' => true, 'total' => true, 'paid' => true, 'balance' => true,
                        'balance_usd' => false, 'balance_khr' => false, 'words_en' => false, 'words_kh' => true,
                    ]]),
                    $this->block('b_notes', 'bound', ['key' => 'notes', 'enabled' => false, 'style' => $this->style(['size' => 7, 'color' => $muted])]),
                ]],
                'footer' => ['blocks' => [
                    $this->block('f_line', 'line', ['thickness' => 1]),
                    $this->block('f_bank_name', 'bound', ['key' => 'bank_name', 'enabled' => false, 'style' => $this->style(['size' => 7.5])]),
                    $this->block('f_bank_account', 'bound', ['key' => 'bank_account_name', 'enabled' => false, 'style' => $this->style(['size' => 7.5])]),
                    $this->block('f_bank_number', 'bound', ['key' => 'bank_account_number', 'enabled' => false, 'style' => $this->style(['size' => 7.5])]),
                    $this->block('f_qr', 'qr', ['enabled' => false, 'width_mm' => 18, 'style' => $this->style(['align' => 'center'])]),
                    $this->block('f_signature', 'signature', ['enabled' => false, 'width_mm' => 24, 'style' => $this->style(['align' => 'left'])]),
                    $this->block('f_stamp', 'stamp', ['enabled' => false, 'width_mm' => 20, 'style' => $this->style(['align' => 'right'])]),
                    $this->block('f_note', 'bound', ['key' => 'footer_note', 'style' => $this->style(['align' => 'center', 'size' => 7, 'color' => $muted])]),
                    $this->block('f_page', 'page_number', ['style' => $this->style(['align' => 'center', 'size' => 7, 'color' => $muted])]),
                ]],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function block(string $id, string $type, array $overrides = []): array
    {
        return array_replace([
            'id' => $id,
            'type' => $type,
            'enabled' => true,
            'key' => null,
            'text' => '',
            'width_mm' => null,
            'thickness' => 1,
            'gap' => null,
            'caption' => null,
            'style' => $this->style(),
            'options' => [],
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function style(array $overrides = []): array
    {
        return array_replace([
            'bold' => false,
            'italic' => false,
            'align' => 'left',
            'font' => null,
            'size' => null,
            'color' => null,
        ], $overrides);
    }
}
