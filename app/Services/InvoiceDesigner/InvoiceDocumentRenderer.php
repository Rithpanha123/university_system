<?php

namespace App\Services\InvoiceDesigner;

use App\Models\InvoiceTemplate;

/**
 * Turns a visual Invoice Designer layout (JSON blocks) into HTML.
 *
 * The same renderer is used by:
 *   - the live preview (mode "preview": a white sheet with the margins),
 *   - the Print button / browser print (mode "print": @page size & margins),
 *   - the PDF in the next stage (Browsershot, mode "print").
 *
 * User input is never rendered as Blade/PHP: block values are escaped and
 * rich-text blocks (TinyMCE boxes) go through TemplateSanitizer first.
 */
class InvoiceDocumentRenderer
{
    public const PLACEHOLDER_PATTERN = '/\{\{\s*([a-z0-9_]+)\s*\}\}/i';

    public const SECTIONS = ['header', 'body', 'footer'];

    public function __construct(
        private readonly TemplateSanitizer $sanitizer,
        private readonly InvoiceMediaStore $media,
    ) {}

    /**
     * @param  array{placeholders?: array<string, string>, items?: array<int, array<string, mixed>>, currency?: string}  $bundle
     * @param  array{mode?: string, preview?: bool, autoprint?: bool, title?: string}  $options
     */
    public function render(InvoiceTemplate $template, array $bundle, array $options = []): string
    {
        $layout = $template->layout();
        $placeholders = (array) ($bundle['placeholders'] ?? []);
        $items = (array) ($bundle['items'] ?? []);
        $currency = strtoupper((string) ($bundle['currency'] ?? 'USD'));

        $mode = ($options['mode'] ?? 'print') === 'preview' ? 'preview' : 'print';
        $preview = (bool) ($options['preview'] ?? ($mode === 'preview'));

        $css = implode("\n", array_filter([
            $this->fontFaceCss((string) ($options['font_mode'] ?? 'link')),
            $this->baseCss($layout, $template->isRoll()),
            $this->sheetCss($template, $mode),
        ]));

        $sections = '';

        foreach (self::SECTIONS as $section) {
            $html = '';

            foreach ((array) ($layout['sections'][$section]['blocks'] ?? []) as $block) {
                if (! is_array($block) || ($block['enabled'] ?? true) === false) {
                    continue;
                }

                $html .= $this->renderBlock($block, $layout, $placeholders, $items, $currency, $preview);
            }

            $sections .= '<div class="inv-section inv-section-'.$section.'" data-section="'.$section.'">'.$html.'</div>';
        }

        $title = (string) ($options['title'] ?? ('Invoice '.($placeholders['invoice_no'] ?? '')));
        $script = ! empty($options['autoprint'])
            ? '<script>window.addEventListener("load", function () { window.print(); });</script>'
            : '';

        return '<!DOCTYPE html><html lang="km"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>'.e($title).'</title>'
            .'<style>'.$css.'</style></head>'
            .'<body><div class="inv-sheet">'.$sections.'</div>'.$script.'</body></html>';
    }

    /**
     * Single-pass placeholder replacement: a value that itself contains
     * "{{...}}" is never expanded again, and unknown tokens stay untouched.
     *
     * @param  array<string, string>  $context
     */
    public function replacePlaceholders(string $html, array $context): string
    {
        if ($html === '' || $context === []) {
            return $html;
        }

        return preg_replace_callback(
            self::PLACEHOLDER_PATTERN,
            function (array $match) use ($context): string {
                $key = strtolower($match[1]);

                return array_key_exists($key, $context) ? (string) $context[$key] : $match[0];
            },
            $html
        ) ?? $html;
    }

    /**
     * Public URL of the first Khmer font found in public/fonts.
     */
    public function khmerFontUrl(): ?string
    {
        foreach ((array) config('invoice_designer.fonts.khmer', []) as $relative) {
            $relative = ltrim((string) $relative, '/');

            if ($relative !== '' && is_file(public_path($relative))) {
                return asset($relative);
            }
        }

        return null;
    }

    /**
     * @param  string  $mode  link = public URL, embed = inline data URI (self-contained PDF), none = Dompdf
     */
    public function fontFaceCss(string $mode = 'link'): string
    {
        if ($mode === 'none') {
            return '';
        }

        $url = $mode === 'embed' ? $this->khmerFontDataUri() : $this->khmerFontUrl();

        if ($url === null) {
            return '';
        }

        // Both weights map to the same TTF so bold text stays in the Khmer face
        // (no synthetic bold / fallback to Times New Roman in the PDF).
        return "@font-face { font-family: 'Kh Battambang'; src: url('".$url."') format('truetype'); font-weight: 400; font-style: normal; }\n"
            ."@font-face { font-family: 'Kh Battambang'; src: url('".$url."') format('truetype'); font-weight: 700; font-style: normal; }";
    }

    /**
     * Inline Khmer font so the PDF document has no external dependency.
     */
    private function khmerFontDataUri(): ?string
    {
        foreach ((array) config('invoice_designer.fonts.khmer', []) as $relative) {
            $path = public_path(ltrim((string) $relative, '/'));

            if (is_file($path)) {
                $binary = @file_get_contents($path);

                if (is_string($binary) && $binary !== '') {
                    return 'data:font/ttf;base64,'.base64_encode($binary);
                }
            }
        }

        return null;
    }

    /**
     * Theme + table CSS shared by the preview, Print and the PDF.
     */
    private function baseCss(array $layout, bool $isRoll): string
    {
        $theme = (array) ($layout['theme'] ?? []);
        $font = $this->fontStack((string) ($theme['font'] ?? 'kh'));
        $size = $this->num($theme['font_size'] ?? 10.5, 6, 24, 10.5);
        $text = $this->hex($theme['text_color'] ?? '', '#1f2937');
        $accent = $this->hex($theme['accent_color'] ?? '', '#7a1424');
        $gap = $this->num($theme['gap'] ?? 2.5, 0, 12, 2.5);
        $soft = $this->rgba($accent, 0.10);
        $softBorder = $this->rgba($accent, 0.35);
        $totalsWidth = $isRoll ? '100%' : '62%';

        return <<<CSS
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; }
body { color: {$text}; font-family: {$font}; font-size: {$size}pt; line-height: 1.45; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.inv-block { margin: 0 0 {$gap}mm 0; }
.inv-kv { width: 100%; border-collapse: collapse; }
.inv-kv td { padding: 1px 6px 1px 0; vertical-align: top; }
.inv-kv td.k { width: 34%; color: #6b7280; }
.inv-items { width: 100%; border-collapse: collapse; }
.inv-items thead { display: table-header-group; }
.inv-items tfoot { display: table-footer-group; }
.inv-items tr { break-inside: avoid; page-break-inside: avoid; }
.inv-items th { background: {$soft}; color: {$accent}; border-bottom: 1px solid {$softBorder}; padding: 4px 6px; text-align: left; font-size: 0.94em; }
.inv-items td { border-bottom: 1px solid #f1f1f1; padding: 4px 6px; }
.inv-items th.num, .inv-items td.num { text-align: right; white-space: nowrap; }
.inv-totals { width: {$totalsWidth}; margin-left: auto; border-collapse: collapse; }
.inv-totals td { padding: 2px 6px; }
.inv-totals td.v { text-align: right; white-space: nowrap; font-weight: 700; }
.inv-totals tr.grand td { background: {$accent}; color: #fff; }
.inv-words { color: #374151; }
.inv-rt p { margin: 0 0 2px 0; }
.inv-rt p:last-child { margin-bottom: 0; }
.inv-sign-caption { border-top: 1px dotted #9ca3af; margin-top: 2px; padding-top: 2px; font-size: 0.85em; color: #6b7280; }
.inv-missing { border: 1px dashed #cbd5e1; color: #94a3b8; font-size: 8pt; display: flex; align-items: center; justify-content: center; width: 100%; }
.muted { color: #6b7280; }
CSS;
    }

    /**
     * The paper itself: the preview shows a white sheet with the margins as
     * padding, Print/PDF uses @page size + margins (long content breaks into
     * real pages and the table header repeats on every page).
     */
    private function sheetCss(InvoiceTemplate $template, string $mode): string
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
                .'.inv-sheet { position: relative; width: '.$w.'mm; min-height: '.$h.'mm;'
                .' padding: '.$top.'mm '.$right.'mm '.$bottom.'mm '.$left.'mm;'
                .' background: #fff; margin: 0 auto; }';
        }

        return '@page { size: '.$w.'mm '.$h.'mm; margin: '.$top.'mm '.$right.'mm '.$bottom.'mm '.$left.'mm; }'
            .'html, body { background: #fff !important; }'
            .'.inv-sheet { width: auto !important; min-height: 0 !important; padding: 0 !important;'
            .' margin: 0 !important; background: transparent !important; }';
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     * @param  array<string, string>  $ph
     * @param  array<int, array<string, mixed>>  $items
     */
    private function renderBlock(array $block, array $layout, array $ph, array $items, string $currency, bool $preview): string
    {
        $type = (string) ($block['type'] ?? '');
        $gap = $this->blockGap($block, $layout);
        $style = $this->blockStyle($block, $layout);
        $inner = '';

        switch ($type) {
            case 'bound':
                $inner = $this->renderBound($block, $layout, $ph);
                break;
            case 'text':
                $rich = $this->renderRich((string) ($block['text'] ?? ''), $ph);
                $inner = $rich === '' ? '' : '<div class="inv-rt">'.$rich.'</div>';
                break;
            case 'logo':
            case 'qr':
            case 'signature':
            case 'stamp':
                $inner = $this->renderImage($type, $type, $block, $layout, $preview);
                break;
            case 'image':
                $inner = $this->renderImage('image', (string) ($block['id'] ?? ''), $block, $layout, $preview);
                break;
            case 'line':
                $thickness = $this->num($block['thickness'] ?? 1, 1, 8, 1);
                $lineColor = $this->hex((string) ($block['style']['color'] ?? ''), $this->hex($layout['theme']['accent_color'] ?? '', '#7a1424'));

                return '<div class="inv-block inv-line" style="margin-bottom:'.$this->mm($gap).'mm;'
                    .'border-top:'.$thickness.'px solid '.$lineColor.'"></div>';
            case 'items_table':
                $inner = $this->renderItemsTable($layout, $items, $currency);
                break;
            case 'student_info':
                $inner = $this->renderStudentInfo($block, $ph);
                break;
            case 'totals':
                $inner = $this->renderTotals($block, $ph, $currency);
                break;
            case 'page_number':
                $inner = e((string) ($ph['page_number'] ?? ''));
                break;
            default:
                return '';
        }

        if ($inner === '') {
            return '';
        }

        return '<div class="inv-block inv-'.e($type).'" style="'.$style.'margin-bottom:'.$this->mm($gap).'mm;">'.$inner.'</div>';
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     * @param  array<string, string>  $ph
     */
    private function renderBound(array $block, array $layout, array $ph): string
    {
        $key = (string) ($block['key'] ?? '');

        if (! in_array($key, InvoiceLayoutFactory::BOUND_KEYS, true)) {
            return '';
        }

        if (in_array($key, InvoiceLayoutFactory::CONTEXT_KEYS, true)) {
            return (string) ($ph[$key] ?? '');
        }

        $value = (string) (((array) ($layout['fields'] ?? []))[$key] ?? '');

        if (in_array($key, InvoiceLayoutFactory::RICH_KEYS, true)) {
            $html = $this->renderRich($value, $ph);

            return $html === '' ? '' : '<div class="inv-rt">'.$html.'</div>';
        }

        return trim($value) === '' ? '' : e($value);
    }

    /**
     * @param  array<string, string>  $ph
     */
    private function renderRich(string $html, array $ph): string
    {
        $clean = $this->sanitizer->sanitize($html);

        return trim($this->replacePlaceholders($clean, $ph));
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     */
    private function renderImage(string $type, string $slot, array $block, array $layout, bool $preview): string
    {
        $defaultWidth = match ($type) {
            'logo' => 18.0,
            'qr' => 24.0,
            'signature' => 32.0,
            'stamp' => 26.0,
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
                'qr' => 'QR',
                'signature' => 'ហត្ថលេខា',
                'stamp' => 'ត្រា',
                default => 'រូបភាព',
            };

            $height = max(8.0, round($width * 0.55, 1));

            return '<div style="display:inline-block;width:'.$this->mm($width).'mm;text-align:center;vertical-align:bottom">'
                .'<div class="inv-missing" style="height:'.$this->mm($height).'mm">'.e($label).'</div>'
                .($caption !== '' ? '<div class="inv-sign-caption">'.e($caption).'</div>' : '')
                .'</div>';
        }

        return '<div style="display:inline-block;width:'.$this->mm($width).'mm;text-align:center;vertical-align:bottom">'
            .'<img src="'.$uri.'" alt="" style="width:100%;height:auto;display:block">'
            .($caption !== '' ? '<div class="inv-sign-caption">'.e($caption).'</div>' : '')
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
            .'<div class="inv-sign-caption">'.e($caption).'</div></div>';
    }

    /**
     * @param  array<string, mixed>  $layout
     * @param  array<int, array<string, mixed>>  $items
     */
    private function renderItemsTable(array $layout, array $items, string $currency): string
    {
        $columns = (array) ($layout['columns'] ?? []);
        $on = fn (string $key): bool => (bool) ($columns[$key] ?? true);

        $head = '';

        if ($on('index')) {
            $head .= '<th class="num" style="width:6%">#</th>';
        }
        if ($on('description')) {
            $head .= '<th>បរិយាយ / Description</th>';
        }
        if ($on('quantity')) {
            $head .= '<th class="num" style="width:9%">ចំនួន</th>';
        }
        if ($on('unit')) {
            $head .= '<th class="num" style="width:16%">តម្លៃរាយ</th>';
        }
        if ($on('amount')) {
            $head .= '<th class="num" style="width:16%">ទឹកប្រាក់ ('.e($currency).')</th>';
        }

        if ($head === '') {
            return '';
        }

        $colspan = max(1, count(array_filter(['index', 'description', 'quantity', 'unit', 'amount'], $on)));
        $rows = '';

        foreach ($items as $row) {
            $cells = '';

            if ($on('index')) {
                $cells .= '<td class="num">'.e((string) ($row['idx'] ?? '')).'</td>';
            }
            if ($on('description')) {
                $cells .= '<td>'.e((string) ($row['description'] ?? '')).'</td>';
            }
            if ($on('quantity')) {
                $cells .= '<td class="num">'.e((string) ($row['quantity'] ?? '')).'</td>';
            }
            if ($on('unit')) {
                $cells .= '<td class="num">'.e((string) ($row['unit'] ?? '')).'</td>';
            }
            if ($on('amount')) {
                $cells .= '<td class="num">'.e((string) ($row['amount'] ?? '')).'</td>';
            }

            $rows .= '<tr>'.$cells.'</tr>';
        }

        if ($rows === '') {
            $rows = '<tr><td colspan="'.$colspan.'" class="muted">—</td></tr>';
        }

        return '<table class="inv-items"><thead><tr>'.$head.'</tr></thead><tbody>'.$rows.'</tbody></table>';
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, string>  $ph
     */
    private function renderStudentInfo(array $block, array $ph): string
    {
        $options = (array) ($block['options'] ?? []);
        $on = fn (string $key): bool => (bool) ($options[$key] ?? true);
        $g = fn (string $key): string => (string) ($ph[$key] ?? '');

        $rows = [];

        if ($on('name')) {
            $name = $g('student_name');
            $khmer = $g('student_name_kh');

            if ($name !== '' || $khmer !== '') {
                $rows[] = [
                    'និស្សិត / Student',
                    '<b>'.($name !== '' ? $name : $khmer).'</b>'
                    .($khmer !== '' && $name !== '' ? ' <span class="muted">('.$khmer.')</span>' : ''),
                ];
            }
        }

        if ($on('code') && $g('student_code') !== '') {
            $rows[] = ['លេខកូដ / Code', '<b>'.$g('student_code').'</b>'];
        }
        if ($on('major') && $g('major') !== '') {
            $rows[] = ['ជំនាញ / Major', $g('major')];
        }
        if ($on('class') && $g('class_name') !== '') {
            $rows[] = ['ថ្នាក់ / Class', $g('class_name')];
        }
        if ($on('term') && $g('term') !== '') {
            $rows[] = ['ឆមាស / Term', $g('term')];
        }
        if ($on('year') && $g('academic_year') !== '') {
            $rows[] = ['ឆ្នាំសិក្សា / Year', $g('academic_year')];
        }

        if ($rows === []) {
            return '';
        }

        $html = '';

        foreach ($rows as $row) {
            $html .= '<tr><td class="k">'.e((string) $row[0]).'</td><td>'.$row[1].'</td></tr>';
        }

        return '<table class="inv-kv">'.$html.'</table>';
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, string>  $ph
     */
    private function renderTotals(array $block, array $ph, string $currency): string
    {
        $options = (array) ($block['options'] ?? []);
        $on = fn (string $key): bool => (bool) ($options[$key] ?? true);
        $g = fn (string $key): string => (string) ($ph[$key] ?? '');
        $cur = e($currency);

        $rows = '';

        if ($on('subtotal')) {
            $rows .= '<tr><td>សរុបរង / Subtotal</td><td class="v">'.$g('subtotal').' '.$cur.'</td></tr>';
        }
        if ($on('discount')) {
            $rows .= '<tr><td>បញ្ចុះតម្លៃ / Discount</td><td class="v">'.$g('discount').' '.$cur.'</td></tr>';
        }
        if ($on('total')) {
            $rows .= '<tr><td>ត្រូវបង់ / Total</td><td class="v">'.$g('total').' '.$cur.'</td></tr>';
        }
        if ($on('paid')) {
            $rows .= '<tr><td>បានបង់ / Paid</td><td class="v">'.$g('paid').' '.$cur.'</td></tr>';
        }
        if ($on('balance')) {
            $rows .= '<tr class="grand"><td>នៅខ្វះ / Balance</td><td class="v">'.$g('balance').' '.$cur.'</td></tr>';
        }
        if ($on('balance_usd')) {
            $rows .= '<tr><td>នៅខ្វះ (USD)</td><td class="v">'.$g('balance_usd').' USD</td></tr>';
        }
        if ($on('balance_khr')) {
            $rows .= '<tr><td>នៅខ្វះ (KHR)</td><td class="v">'.$g('balance_khr').' KHR</td></tr>';
        }

        $words = '';

        if ($on('words_kh') && $g('amount_in_words_kh') !== '') {
            $words .= '<div>ទឹកប្រាក់ជាអក្សរខ្មែរ៖ <b>'.$g('amount_in_words_kh').'</b></div>';
        }
        if ($on('words_en') && $g('amount_in_words') !== '') {
            $words .= '<div>In words: <b>'.$g('amount_in_words').'</b></div>';
        }

        $table = $rows !== '' ? '<table class="inv-totals">'.$rows.'</table>' : '';
        $wordsHtml = $words !== '' ? '<div class="inv-words" style="margin-top:2mm">'.$words.'</div>' : '';

        return $table.$wordsHtml;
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

        $align = in_array($style['align'] ?? '', ['left', 'center', 'right'], true) ? (string) $style['align'] : 'left';
        $css .= 'text-align:'.$align.';';

        $font = $style['font'] ?? null;
        if (is_string($font) && in_array($font, InvoiceLayoutFactory::FONTS, true)) {
            $css .= 'font-family:'.$this->fontStack($font).';';
        }

        if (isset($style['size']) && is_numeric($style['size'])) {
            $size = $this->num($style['size'], 6, 28, 10.5);
            $css .= 'font-size:'.$this->mm($size).'pt;';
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
            return $this->num($block['gap'], 0, 30, 2.5);
        }

        return $this->num($layout['theme']['gap'] ?? 2.5, 0, 12, 2.5);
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
