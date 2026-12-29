<?php

namespace App\Services\ReportDesigner;

/**
 * The visual Report Designer stores a structured layout (JSON) instead of raw
 * HTML: the report sheet is an ordered list of blocks (header / body / footer)
 * plus an ordered list of table columns, edited with boxes / buttons / toggles.
 *
 * The layout is rendered to HTML by ReportDocumentRenderer (live preview +
 * print) and to .xlsx by PaymentReportExcel, so both always match.
 */
class ReportLayoutFactory
{
    /** Bound keys allowed in the Header. */
    public const HEADER_KEYS = [
        'school_name', 'school_name_kh', 'school_address', 'school_phone',
        'document_title', 'period_label', 'printed_at',
    ];

    /** Bound keys allowed in the Footer (signature lines + note). */
    public const FOOTER_KEYS = ['prepared_by', 'checked_by', 'approved_by', 'footer_note'];

    public const BOUND_KEYS = [
        'school_name', 'school_name_kh', 'school_address', 'school_phone',
        'document_title', 'period_label', 'printed_at',
        'prepared_by', 'checked_by', 'approved_by', 'footer_note',
    ];

    /** Keys whose value is typed in a box in the editor (stored in `fields`). */
    public const FIELD_KEYS = [
        'school_name', 'school_name_kh', 'school_address', 'school_phone',
        'document_title', 'prepared_by', 'checked_by', 'approved_by', 'footer_note',
    ];

    /** Keys filled from the report itself instead of a text box. */
    public const CONTEXT_KEYS = ['period_label', 'printed_at'];

    /** Signature blocks: a name line + dotted caption. */
    public const SIGN_KEYS = ['prepared_by', 'checked_by', 'approved_by'];

    /** Fixed upload slots (custom images reuse the block id as slot). */
    public const UPLOAD_KEYS = ['logo', 'signature', 'stamp'];

    public const BLOCK_TYPES = [
        'bound', 'logo', 'signature', 'stamp', 'image', 'line', 'text',
        'table', 'method_summary', 'totals', 'page_number',
    ];

    /** Custom blocks added with "+ បន្ថែម" (can be deleted). */
    public const CUSTOM_TYPES = ['text', 'image', 'line'];

    public const SECTION_KEYS = ['header', 'body', 'footer'];

    public const FONTS = ['kh', 'sans', 'serif'];

    /**
     * Column groups: daily report (transactions), monthly / yearly (summary)
     * and the students who paid the card fee (card_fee).
     */
    public const COLUMN_GROUPS = ['transactions', 'summary', 'card_fee'];

    public const ALIGNS = ['left', 'center', 'right'];

    /**
     * @return array<int, array{name: string, paper_size: string, orientation: string, margins: array{0: float, 1: float, 2: float, 3: float}, is_default: bool, layout: array}>
     */
    public function presets(): array
    {
        return [
            [
                'name' => 'A4 · ប្រតិបត្តិការបង់ប្រាក់ (Landscape)',
                'paper_size' => 'A4',
                'orientation' => 'landscape',
                'margins' => [10.0, 10.0, 10.0, 10.0],
                'is_default' => true,
                'layout' => $this->transactionsA4(),
            ],
            [
                'name' => 'A4 · សង្ខេបប្រចាំខែ/ឆ្នាំ (Portrait)',
                'paper_size' => 'A4',
                'orientation' => 'portrait',
                'margins' => [12.0, 12.0, 12.0, 12.0],
                'is_default' => false,
                'layout' => $this->summaryA4(),
            ],
            [
                'name' => 'A5 · សង្ខេបតូច (Portrait)',
                'paper_size' => 'A5',
                'orientation' => 'portrait',
                'margins' => [9.0, 9.0, 9.0, 9.0],
                'is_default' => false,
                'layout' => $this->summaryA5(),
            ],
        ];
    }

    /**
     * Default layout for a template that has no stored layout yet.
     *
     * @return array<string, mixed>
     */
    public function defaultFor(string $paperSize): array
    {
        return match ($paperSize) {
            'A5' => $this->summaryA5(),
            default => $this->transactionsA4(),
        };
    }

    /**
     * @return array<string, string>
     */
    public function defaultFields(): array
    {
        $org = (array) config('report_designer.organization', []);

        return [
            'school_name' => (string) ($org['name'] ?? 'Bour Kry University'),
            'school_name_kh' => (string) ($org['name_kh'] ?? ''),
            'school_address' => (string) ($org['address'] ?? ''),
            'school_phone' => (string) ($org['phone'] ?? ''),
            'document_title' => 'របាយការណ៍បង់ប្រាក់ថ្លៃសិក្សា',
            'prepared_by' => '',
            'checked_by' => '',
            'approved_by' => '',
            'footer_note' => '',
        ];
    }

    /**
     * Ordered column list of one group, filled from config defaults.
     *
     * @return array<int, array{key: string, label: string, enabled: bool, width: float, align: string, bold: bool}>
     */
    public function defaultColumns(string $group, array $disabled = []): array
    {
        $defaults = (array) config('report_designer.columns.'.$group, []);
        $columns = [];

        foreach ($defaults as $key => $meta) {
            $columns[] = [
                'key' => (string) $key,
                'label' => (string) ($meta['label'] ?? $key),
                'enabled' => ! in_array((string) $key, $disabled, true),
                'width' => (float) ($meta['width'] ?? 16),
                'align' => (string) ($meta['align'] ?? 'left'),
                'bold' => false,
            ];
        }

        return $columns;
    }

    /** A4 landscape — daily payments (one line per transaction). */
    public function transactionsA4(): array
    {
        return $this->layout(
            ['font' => 'kh', 'font_size' => 9.5, 'text_color' => '#1f2937', 'accent_color' => '#7a1424', 'header_bg' => '#7a1424', 'header_color' => '#ffffff', 'border' => true, 'gap' => 2.0],
            [
                'transactions' => $this->defaultColumns('transactions', ['student_name_kh', 'invoice_no', 'fee_type', 'remarks', 'created_by']),
                'summary' => $this->defaultColumns('summary'),
                'card_fee' => $this->defaultColumns('card_fee', ['invoice_no', 'receipt_no', 'method', 'major', 'payments_count']),
            ]
        );
    }

    /** A4 portrait — monthly / yearly totals. */
    public function summaryA4(): array
    {
        return $this->layout(
            ['font' => 'kh', 'font_size' => 10.0, 'text_color' => '#1f2937', 'accent_color' => '#0f766e', 'header_bg' => '#0f766e', 'header_color' => '#ffffff', 'border' => true, 'gap' => 2.0],
            [
                'transactions' => $this->defaultColumns('transactions', ['student_name_kh', 'invoice_no', 'fee_type', 'remarks', 'created_by', 'class_name']),
                'summary' => $this->defaultColumns('summary'),
                'card_fee' => $this->defaultColumns('card_fee', ['invoice_no', 'receipt_no', 'method', 'major', 'payments_count']),
            ]
        );
    }

    /** A5 portrait — compact summary. */
    public function summaryA5(): array
    {
        return $this->layout(
            ['font' => 'kh', 'font_size' => 9.0, 'text_color' => '#1f2937', 'accent_color' => '#111827', 'header_bg' => '#374151', 'header_color' => '#ffffff', 'border' => true, 'gap' => 1.5],
            [
                'transactions' => $this->defaultColumns('transactions', ['student_name_kh', 'invoice_no', 'fee_type', 'remarks', 'created_by', 'class_name', 'student_code']),
                'summary' => $this->defaultColumns('summary'),
                'card_fee' => $this->defaultColumns('card_fee', ['invoice_no', 'receipt_no', 'method', 'major', 'payments_count', 'phone', 'student_name']),
            ],
            false
        );
    }

    /**
     * @param  array<string, mixed>  $theme
     * @param  array<string, array<int, array<string, mixed>>>  $columns
     * @return array<string, mixed>
     */
    private function layout(array $theme, array $columns, bool $withExtras = true): array
    {
        $accent = (string) $theme['accent_color'];
        $muted = '#6b7280';

        return [
            'theme' => $theme,
            'fields' => $this->defaultFields(),
            'columns' => $columns,
            'options' => [
                'show_totals_row' => true,
                'show_grand_total' => true,
                'repeat_header' => true,
            ],
            'uploads' => ['logo' => null, 'signature' => null, 'stamp' => null],
            'sections' => [
                'header' => ['blocks' => [
                    $this->block('h_logo', 'logo', ['width_mm' => 16, 'style' => $this->style(['align' => 'center'])]),
                    $this->block('h_name', 'bound', ['key' => 'school_name', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 14, 'color' => $accent])]),
                    $this->block('h_name_kh', 'bound', ['key' => 'school_name_kh', 'style' => $this->style(['align' => 'center', 'size' => 11.5, 'color' => $accent])]),
                    $this->block('h_address', 'bound', ['key' => 'school_address', 'style' => $this->style(['align' => 'center', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('h_phone', 'bound', ['key' => 'school_phone', 'style' => $this->style(['align' => 'center', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('h_title', 'bound', ['key' => 'document_title', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 12.5, 'color' => $accent])]),
                    $this->block('h_period', 'bound', ['key' => 'period_label', 'style' => $this->style(['align' => 'center', 'bold' => true, 'size' => 10])]),
                    $this->block('h_printed', 'bound', ['key' => 'printed_at', 'style' => $this->style(['align' => 'right', 'size' => 8, 'color' => $muted])]),
                    $this->block('h_line', 'line', ['thickness' => 2]),
                ]],
                'body' => ['blocks' => [
                    $this->block('b_table', 'table'),
                    $this->block('b_totals', 'totals'),
                    $this->block('b_method', 'method_summary', ['enabled' => $withExtras]),
                ]],
                'footer' => ['blocks' => [
                    $this->block('f_line', 'line', ['thickness' => 1]),
                    $this->block('f_prepared', 'bound', ['key' => 'prepared_by', 'caption' => 'អ្នករៀបចំ / Prepared by', 'style' => $this->style(['align' => 'left', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('f_checked', 'bound', ['key' => 'checked_by', 'caption' => 'អ្នកពិនិត្យ / Checked by', 'style' => $this->style(['align' => 'left', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('f_approved', 'bound', ['key' => 'approved_by', 'caption' => 'អ្នកអនុម័ត / Approved by', 'style' => $this->style(['align' => 'left', 'size' => 8.5, 'color' => $muted])]),
                    $this->block('f_signature', 'signature', ['enabled' => $withExtras, 'width_mm' => 30, 'style' => $this->style(['align' => 'left'])]),
                    $this->block('f_stamp', 'stamp', ['enabled' => false, 'width_mm' => 24, 'style' => $this->style(['align' => 'right'])]),
                    $this->block('f_note', 'bound', ['key' => 'footer_note', 'style' => $this->style(['align' => 'center', 'size' => 8, 'color' => $muted])]),
                    $this->block('f_page', 'page_number', ['style' => $this->style(['align' => 'center', 'size' => 8, 'color' => $muted])]),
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

