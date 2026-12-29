<?php

namespace App\Services\Reports;

use App\Models\ReportTemplate;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Cell\DateTimeCell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\HeaderFooter;
use OpenSpout\Writer\XLSX\Options\PageMargin;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Standard .xlsx export of the payment report, driven by the Admin design.
 *
 * Everything the Admin sets in the Report Designer is applied here so the file
 * looks like the Live Preview: school header, report title, period, column
 * order / label / width / colour, header row colour, borders, Khmer font.
 *
 *   - bold header row + thin borders, frozen header, auto filter
 *   - print titles (the table header repeats on every printed page)
 *   - paper A3/A4/A5/Letter/Legal, portrait/landscape, margins,
 *     fit to 1 page wide + page numbers in the footer
 *   - real number / date formats, SUM / SUMIF totals (never hard-coded)
 *   - student codes stay text so a leading 0 is kept
 *   - text cells are written as strings and a leading = + - @ is prefixed
 *     with an apostrophe, so a cell can never become a formula (injection)
 *
 * Only reads the report bundle from PaymentReportService; nothing is written
 * to the database.
 */
class PaymentReportExcel
{
    /** @param array<string, mixed> $report */
    public function export(ReportTemplate $template, array $report): string
    {
        $layout = $template->layout();
        $theme = (array) ($layout['theme'] ?? []);

        $directory = storage_path('app/private/'.trim((string) config('report_designer.exports.directory', 'exports/reports'), '/'));
        File::ensureDirectoryExists($directory);

        $path = $directory.'/'.$this->fileName($report).'.xlsx';

        $writer = new Writer($this->options($template, $layout, $report));
        $writer->setCreator((string) (((array) ($layout['fields'] ?? []))['school_name'] ?? 'Report'));
        $writer->openToFile($path);

        $this->writeMainSheet($writer, $layout, $report, $theme);

        if (! empty($report['by_method'])) {
            $writer->addNewSheetAndMakeItCurrent();
            $this->writeMethodSheet($writer, $layout, $report, $theme);
        }

        if (($report['mode'] ?? 'summary') === 'summary' && ! empty($report['rows'])) {
            $writer->addNewSheetAndMakeItCurrent();
            $this->writeTransactionsSheet($writer, $layout, $report, $theme);
        }

        $writer->close();

        $this->escapeHeaderFooterCodes($path);

        return $path;
    }

    /**
     * Excel header / footer codes (&L &C &R &P &N ...) are written verbatim
     * by the XLSX writer, which leaves bare "&" in the XML. They are escaped
     * here so the workbook stays valid XML; Excel decodes "&amp;P" back to the
     * page-number code.
     */
    private function escapeHeaderFooterCodes(string $path): void
    {
        $zip = new \ZipArchive;

        if ($zip->open($path) !== true) {
            return;
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if (! is_string($name) || preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name) !== 1) {
                continue;
            }

            $xml = (string) $zip->getFromName($name);

            $fixed = preg_replace_callback(
                '#<(oddHeader|oddFooter|evenHeader|evenFooter)>(.*?)</\1>#s',
                fn (array $match): string => '<'.$match[1].'>'
                    .(preg_replace('/&(?!(?:amp|lt|gt|quot|apos);)/', '&amp;', $match[2]) ?? $match[2])
                    .'</'.$match[1].'>',
                $xml
            );

            if (is_string($fixed) && $fixed !== $xml) {
                $zip->addFromString($name, $fixed);
            }
        }

        $zip->close();
    }

    /**
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     */
    private function options(ReportTemplate $template, array $layout, array $report): Options
    {
        $options = new Options;

        $defaultStyle = new Style;
        $defaultStyle->setFontName($this->fontName());
        $defaultStyle->setFontSize(10);
        $options->DEFAULT_ROW_STYLE = $defaultStyle;

        $options->setPageSetup(new PageSetup(
            pageOrientation: $template->orientation === 'landscape'
                ? PageOrientation::LANDSCAPE
                : PageOrientation::PORTRAIT,
            paperSize: $this->paperSize((string) $template->paper_size),
            // Fit to 1 page wide, as many pages tall as needed.
            fitToHeight: 0,
            fitToWidth: 1,
        ));

        $options->setPageMargin(new PageMargin(
            top: $this->mmToInch((float) $template->margin_top),
            right: $this->mmToInch((float) $template->margin_right),
            bottom: $this->mmToInch((float) $template->margin_bottom),
            left: $this->mmToInch((float) $template->margin_left),
            header: 0.3,
            footer: 0.3,
        ));

        $fields = (array) ($layout['fields'] ?? []);

        $options->setHeaderFooter(new HeaderFooter(
            oddHeader: $this->hf((string) ($fields['school_name'] ?? '')).'&R'.$this->hf((string) ($fields['document_title'] ?? '')),
            oddFooter: '&L'.$this->hf((string) ($report['label'] ?? ''))
                .'&CPage &P / &N'
                .'&R'.$this->hf(now()->format('d/m/Y H:i')),
        ));

        return $options;
    }

    private function paperSize(string $paperSize): ?PaperSize
    {
        return match (strtolower($paperSize)) {
            'a3' => PaperSize::A3,
            'a4' => PaperSize::A4,
            'a5' => PaperSize::A5,
            'letter' => PaperSize::Letter,
            'legal' => PaperSize::Legal,
            default => null,
        };
    }

    private function mmToInch(float $mm): float
    {
        return round(max(0.0, $mm) / 25.4, 3);
    }

    /**
     * Excel header / footer text: "&" must be doubled to stay literal.
     */
    private function hf(string $text): string
    {
        return str_replace('&', '&&', $this->safeText($text));
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function fileName(array $report): string
    {
        $period = (string) ($report['period'] ?? 'report');
        $prefix = $period === 'card_fee' ? 'card-fee-report' : 'payment-report';

        $from = $report['from'] instanceof Carbon ? $report['from'] : now();
        $to = $report['to'] instanceof Carbon ? $report['to'] : $from;

        $suffix = $from->isSameDay($to) ? $from->format('Ymd') : $from->format('Ymd').'-'.$to->format('Ymd');

        return $prefix.'-'.$period.'-'.$suffix.'-'.now()->format('His');
    }

    private function fontName(): string
    {
        return (string) config('report_designer.fonts.excel', 'Kh Battambang');
    }

    /**
     * Sheet 1: the report exactly like the preview (daily = transactions,
     * monthly / yearly = summary rows), with the school header above the table.
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $theme
     */
    private function writeMainSheet(Writer $writer, array $layout, array $report, array $theme): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('របាយការណ៍');

        $mode = (string) ($report['mode'] ?? 'summary');
        $group = match ($mode) {
            'transactions' => 'transactions',
            'card_fee' => 'card_fee',
            default => 'summary',
        };
        $columns = $this->enabledColumns($layout, $group);
        $rows = in_array($mode, ['transactions', 'card_fee'], true)
            ? (array) ($report['rows'] ?? [])
            : (array) ($report['summary_rows'] ?? []);
        $moneyKey = in_array($mode, ['transactions', 'card_fee'], true) ? 'amount' : 'total';

        $lastCol = max(0, count($columns) - 1);
        $this->sheetColumns = $columns;
        $rowNo = 1;

        // ---- Logo: a real picture anchored above the header text (like the preview) ----
        $logoRows = $this->writeLogo($writer, $layout, $theme, $columns);
        $rowNo += $logoRows;

        // ---- Header blocks: school name, address, title, period, printed at ----
        foreach ((array) ($layout['sections']['header']['blocks'] ?? []) as $block) {
            if (! is_array($block) || ($block['enabled'] ?? true) === false) {
                continue;
            }

            if ((string) ($block['type'] ?? '') !== 'bound') {
                continue; // logo / lines: pictures are preview / print only
            }

            $text = $this->headerText($block, $layout, $report);

            if ($text === '') {
                continue;
            }

            $style = $this->blockStyle($block, $theme);
            $writer->addRow(new Row([new StringCell($text, $style)], $style));

            if ($lastCol > 0) {
                $writer->getOptions()->mergeCells(0, $rowNo, $lastCol, $rowNo, 0);
            }

            $rowNo++;
        }

        // Spacer between the header and the body.
        $writer->addRow(new Row([]));
        $rowNo++;

        // ---- Body blocks, in the order the Admin set: table, totals, by-method,
        // text and lines (so the sheet matches the Live Preview). ----
        $headerRow = 0;
        $lastDataRow = 0;

        foreach ((array) ($layout['sections']['body']['blocks'] ?? []) as $block) {
            if (! is_array($block) || ($block['enabled'] ?? true) === false) {
                continue;
            }

            switch ((string) ($block['type'] ?? '')) {
                case 'table':
                    [$headerRow, $lastDataRow, $rowNo] = $this->writeTableBlock(
                        $writer, $columns, $group, $rows, $report, $moneyKey, $theme, $rowNo
                    );
                    break;

                case 'totals':
                    $rowNo = $this->writeTotalsBlock($writer, $layout, $report, $theme, $rowNo);
                    break;

                case 'method_summary':
                    $rowNo = $this->writeMethodSummaryBlock($writer, $report, $theme, $rowNo);
                    break;

                case 'text':
                    $rowNo = $this->writeTextBlock($writer, $block, $layout, $report, $theme, $rowNo, $lastCol);
                    break;

                case 'line':
                    $rowNo = $this->writeLineBlock($writer, $block, $theme, $rowNo, $lastCol);
                    break;
            }
        }

        // ---- Footer blocks: prepared / checked / approved, signature, stamp, note ----
        $rowNo = $this->writeFooter($writer, $layout, $theme, $rowNo, $lastCol);

        if ($headerRow > 0) {
            $this->finishSheet($writer, $headerRow, max($headerRow, $lastDataRow), $columns);
        }
    }

    /**
     * The report table: header row + data rows + one SUMIF row per currency.
     *
     * @param  array<int, array<string, mixed>>  $columns
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $theme
     * @return array{0: int, 1: int, 2: int} [header row, last data row, next row]
     */
    private function writeTableBlock(Writer $writer, array $columns, string $group, array $rows, array $report, string $moneyKey, array $theme, int $rowNo): array
    {
        $headerRow = $rowNo;

        $writer->addRow($this->tableHeaderRow($columns, $theme));
        $rowNo++;

        $maxRows = max(10, (int) config('report_designer.limits.max_rows', 6000));
        $written = 0;

        foreach ($rows as $row) {
            if ($written >= $maxRows) {
                $writer->addRow(new Row([new StringCell(
                    '… បានកាត់ចេញ '.number_format(count($rows) - $maxRows).' បន្ទាប់ (rows cut — filter a shorter period)',
                    $this->textStyle($theme, 8.5, 'left')
                )]));
                $rowNo++;

                break;
            }

            $writer->addRow($this->dataRow($columns, $group, $row, $theme));
            $rowNo++;
            $written++;
        }

        $lastDataRow = max($headerRow, $rowNo - 1);

        // Totals per currency, always as a real SUMIF formula.
        foreach ($this->totalsRows($columns, $report, $moneyKey, $headerRow, $lastDataRow, $theme) as $row) {
            $writer->addRow($row);
            $rowNo++;
        }

        return [$headerRow, $lastDataRow, $rowNo];
    }

    /**
     * Floating logo above the header text: the picture is embedded into the
     * xlsx afterwards (embedImages) and the reserved empty rows keep its place
     * so the sheet looks like the preview.
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $theme
     * @param  array<int, array<string, mixed>>  $columns
     * @return int rows reserved for the picture
     */
    private function writeLogo(Writer $writer, array $layout, array $theme, array $columns): int
    {
        $block = null;

        foreach ((array) ($layout['sections']['header']['blocks'] ?? []) as $candidate) {
            if (is_array($candidate) && ($candidate['type'] ?? '') === 'logo' && ($candidate['enabled'] ?? true) !== false) {
                $block = $candidate;

                break;
            }
        }

        if ($block === null) {
            return 0;
        }

        $fileId = (string) (((array) ($layout['uploads'] ?? []))['logo'] ?? '');
        $image = $this->imageGeometry($fileId, (float) ($block['width_mm'] ?? 16));

        if ($image === null) {
            return 0;
        }

        $rows = max(1, (int) ceil($image['height_px'] / 17) + 1);

        for ($i = 0; $i < $rows; $i++) {
            $writer->addRow(new Row([]));
        }

        $totalPx = $this->sheetWidthPx($columns);
        $align = (string) ($block['style']['align'] ?? 'center');
        $offsetPx = $align === 'left' ? 0.0 : max(0.0, ($totalPx - $image['width_px']) / 2);

        $this->images[] = [
            'file' => $image['file'],
            'ext' => $image['ext'],
            'row' => 0,
            'col' => 0,
            'col_off_emu' => (int) round($offsetPx * 9525),
            'width_emu' => (int) round($image['width_px'] * 9525),
            'height_emu' => (int) round($image['height_px'] * 9525),
            'name' => 'Logo',
        ];

        return $rows;
    }

    /**
     * @return array{file: string, ext: string, width_px: float, height_px: float}|null
     */
    private function imageGeometry(string $fileId, float $widthMm): ?array
    {
        $path = $this->media->path($fileId);

        if ($path === null) {
            return null;
        }

        $info = @getimagesize($path);

        if (! is_array($info) || empty($info[0]) || empty($info[1])) {
            return null;
        }

        $ext = match ((int) ($info[2] ?? 0)) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpg',
            default => null,
        };

        // Excel embeds PNG / JPEG reliably — anything else stays in Preview/Print.
        if ($ext === null) {
            return null;
        }

        $widthPx = max(8.0, $widthMm * 96 / 25.4);
        $heightPx = $widthPx * ((float) $info[1] / (float) $info[0]);

        return ['file' => $path, 'ext' => $ext, 'width_px' => $widthPx, 'height_px' => $heightPx];
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     */
    private function sheetWidthPx(array $columns): float
    {
        $total = 0.0;

        foreach ($columns as $column) {
            $total += $this->num($column['width'] ?? 16, 5, 80, 16) * 7 + 5;
        }

        return max(50.0, $total);
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     */
    private function headerText(array $block, array $layout, array $report): string
    {
        $key = (string) ($block['key'] ?? '');

        return match ($key) {
            'period_label' => (string) ($report['label'] ?? ''),
            'printed_at' => 'បោះពុម្ព៖ '.now()->format('d/m/Y H:i'),
            default => (string) (((array) ($layout['fields'] ?? []))[$key] ?? ''),
        };
    }

    /**
     * Totals per payment method, USD and KHR on separate lines.
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $theme
     */
    private function writeMethodSheet(Writer $writer, array $layout, array $report, array $theme): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('សរុបតាមវិធីបង់ប្រាក់');
        $index = $sheet->getIndex();

        $rowNo = 1;

        $titleStyle = $this->textStyle($theme, 12, 'left', true, $this->accent($theme));
        $writer->addRow(new Row([new StringCell('សរុបតាមវិធីបង់ប្រាក់ / Totals by payment method', $titleStyle)], $titleStyle));
        $writer->getOptions()->mergeCells(0, $rowNo, 3, $rowNo, $index);
        $rowNo++;

        $periodStyle = $this->textStyle($theme, 9, 'left');
        $writer->addRow(new Row([new StringCell($this->safeText((string) ($report['label'] ?? '')), $periodStyle)], $periodStyle));
        $writer->getOptions()->mergeCells(0, $rowNo, 3, $rowNo, $index);
        $rowNo++;

        $writer->addRow(new Row([]));
        $rowNo++;

        $headerRow = $rowNo;
        $writer->addRow(new Row([
            new StringCell('វិធីបង់ប្រាក់', $this->headerStyle($theme, 'left')),
            new StringCell('រូបិយប័ណ្ណ', $this->headerStyle($theme, 'center')),
            new StringCell('ប្រតិបត្តិការ', $this->headerStyle($theme, 'right')),
            new StringCell('សរុប', $this->headerStyle($theme, 'right')),
        ], $this->headerStyle($theme, 'left')));
        $rowNo++;

        $firstDataRow = $rowNo;
        $formats = (array) config('report_designer.formats', []);

        foreach ((array) ($report['by_method'] ?? []) as $method => $currencies) {
            foreach ((array) $currencies as $currency => $data) {
                $currency = strtoupper((string) $currency);

                $writer->addRow(new Row([
                    new StringCell($this->safeText((string) $method), $this->textStyle($theme, 9.5, 'left')),
                    new StringCell($currency, $this->textStyle($theme, 9.5, 'center')),
                    new NumericCell((int) ($data['count'] ?? 0), $this->textStyle($theme, 9.5, 'right')->setFormat((string) ($formats['int'] ?? '#,##0'))),
                    new NumericCell((float) ($data['total'] ?? 0), $this->textStyle($theme, 9.5, 'right')
                        ->setFormat($currency === 'KHR' ? (string) ($formats['khr'] ?? '#,##0') : (string) ($formats['usd'] ?? '#,##0.00'))),
                ]));
                $rowNo++;
            }
        }

        $lastDataRow = max($firstDataRow, $rowNo - 1);

        // Totals per currency as SUMIF formulas over this sheet.
        foreach ((array) ($report['totals'] ?? []) as $currency => $total) {
            $currency = strtoupper((string) $currency);
            $quoted = '"'.$currency.'"';

            $countFormula = '=SUMIF($B$'.$firstDataRow.':$B$'.$lastDataRow.','.$quoted.',$C$'.$firstDataRow.':$C$'.$lastDataRow.')';
            $totalFormula = '=SUMIF($B$'.$firstDataRow.':$B$'.$lastDataRow.','.$quoted.',$D$'.$firstDataRow.':$D$'.$lastDataRow.')';

            $writer->addRow(new Row([
                new StringCell('សរុប '.$currency, $this->textStyle($theme, 9.5, 'left', true)),
                new StringCell($currency, $this->textStyle($theme, 9.5, 'center', true)),
                new FormulaCell($countFormula, $this->textStyle($theme, 9.5, 'right', true)->setFormat((string) ($formats['int'] ?? '#,##0')), 0),
                new FormulaCell($totalFormula, $this->textStyle($theme, 9.5, 'right', true)
                    ->setFormat($currency === 'KHR' ? (string) ($formats['khr'] ?? '#,##0') : (string) ($formats['usd'] ?? '#,##0.00')), (float) $total),
            ]));
        }

        $this->finishSheet($writer, $headerRow, $lastDataRow, [['width' => 30], ['width' => 12], ['width' => 14], ['width' => 18]]);
    }

    /**
     * Every transaction of the range: monthly / yearly exports get this detail
     * sheet next to the summary.
     *
     * @param  array<string, mixed>  $layout
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $theme
     */
    private function writeTransactionsSheet(Writer $writer, array $layout, array $report, array $theme): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('ប្រតិបត្តិការ');
        $index = $sheet->getIndex();

        $columns = $this->enabledColumns($layout, 'transactions');
        $lastCol = max(0, count($columns) - 1);

        $rowNo = 1;

        $titleStyle = $this->textStyle($theme, 12, 'left', true, $this->accent($theme));
        $writer->addRow(new Row([new StringCell('ប្រតិបត្តិការបង់ប្រាក់ / Payments detail', $titleStyle)], $titleStyle));
        $writer->getOptions()->mergeCells(0, $rowNo, $lastCol, $rowNo, $index);
        $rowNo++;

        $periodStyle = $this->textStyle($theme, 9, 'left');
        $writer->addRow(new Row([new StringCell($this->safeText((string) ($report['range_label'] ?? '')), $periodStyle)], $periodStyle));
        $writer->getOptions()->mergeCells(0, $rowNo, $lastCol, $rowNo, $index);
        $rowNo++;

        $writer->addRow(new Row([]));
        $rowNo++;

        $headerRow = $rowNo;
        $writer->addRow($this->tableHeaderRow($columns, $theme));
        $rowNo++;

        $maxRows = max(10, (int) config('report_designer.limits.max_rows', 6000));
        $written = 0;

        foreach ((array) ($report['rows'] ?? []) as $row) {
            if ($written >= $maxRows) {
                break;
            }

            $writer->addRow($this->dataRow($columns, 'transactions', $row, $theme));
            $rowNo++;
            $written++;
        }

        $lastDataRow = max($headerRow, $rowNo - 1);

        foreach ($this->totalsRows($columns, $report, 'amount', $headerRow, $lastDataRow, $theme) as $row) {
            $writer->addRow($row);
            $rowNo++;
        }

        $this->finishSheet($writer, $headerRow, $lastDataRow, $columns);
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     * @param  array<string, mixed>  $theme
     */
    private function tableHeaderRow(array $columns, array $theme): Row
    {
        $cells = [];

        foreach ($columns as $column) {
            $align = (string) ($column['align'] ?? 'left');
            $cells[] = new StringCell(
                $this->safeText((string) ($column['label'] ?? '')),
                $this->headerStyle($theme, $align)
            );
        }

        return new Row($cells);
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     * @param  array<string, mixed>  $row
     * @param  array<string, mixed>  $theme
     */
    private function dataRow(array $columns, string $group, array $row, array $theme): Row
    {
        $meta = (array) config('report_designer.columns.'.$group, []);
        $formats = (array) config('report_designer.formats', []);
        $size = $this->fontSize($theme);
        $cells = [];

        foreach ($columns as $column) {
            $key = (string) ($column['key'] ?? '');
            $align = (string) ($column['align'] ?? 'left');
            $format = (string) ($meta[$key]['format'] ?? 'text');
            $value = $row[$key] ?? '';
            $currency = strtoupper((string) ($row['currency'] ?? ''));
            $bold = ! empty($column['bold']);

            $style = $this->cellStyle($theme, $size, $align, $bold, null, true);

            if ($format === 'money') {
                $code = $currency === 'KHR' ? (string) ($formats['khr'] ?? '#,##0') : (string) ($formats['usd'] ?? '#,##0.00');
                $cells[] = new NumericCell((float) $value, $style->setFormat($code));

                continue;
            }

            if ($format === 'int') {
                $cells[] = new NumericCell((int) $value, $style->setFormat((string) ($formats['int'] ?? '#,##0')));

                continue;
            }

            if (($format === 'datetime' || $format === 'date') && $value instanceof \DateTimeInterface) {
                $code = $format === 'date'
                    ? (string) ($formats['date'] ?? 'dd/mm/yyyy')
                    : (string) ($formats['datetime'] ?? 'dd/mm/yyyy hh:mm');
                $cells[] = new DateTimeCell($value, $style->setFormat($code));

                continue;
            }

            // Everything else is written as a real string cell (never a formula)
            // with the "@" text format so codes keep their leading zeros.
            $cells[] = new StringCell(
                $this->safeText((string) $value),
                $style->setFormat((string) ($formats['text'] ?? '@'))
            );
        }

        return new Row($cells);
    }


    /**
     * One total row per currency, always a real SUM / SUMIF formula so the
     * total updates when the cashier filters the sheet.
     *
     * @param  array<int, array<string, mixed>>  $columns
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $theme
     * @return array<int, Row>
     */
    private function totalsRows(array $columns, array $report, string $moneyKey, int $headerRow, int $lastDataRow, array $theme): array
    {
        $totals = (array) ($report['totals'] ?? []);
        $moneyIndex = $this->columnKeyIndex($columns, $moneyKey);

        if ($totals === [] || $moneyIndex === null || $lastDataRow <= $headerRow) {
            return [];
        }

        $first = $headerRow + 1;
        $last = $lastDataRow;
        $moneyCol = $this->columnLetter($moneyIndex);
        $currencyIndex = $this->columnKeyIndex($columns, 'currency');
        $currencyCol = $currencyIndex !== null ? $this->columnLetter($currencyIndex) : null;

        $formats = (array) config('report_designer.formats', []);
        $size = $this->fontSize($theme);
        $rows = [];

        foreach ($totals as $currency => $total) {
            $currency = strtoupper((string) $currency);
            $code = $currency === 'KHR' ? (string) ($formats['khr'] ?? '#,##0') : (string) ($formats['usd'] ?? '#,##0.00');
            $style = $this->cellStyle($theme, $size, 'right', true, $this->accent($theme), true);

            $cells = [];
            $labelDone = false;

            foreach ($columns as $column) {
                $key = (string) ($column['key'] ?? '');

                if ($key === $moneyKey) {
                    // SUMIF by currency keeps USD and KHR apart; a sheet with a
                    // single currency (or no currency column) uses a plain SUM.
                    if ($currencyCol !== null) {
                        $formula = '=SUMIF($'.$currencyCol.'$'.$first.':$'.$currencyCol.'$'.$last.',"'.$currency.'",$'.$moneyCol.'$'.$first.':$'.$moneyCol.'$'.$last.')';
                        $cells[] = new FormulaCell($formula, $style->setFormat($code), (float) $total);
                    } elseif (count($totals) === 1) {
                        $formula = '=SUM($'.$moneyCol.'$'.$first.':$'.$moneyCol.'$'.$last.')';
                        $cells[] = new FormulaCell($formula, $style->setFormat($code), (float) $total);
                    } else {
                        $cells[] = new NumericCell((float) $total, $this->cellStyle($theme, $size, 'right', true, $this->accent($theme), true)->setFormat($code));
                    }

                    continue;
                }

                if (! $labelDone) {
                    $cells[] = new StringCell('សរុប '.$currency, $this->cellStyle($theme, $size, 'left', true, $this->accent($theme), true));
                    $labelDone = true;

                    continue;
                }

                $cells[] = new EmptyCell(null, $this->cellStyle($theme, $size, 'left', true, null, true));
            }

            $rows[] = new Row($cells);
        }

        return $rows;
    }

    /**
     * Freeze the header, add the auto filter, repeat the table header on every
     * printed page and apply the column widths from the design.
     *
     * @param  array<int, array<string, mixed>>  $columns
     */
    private function finishSheet(Writer $writer, int $headerRow, int $lastDataRow, array $columns): void
    {
        $sheet = $writer->getCurrentSheet();
        $lastCol = max(0, count($columns) - 1);

        // Freezing "headerRow + 1" keeps every row above the table plus the
        // table header itself visible while scrolling.
        $sheet->setSheetView((new SheetView)->setFreezeRow(max(2, $headerRow + 1)));

        if ($lastDataRow > $headerRow) {
            $sheet->setAutoFilter(new AutoFilter(0, $headerRow, $lastCol, $lastDataRow));
        }

        $sheet->setPrintTitleRows('$1:$'.$headerRow);

        foreach ($columns as $index => $column) {
            $sheet->setColumnWidth($this->num($column['width'] ?? 16, 5, 80, 16), $index + 1);
        }
    }

    /**
     * @param  array<string, mixed>  $layout
     * @return array<int, array<string, mixed>>
     */
    private function enabledColumns(array $layout, string $group): array
    {
        $columns = (array) ($layout['columns'][$group] ?? []);
        $columns = array_values(array_filter(
            $columns,
            fn ($column) => is_array($column) && ($column['enabled'] ?? true) !== false
        ));

        if ($columns === []) {
            $columns = (array) app(\App\Services\ReportDesigner\ReportLayoutFactory::class)->defaultColumns($group);
        }

        return $columns;
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     */
    private function columnKeyIndex(array $columns, string $key): ?int
    {
        foreach ($columns as $index => $column) {
            if ((string) ($column['key'] ?? '') === $key) {
                return (int) $index;
            }
        }

        return null;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $index = (int) (($index - $mod) / 26);
        }

        return $letter;
    }


    /**
     * Header cell style from the design: bold, header background / text colour,
     * thin border and the Khmer font.
     *
     * @param  array<string, mixed>  $theme
     */
    private function headerStyle(array $theme, string $align): Style
    {
        $style = new Style;
        $style->setFontName($this->fontName());
        $style->setFontSize($this->fontSize($theme));
        $style->setFontBold();
        $style->setFontColor('FF'.ltrim($this->hex($theme['header_color'] ?? '', '#ffffff'), '#'));
        $style->setBackgroundColor('FF'.ltrim($this->hex($theme['header_bg'] ?? '', '#7a1424'), '#'));
        $style->setCellAlignment($this->align($align));
        $style->setCellVerticalAlignment(CellVerticalAlignment::CENTER);
        $style->setShouldWrapText();

        if (! empty($theme['border'])) {
            $style->setBorder($this->thinBorder());
        }

        return $style;
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    private function cellStyle(array $theme, float $size, string $align, bool $bold = false, ?string $color = null, bool $bordered = false): Style
    {
        $style = new Style;
        $style->setFontName($this->fontName());
        $style->setFontSize(max(6, (int) round($size)));
        $style->setCellAlignment($this->align($align));
        $style->setCellVerticalAlignment(CellVerticalAlignment::CENTER);

        if ($bold) {
            $style->setFontBold();
        }

        if ($color !== null) {
            $style->setFontColor('FF'.ltrim($color, '#'));
        }

        if ($bordered && ! empty($theme['border'])) {
            $style->setBorder($this->thinBorder());
        }

        return $style;
    }

    /**
     * Style of a header block (school name, title, period ...) from the design.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $theme
     */
    private function blockStyle(array $block, array $theme): Style
    {
        $style = (array) ($block['style'] ?? []);
        $size = isset($style['size']) && is_numeric($style['size']) ? (float) $style['size'] : $this->fontSize($theme);
        $align = in_array($style['align'] ?? null, ['left', 'center', 'right'], true) ? (string) $style['align'] : 'left';
        $color = is_string($style['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $style['color']) ? $style['color'] : null;

        $out = $this->cellStyle($theme, $size, $align, ! empty($style['bold']), $color, false);

        if (! empty($style['italic'])) {
            $out->setFontItalic();
        }

        return $out;
    }

    /**
     * Text cell style (short name rows, notes, cut-off notice).
     *
     * @param  array<string, mixed>  $theme
     */
    private function textStyle(array $theme, float $size, string $align, bool $bold = false, ?string $color = null): Style
    {
        return $this->cellStyle($theme, $size, $align, $bold, $color, false);
    }

    private function thinBorder(): Border
    {
        $part = static fn (string $name): BorderPart => new BorderPart($name, 'FFD1D5DB', Border::WIDTH_THIN, Border::STYLE_SOLID);

        return new Border(
            $part(Border::LEFT),
            $part(Border::RIGHT),
            $part(Border::TOP),
            $part(Border::BOTTOM)
        );
    }

    private function align(string $align): string
    {
        return match ($align) {
            'center' => CellAlignment::CENTER,
            'right' => CellAlignment::RIGHT,
            default => CellAlignment::LEFT,
        };
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    private function fontSize(array $theme): float
    {
        return $this->num($theme['font_size'] ?? 9.5, 6, 24, 9.5);
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    private function accent(array $theme): string
    {
        return $this->hex($theme['accent_color'] ?? '', '#7a1424');
    }

    private function num(mixed $value, float $min, float $max, float $fallback): float
    {
        $number = is_numeric($value) ? (float) $value : $fallback;

        return max($min, min($max, $number));
    }

    private function hex(mixed $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $fallback;
    }

    /**
     * Formula injection guard + control characters. A text cell may never
     * start with = + - @ (or a tab / CR), so a value like "=HYPERLINK(...)"
     * typed into a student name or a remark is stored as plain text.
     */
    private function safeText(string $text): string
    {
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text);
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        if (in_array($text[0], ['=', '+', '-', '@'], true)) {
            $text = "'".$text;
        }

        return mb_substr($text, 0, 32767);
    }
}

