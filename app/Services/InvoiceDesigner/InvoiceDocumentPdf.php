<?php

namespace App\Services\InvoiceDesigner;

use App\Models\InvoiceTemplate;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;

/**
 * Turns the visual Invoice Designer template into a PDF.
 *
 * Primary engine: headless Chrome / Edge (the very same HTML as the Print
 * button and the Preview — CSS @page size/margins, Khmer font, images and the
 * repeating table header are all honoured). When no browser is installed the
 * document is rendered with Dompdf so Telegram delivery still works.
 */
class InvoiceDocumentPdf
{
    public function __construct(private readonly InvoiceDocumentRenderer $renderer) {}

    /**
     * Standalone HTML for the PDF (Khmer font inlined → no external request).
     *
     * @param  array<string, mixed>  $bundle
     * @param  array<string, mixed>  $options
     */
    public function html(InvoiceTemplate $template, array $bundle, bool $embedFont = true, array $options = []): string
    {
        return $this->renderer->render($template, $bundle, array_merge([
            'mode' => 'print',
            'font_mode' => $embedFont ? 'embed' : 'link',
        ], $options));
    }

    /**
     * @param  array<string, mixed>  $bundle
     */
    public function generatePdf(InvoiceTemplate $template, array $bundle, string $outputPath): string
    {
        $chrome = $this->chromePath();

        if ($chrome !== null) {
            $this->withChrome($chrome, $this->html($template, $bundle, true), $outputPath);

            return $outputPath;
        }

        if ((bool) config('invoice_designer.pdf.dompdf_fallback', true)) {
            $this->withDompdf($template, $bundle, $outputPath);

            return $outputPath;
        }

        throw new RuntimeException('PDF engine unavailable: install Google Chrome/Chromium or set INVOICE_PDF_CHROME.');
    }

    public function chromePath(): ?string
    {
        $candidates = [];

        $configured = trim((string) config('invoice_designer.pdf.chrome', ''));

        if ($configured !== '') {
            $candidates[] = $configured;
        }

        $candidates = array_merge($candidates, (array) config('invoice_designer.pdf.chrome_candidates', []));

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        // PATH lookup (Linux servers usually install chromium as a binary).
        foreach (['google-chrome', 'google-chrome-stable', 'chromium', 'chromium-browser', 'chrome'] as $binary) {
            try {
                $result = Process::timeout(5)->run([PHP_OS_FAMILY === 'Windows' ? 'where' : 'which', $binary]);

                if ($result->successful()) {
                    $line = trim((string) strtok(trim($result->output()), "\r\n"));

                    if ($line !== '' && is_file($line)) {
                        return $line;
                    }
                }
            } catch (Throwable) {
                // ignore and try the next binary
            }
        }

        return null;
    }

    private function withChrome(string $chrome, string $html, string $outputPath): void
    {
        $tempDir = storage_path('app/temp/invoice-pdf');
        File::ensureDirectoryExists($tempDir);

        $base = 'doc-'.bin2hex(random_bytes(6));
        $htmlPath = $tempDir.DIRECTORY_SEPARATOR.$base.'.html';
        $pdfPath = $tempDir.DIRECTORY_SEPARATOR.$base.'.pdf';
        $profileDir = $tempDir.DIRECTORY_SEPARATOR.$base.'-profile';

        File::put($htmlPath, $html);

        try {
            $result = Process::timeout((int) config('invoice_designer.pdf.timeout', 90))->run([
                $chrome,
                '--headless=new',
                '--disable-gpu',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--disable-extensions',
                '--hide-scrollbars',
                '--no-pdf-header-footer',
                '--user-data-dir='.$profileDir,
                '--print-to-pdf='.$pdfPath,
                $this->fileUri($htmlPath),
            ]);

            if (! is_file($pdfPath) || filesize($pdfPath) < 100) {
                $error = mb_substr(trim($result->errorOutput().' '.$result->output()), 0, 400);

                throw new RuntimeException('Chrome did not produce a PDF (exit '.$result->exitCode().'): '.$error);
            }

            File::ensureDirectoryExists(dirname($outputPath));
            File::copy($pdfPath, $outputPath);
        } finally {
            @unlink($htmlPath);
            @unlink($pdfPath);
            File::deleteDirectory($profileDir);
        }
    }

    /**
     * @param  array<string, mixed>  $bundle
     */
    private function withDompdf(InvoiceTemplate $template, array $bundle, string $outputPath): void
    {
        $html = $this->renderer->render($template, $bundle, [
            'mode' => 'print',
            'font_mode' => 'none',
        ]);

        $options = new Options;
        $options->setChroot(base_path());
        $options->setIsRemoteEnabled(false);
        $options->setIsHtml5ParserEnabled(true);
        $options->setDefaultFont('DejaVu Sans');

        $dompdf = new Dompdf($options);
        $this->registerKhmerFont($dompdf, $options);
        $dompdf->loadHtml($html, 'UTF-8');

        [$widthMm, $heightMm] = $template->paperDimensions();
        $dompdf->setPaper([0, 0, $widthMm * 72 / 25.4, $heightMm * 72 / 25.4], 'portrait');

        $dompdf->render();

        File::ensureDirectoryExists(dirname($outputPath));
        File::put($outputPath, $dompdf->output());
    }

    private function registerKhmerFont(Dompdf $dompdf, Options $options): void
    {
        $fontDir = storage_path('fonts');
        File::ensureDirectoryExists($fontDir);

        $options->setFontDir($fontDir);
        $options->setFontCache($fontDir);
        $options->setAllowedProtocols([
            '' => [],
            'data://' => [],
            'file://' => [],
            'http://' => [],
            'https://' => [],
        ]);

        $font = public_path('fonts/Kh-Battambang.ttf');

        if (! is_file($font)) {
            return;
        }

        foreach (['normal', 'bold'] as $weight) {
            try {
                $dompdf->getFontMetrics()->registerFont([
                    'family' => 'Kh Battambang',
                    'weight' => $weight,
                    'style' => 'normal',
                ], $font);
            } catch (Throwable) {
                // keep the default font when registration fails
            }
        }
    }

    private function fileUri(string $path): string
    {
        $path = str_replace('\\', '/', $path);

        if (preg_match('#^([A-Za-z]:)(/.*)$#', $path, $match)) {
            $encoded = $match[1].implode('/', array_map('rawurlencode', explode('/', $match[2])));

            return 'file:///'.$encoded;
        }

        return 'file://'.implode('/', array_map('rawurlencode', explode('/', $path)));
    }
}
