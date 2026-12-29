<?php

namespace App\Services\ReportDesigner;

use App\Models\ReportTemplate;
use App\Services\InvoiceDesigner\InvoiceMediaStore;
use App\Services\InvoiceDesigner\TemplateSanitizer;

/**
 * Turns a visual Report Designer layout (JSON blocks + columns) into HTML.
 *
 * The same renderer is used by the live preview (mode "preview": a white sheet
 * with the margins) and by the Print button (mode "print": @page size and
 * margins, the table header repeats on every page). The Excel export reads the
 * very same layout, so preview, print and .xlsx always match.
 *
 * User input is never rendered as Blade/PHP: values are escaped and rich-text
 * blocks go through TemplateSanitizer first.
 */
class ReportDocumentRenderer
{
    public const SECTIONS = ['header', 'body', 'footer'];

    public function __construct(
        private readonly TemplateSanitizer $sanitizer,
        private readonly InvoiceMediaStore $media,
    ) {}

    /**
     * @param  array<string, mixed>  $report  bundle from PaymentReportService::build()
     * @param  array{mode?: string, preview?: bool, autoprint?: bool, title?: string}  $options
     */
    public function render(ReportTemplate $template, array $report, array $options = []): string
    {
        $layout = $template->layout();
        $mode = ($options['mode'] ?? 'print') === 'preview' ? 'preview' : 'print';
        $preview = (bool) ($options['preview'] ?? ($mode === 'preview'));

        $css = implode("\n", array_filter([
            $this->fontFaceCss(),
            $this->baseCss($layout),
            $this->sheetCss($template, $mode),
        ]));

        $sections = '';

        foreach (self::SECTIONS as $section) {
            $html = '';

            foreach ((array) ($layout['sections'][$section]['blocks'] ?? []) as $block) {
                if (! is_array($block) || ($block['enabled'] ?? true) === false) {
                    continue;
                }

                $html .= $this->renderBlock($block, $layout, $report, $preview);
            }

            $sections .= '<div class="rpd-section rpd-section-'.$section.'" data-section="'.$section.'">'.$html.'</div>';
        }

        $title = (string) ($options['title'] ?? 'របាយការណ៍បង់ប្រាក់');
        $script = ! empty($options['autoprint'])
            ? '<script>window.addEventListener("load", function () { window.print(); });</script>'
            : '';

        return '<!DOCTYPE html><html lang="km"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>'.e($title).'</title>'
            .'<style>'.$css.'</style></head>'
            .'<body><div class="rpd-sheet">'.$sections.'</div>'.$script.'</body></html>';
    }

    /**
     * Public URL of the first Khmer font found in public/fonts.
     */
    public function khmerFontUrl(): ?string
    {
        foreach ((array) config('report_designer.fonts.khmer', []) as $relative) {
            $relative = ltrim((string) $relative, '/');

            if ($relative !== '' && is_file(public_path($relative))) {
                return asset($relative);
            }
        }

        return null;
    }

    public function fontFaceCss(): string
    {
        $url = $this->khmerFontUrl();

        if ($url === null) {
            return '';
        }

        return "@font-face { font-family: 'Kh Battambang'; src: url('".$url."') format('truetype'); font-weight: 400; font-style: normal; }\n"
            ."@font-face { font-family: 'Kh Battambang'; src: url('".$url."') format('truetype'); font-weight: 700; font-style: normal; }";
    }

    /**
     * Theme + table CSS shared by the preview and the Print button.
     *
     * @param  array<string, mixed>  $layout
     */
    private function baseCss(array $layout): string
    {
        $theme = (array) ($layout['theme'] ?? []);
        $font = $this->fontStack((string) ($theme['font'] ?? 'kh'));
        $size = $this->num($theme['font_size'] ?? 9.5, 6, 24, 9.5);
        $text = $this->hex($theme['text_color'] ?? '', '#1f2937');
        $accent = $this->hex($theme['accent_color'] ?? '', '#7a1424');
        $headBg = $this->hex($theme['header_bg'] ?? '', $accent);
        $headColor = $this->hex($theme['header_color'] ?? '', '#ffffff');
        $gap = $this->num($theme['gap'] ?? 2.0, 0, 12, 2.0);
        $border = ! empty($theme['border']) ? '1px solid #d1d5db' : 'none';
        $soft = $this->rgba($accent, 0.10);

        return <<<CSS
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; }
body { color: {$text}; font-family: {$font}; font-size: {$size}pt; line-height: 1.45; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.rpd-block { margin: 0 0 {$gap}mm 0; }
.rpd-table-wrap { width: 100%; }
.rpd-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
.rpd-table thead { display: table-header-group; }
.rpd-table tr { break-inside: avoid; page-break-inside: avoid; }
.rpd-table th { background: {$headBg}; color: {$headColor}; border: {$border}; padding: 3px 5px; font-weight: 700; font-size: 0.94em; }
.rpd-table td { border: {$border}; padding: 3px 5px; overflow-wrap: anywhere; }
.rpd-table td.num, .rpd-table th.num { text-align: right; white-space: nowrap; }
.rpd-table tr.total td { background: {$soft}; font-weight: 700; color: {$accent}; }
.rpd-table tr.grand td { background: {$accent}; color: #fff; font-weight: 700; }
.rpd-summary { width: 100%; border-collapse: collapse; }
.rpd-summary td { padding: 2px 6px; }
.rpd-summary td.v { text-align: right; white-space: nowrap; font-weight: 700; }
.rpd-sign { display: inline-block; min-width: 46mm; text-align: center; vertical-align: bottom; }
.rpd-sign-name { min-height: 9mm; }
.rpd-sign-caption { border-top: 1px dotted #9ca3af; margin-top: 2px; padding-top: 2px; font-size: 0.85em; color: #6b7280; }
.rpd-missing { border: 1px dashed #cbd5e1; color: #94a3b8; font-size: 8pt; display: flex; align-items: center; justify-content: center; width: 100%; }
.rpd-rt p { margin: 0 0 2px 0; }
.rpd-rt p:last-child { margin-bottom: 0; }
.muted { color: #6b7280; }
CSS;
    }

    private function sheetCss(ReportTemplate $template, string $mode): string
    {
        [$width, $height] = $template->paperDimensions();

        $w = $this->mm($width);
        $h = $this->mm($height);
        $top = $this->mm((float) $template->margin_top);
        $right = $this->mm((float) $template->margin_right);
        $bottom = $this->mm((float) $template->margin_bottom);
        $left = $this->mm((float) $template->margin_left);

        if ($mode === 'preview') {
            return 'html, body { background: transparent !important; }'
                .'body { width: '.$w.'mm; }'
                .'.rpd-sheet { position: relative; width: '.$w.'mm; min-height: '.$h.'mm;'
                .' padding: '.$top.'mm '.$right.'mm '.$bottom.'mm '.$left.'mm;'
                .' background: #fff; margin: 0 auto; }';
        }

        return '@page { size: '.$w.'mm '.$h.'mm; margin: '.$top.'mm '.$right.'mm '.$bottom.'mm '.$left.'mm; }'
            .'html, body { background: #fff !important; }'
            .'.rpd-sheet { width: auto !important; min-height: 0 !important; padding: 0 !important;'
            .' margin: 0 !important; background: transparent !important; }';
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     */
    private function renderBlock(array $block, array $layout, array $report, bool $preview): string
    {
        $type = (string) ($block['type'] ?? '');
        $gap = $this->blockGap($block, $layout);
        $style = $this->blockStyle($block, $layout);
        $inner = '';

        switch ($type) {
            case 'bound':
                $inner = $this->renderBound($block, $layout, $report);
                break;
            case 'text':
                $clean = trim($this->sanitizer->sanitize((string) ($block['text'] ?? '')));
                $inner = $clean === '' ? '' : '<div class="rpd-rt">'.$clean.'</div>';
                break;
            case 'logo':
            case 'signature':
            case 'stamp':
                $inner = $this->renderImage($type, $type, $block, $layout, $preview);
                break;
            case 'image':
                $inner = $this->renderImage('image', (string) ($block['id'] ?? ''), $block, $layout, $preview);
                break;
            case 'line':
                $thickness = (int) $this->num($block['thickness'] ?? 1, 1, 8, 1);
                $lineColor = $this->hex((string) ($block['style']['color'] ?? ''), $this->hex($layout['theme']['accent_color'] ?? '', '#7a1424'));

                return '<div class="rpd-block rpd-line" style="margin-bottom:'.$this->mm($gap).'mm;'
                    .'border-top:'.$thickness.'px solid '.$lineColor.'"></div>';
            case 'table':
                $inner = $this->renderTable($layout, $report);
                break;
            case 'method_summary':
                $inner = $this->renderMethodSummary($report);
                break;
            case 'totals':
                $inner = $this->renderTotals($report);
                break;
            case 'page_number':
                $inner = e('ទំព័រ 1');
                break;
            default:
                return '';
        }

        if ($inner === '') {
            return '';
        }

        return '<div class="rpd-block rpd-'.e($type).'" style="'.$style.'margin-bottom:'.$this->mm($gap).'mm;">'.$inner.'</div>';
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     */
    private function renderBound(array $block, array $layout, array $report): string
    {
        $key = (string) ($block['key'] ?? '');

        if (! in_array($key, ReportLayoutFactory::BOUND_KEYS, true)) {
            return '';
        }

        if ($key === 'period_label') {
            return e((string) ($report['label'] ?? ''));
        }

        if ($key === 'printed_at') {
            return 'បោះពុម្ព៖ '.e(now()->format('d/m/Y H:i'));
        }

        $value = trim((string) (((array) ($layout['fields'] ?? []))[$key] ?? ''));
        $caption = isset($block['caption']) && trim((string) $block['caption']) !== ''
            ? trim((string) $block['caption'])
            : $this->defaultCaption($key);

        if (in_array($key, ReportLayoutFactory::SIGN_KEYS, true)) {
            return '<div class="rpd-sign">'
                .'<div class="rpd-sign-name">'.($value !== '' ? '<b>'.e($value).'</b>' : '').'</div>'
                .'<div class="rpd-sign-caption">'.e($caption).'</div></div>';
        }

        if ($value === '') {
            return '';
        }

        return nl2br(e($value));
    }

    private function defaultCaption(string $key): string
    {
        return match ($key) {
            'prepared_by' => 'អ្នករៀបចំ / Prepared by',
            'checked_by' => 'អ្នកពិនិត្យ / Checked by',
            'approved_by' => 'អ្នកអនុម័ត / Approved by',
            default => '',
        };
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function renderImage(string $type, string $slot, array $block, array $layout, bool $preview): string
    {
        $defaultWidth = match ($type) {
            'logo' => 16.0,
            'signature' => 30.0,
            'stamp' => 24.0,
            default => 30.0,
        };

        $width = $this->num($block['width_mm'] ?? $defaultWidth, 4, 200, $defaultWidth);
        $fileId = (string) (((array) ($layout['uploads'] ?? []))[$slot] ?? '');
        $uri = $fileId !== '' ? $this->media->dataUri($fileId) : null;
        $caption = $this->caption($type, $block);

        if ($uri === null) {
            if (! $preview) {
                return $caption === '' ? '' : $this->captionBox($caption, $width);
            }

            $label = match ($type) {
                'logo' => 'Logo',
                'signature' => 'ហត្ថលេខា',
                'stamp' => 'ត្រា',
                default => 'រូបភាព',
            };

            $height = max(8.0, round($width * 0.5, 1));

            return '<div style="display:inline-block;width:'.$this->mm($width).'mm;text-align:center;vertical-align:bottom">'
                .'<div class="rpd-missing" style="height:'.$this->mm($height).'mm">'.e($label).'</div>'
                .($caption !== '' ? '<div class="rpd-sign-caption">'.e($caption).'</div>' : '')
                .'</div>';
        }

        return '<div style="display:inline-block;width:'.$this->mm($width).'mm;text-align:center;vertical-align:bottom">'
            .'<img src="'.$uri.'" alt="" style="width:100%;height:auto;display:block">'
            .($caption !== '' ? '<div class="rpd-sign-caption">'.e($caption).'</div>' : '')
            .'</div>';
    }

    /**
     * @param  array<string, mixed>  $block
     */
    private function caption(string $type, array $block): string
    {
        $caption = isset($block['caption']) ? trim((string) $block['caption']) : '';

        if ($caption !== '') {
            return $caption;
        }

        return match ($type) {
            'signature' => 'ហត្ថលេខា / Signature',
            'stamp' => 'ត្រា / Stamp',
            default => '',
        };
    }

    private function captionBox(string $caption, float $width): string
    {
        return '<div style="display:inline-block;width:'.$this->mm($width).'mm;text-align:center;vertical-align:bottom">'
            .'<div class="rpd-sign-caption">'.e($caption).'</div></div>';
    }

    /**
     * The report table itself: the enabled columns of the active group, in the
     * order the Admin set, plus one total row per currency.
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     */
    private function renderTable(array $layout, array $report): string
    {
        $mode = (string) ($report['mode'] ?? 'summary');
        $group = match ($mode) {
            'transactions' => 'transactions',
            'card_fee' => 'card_fee',
            default => 'summary',
        };
        $columns = $this->enabledColumns($layout, $group);

        if ($columns === []) {
            return '';
        }

        $rows = in_array($mode, ['transactions', 'card_fee'], true)
            ? (array) ($report['rows'] ?? [])
            : (array) ($report['summary_rows'] ?? []);
        $moneyKey = in_array($mode, ['transactions', 'card_fee'], true) ? 'amount' : 'total';
        $meta = (array) config('report_designer.columns.'.$group, []);
        $widths = $this->columnWidths($columns);

        $head = '';

        foreach ($columns as $column) {
            $key = (string) $column['key'];
            $align = (string) ($column['align'] ?? 'left');
            $head .= '<th class="'.($align === 'right' ? 'num' : '').'" style="width:'.$widths[$key].'%;text-align:'.$align.';">'
                .e((string) ($column['label'] ?? $key)).'</th>';
        }

        $body = '';

        foreach ($rows as $row) {
            $cells = '';

            foreach ($columns as $column) {
                $key = (string) $column['key'];
                $align = (string) ($column['align'] ?? 'left');
                $format = (string) ($meta[$key]['format'] ?? 'text');
                $value = $row[$key] ?? '';
                $cells .= '<td class="'.($align === 'right' ? 'num' : '').'" style="text-align:'.$align.';'
                    .(! empty($column['bold']) ? 'font-weight:700;' : '').'">'
                    .e($this->formatValue($value, $format, (string) ($row['currency'] ?? ''))).'</td>';
            }

            $body .= '<tr>'.$cells.'</tr>';
        }

        if ($body === '') {
            $body = '<tr><td colspan="'.count($columns).'" class="muted">គ្មានទិន្នន័យ / No data</td></tr>';
        }

        $totals = $this->totalsRows($layout, $columns, $report, $moneyKey);

        return '<div class="rpd-table-wrap"><table class="rpd-table"><thead><tr>'.$head.'</tr></thead>'
            .'<tbody>'.$body.$totals.'</tbody></table></div>';
    }

    /**
     * One total row per currency under the table (USD and KHR never mixed).
     *
     * @param  array<string, mixed>  $layout
     * @param  array<int, array<string, mixed>>  $columns
     * @param  array<string, mixed>  $report
     */
    private function totalsRows(array $layout, array $columns, array $report, string $moneyKey): string
    {
        $options = (array) ($layout['options'] ?? []);

        if (empty($options['show_totals_row']) || empty($report['totals'])) {
            return '';
        }

        if ($this->columnIndex($columns, $moneyKey) === null) {
            return '';
        }

        $html = '';

        foreach ((array) $report['totals'] as $currency => $total) {
            $cells = '';
            $labelDone = false;

            foreach ($columns as $column) {
                $key = (string) $column['key'];

                if ($key === $moneyKey) {
                    $cells .= '<td class="num">'.e($this->formatValue($total, 'money', (string) $currency)).'</td>';

                    continue;
                }

                if (! $labelDone) {
                    $cells .= '<td>សរុប '.e((string) $currency).'</td>';
                    $labelDone = true;

                    continue;
                }

                $cells .= '<td></td>';
            }

            $html .= '<tr class="total">'.$cells.'</tr>';
        }

        return $html;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function renderMethodSummary(array $report): string
    {
        $byMethod = (array) ($report['by_method'] ?? []);
        $rows = '';

        foreach ($byMethod as $method => $currencies) {
            foreach ((array) $currencies as $currency => $data) {
                $rows .= '<tr><td>'.e((string) $method).'</td>'
                    .'<td style="text-align:center;">'.e((string) $currency).'</td>'
                    .'<td class="num">'.e($this->formatValue($data['count'] ?? 0, 'int', (string) $currency)).'</td>'
                    .'<td class="num">'.e($this->formatValue($data['total'] ?? 0, 'money', (string) $currency)).'</td></tr>';
            }
        }

        if ($rows === '') {
            return '';
        }

        return '<table class="rpd-table"><thead><tr>'
            .'<th style="text-align:left;">វិធីបង់ប្រាក់ / Method</th>'
            .'<th style="width:14%;text-align:center;">រូបិយប័ណ្ណ</th>'
            .'<th style="width:16%;text-align:right;">ប្រតិបត្តិការ</th>'
            .'<th style="width:20%;text-align:right;">សរុប</th>'
            .'</tr></thead><tbody>'.$rows.'</tbody></table>';
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function renderTotals(array $report): string
    {
        $totals = (array) ($report['totals'] ?? []);

        if ($totals === []) {
            return '';
        }

        $rows = '';

        foreach ($totals as $currency => $total) {
            $rows .= '<tr><td>សរុបទាំងអស់ / Grand total</td>'
                .'<td style="text-align:center;">'.e((string) $currency).'</td>'
                .'<td class="v">'.e($this->formatValue($total, 'money', (string) $currency)).' '.e((string) $currency).'</td></tr>';
        }

        $counts = (array) ($report['counts'] ?? []);
        $rows .= '<tr><td>ចំនួនប្រតិបត្តិការ / Payments</td><td></td>'
            .'<td class="v">'.e(number_format((int) ($counts['payments'] ?? 0))).'</td></tr>';
        $rows .= '<tr><td>ចំនួននិស្សិត / Students</td><td></td>'
            .'<td class="v">'.e(number_format((int) ($counts['students'] ?? 0))).'</td></tr>';

        return '<table class="rpd-summary">'.$rows.'</table>';
    }

    /**
     * Enabled columns of one group, in the stored order.
     *
     * @param  array<string, mixed>  $layout
     * @return array<int, array<string, mixed>>
     */
    private function enabledColumns(array $layout, string $group): array
    {
        $columns = (array) ($layout['columns'][$group] ?? []);

        return array_values(array_filter(
            $columns,
            fn ($column) => is_array($column) && ($column['enabled'] ?? true) !== false
        ));
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     */
    private function columnIndex(array $columns, string $key): ?int
    {
        foreach ($columns as $index => $column) {
            if ((string) ($column['key'] ?? '') === $key) {
                return (int) $index;
            }
        }

        return null;
    }

    /**
     * Column widths (design units) → percentages of the full table width.
     *
     * @param  array<int, array<string, mixed>>  $columns
     * @return array<string, float>
     */
    private function columnWidths(array $columns): array
    {
        $weights = [];
        $total = 0.0;

        foreach ($columns as $column) {
            $key = (string) ($column['key'] ?? '');
            $weight = $this->num($column['width'] ?? 16, 5, 80, 16);
            $weights[$key] = $weight;
            $total += $weight;
        }

        $total = max(1.0, $total);
        $widths = [];

        foreach ($weights as $key => $weight) {
            $widths[$key] = round($weight / $total * 100, 2);
        }

        return $widths;
    }

    private function formatValue(mixed $value, string $format, string $currency): string
    {
        $currency = strtoupper($currency);

        if ($format === 'datetime' || $format === 'date') {
            if ($value instanceof \DateTimeInterface) {
                return $value->format($format === 'date' ? 'd/m/Y' : 'd/m/Y H:i');
            }

            return (string) $value;
        }

        return match ($format) {
            'money' => number_format((float) $value, $currency === 'KHR' ? 0 : 2),
            'int' => number_format((float) $value, 0),
            default => (string) $value,
        };
    }

    /**
     * Inline style of one block (bold / italic / align / font / size / color).
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function blockStyle(array $block, array $layout): string
    {
        $style = (array) ($block['style'] ?? []);
        $css = '';

        $align = in_array($style['align'] ?? '', ReportLayoutFactory::ALIGNS, true) ? (string) $style['align'] : 'left';
        $css .= 'text-align:'.$align.';';

        $font = $style['font'] ?? null;

        if (is_string($font) && in_array($font, ReportLayoutFactory::FONTS, true)) {
            $css .= 'font-family:'.$this->fontStack($font).';';
        }

        if (isset($style['size']) && is_numeric($style['size'])) {
            $css .= 'font-size:'.$this->mm($this->num($style['size'], 6, 28, 10.0)).'pt;';
        }

        if (is_string($style['color'] ?? null) && $this->isHex($style['color'])) {
            $css .= 'color:'.$style['color'].';';
        }

        if (! empty($style['bold'])) {
            $css .= 'font-weight:700;';
        }

        if (! empty($style['italic'])) {
            $css .= 'font-style:italic;';
        }

        return $css;
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function blockGap(array $block, array $layout): float
    {
        if (isset($block['gap']) && is_numeric($block['gap'])) {
            return $this->num($block['gap'], 0, 30, 2.0);
        }

        return $this->num($layout['theme']['gap'] ?? 2.0, 0, 12, 2.0);
    }

    private function fontStack(string $key): string
    {
        return match ($key) {
            'sans' => "Arial, Helvetica, 'Kh Battambang', sans-serif",
            'serif' => "'Times New Roman', Times, 'Kh Battambang', serif",
            default => "'Kh Battambang', 'DejaVu Sans', Arial, sans-serif",
        };
    }

    private function num(mixed $value, float $min, float $max, float $fallback): float
    {
        $number = is_numeric($value) ? (float) $value : $fallback;

        return max($min, min($max, $number));
    }

    private function isHex(string $value): bool
    {
        return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $value);
    }

    private function hex(mixed $value, string $fallback): string
    {
        return is_string($value) && $this->isHex($value) ? $value : $fallback;
    }

    private function rgba(string $hex, float $alpha): string
    {
        $hex = $this->hex($hex, '#7a1424');

        $red = hexdec(substr($hex, 1, 2));
        $green = hexdec(substr($hex, 3, 2));
        $blue = hexdec(substr($hex, 5, 2));

        return 'rgba('.$red.', '.$green.', '.$blue.', '.$alpha.')';
    }

    private function mm(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }
}
