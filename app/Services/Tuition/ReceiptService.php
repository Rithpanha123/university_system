<?php

namespace App\Services\Tuition;

use App\Models\InvoiceTemplate;
use App\Models\Payment;
use App\Models\TelegramChatLink;
use App\Models\TelegramMessage;
use App\Services\InvoiceDesigner\DocumentContext;
use App\Services\InvoiceDesigner\InvoiceDocumentPdf;
use App\Services\InvoiceDesigner\InvoiceTemplateService;
use App\Services\Telegram\TelegramClient;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Renders the receipt (A5 PDF for Telegram / download, 80mm HTML for thermal
 * printers) and delivers the PDF to linked Telegram chats.
 */
class ReceiptService
{
    public function __construct(
        private readonly TelegramClient $telegram,
        private readonly AuditLogger $audit,
        private readonly InvoiceTemplateService $templates,
        private readonly DocumentContext $context,
        private readonly InvoiceDocumentPdf $documents,
    ) {}

    public function loadPayment(Payment $payment): Payment
    {
        return $payment->fresh([
            'student',
            'invoice.items',
            'paymentMethod',
            'moneyType',
            'createdBy',
            'transaction',
        ]) ?? $payment;
    }

    /**
     * Generates the PDF (A5 by default) and stores it under storage/app/private.
     *
     * @return string absolute path of the generated PDF
     */
    public function generatePdf(Payment $payment, string $paper = 'a5'): string
    {
        $payment = $this->loadPayment($payment);

        $relative = trim((string) config('tuition.receipt.disk_path', 'receipts'), '/')
            .'/'.$payment->receipt_number.($paper === '80mm' ? '-80mm' : '').'.pdf';
        $absolute = storage_path('app/private/'.$relative);

        File::ensureDirectoryExists(dirname($absolute));

        $template = $this->templates->forPaper($paper);

        if ($template !== null) {
            // Invoice Designer template: the same document as Preview / Print.
            $this->documents->generatePdf($template, $this->context->forPaymentBundle($payment), $absolute);
        } else {
            $this->generateLegacyPdf($payment, $paper, $absolute);
        }

        // Only the A5 copy is the canonical receipt (downloaded / sent to Telegram);
        // the 80mm roll variant must never replace it.
        if ($paper !== '80mm') {
            $payment->update(['receipt_pdf_path' => $relative]);
        }

        return $absolute;
    }

    /**
     * Dompdf receipt used only while the Invoice Designer has no template yet.
     */
    private function generateLegacyPdf(Payment $payment, string $paper, string $absolute): void
    {
        $html = $this->legacyHtml($payment, $paper, true);

        $options = new Options;
        $options->setChroot(base_path());
        $options->setIsRemoteEnabled(false);
        $options->setIsHtml5ParserEnabled(true);
        $options->setDefaultFont('DejaVu Sans');

        $dompdf = new Dompdf($options);
        $this->registerFonts($dompdf, $options);
        $dompdf->loadHtml($html, 'UTF-8');

        if ($paper === '80mm') {
            // 80mm thermal roll: 80mm = 226.77pt wide.
            $dompdf->setPaper([0, 0, 226.77, 760], 'portrait');
        } else {
            $dompdf->setPaper('A5', 'portrait');
        }

        $dompdf->render();
        File::put($absolute, $dompdf->output());
    }

    public function pdfAbsolutePath(Payment $payment): ?string
    {
        $relative = $payment->receipt_pdf_path;

        if ($relative) {
            $absolute = storage_path('app/private/'.ltrim($relative, '/'));

            // A PDF rendered by an older template/renderer is regenerated so the
            // Telegram copy always matches the current receipt design.
            if (is_file($absolute) && filemtime($absolute) >= $this->templateStamp()) {
                return $absolute;
            }
        }

        return null;
    }

    /**
     * Printable HTML receipt (print page / PDF). Uses the Invoice Designer
     * template (the same document as Preview / Print) and falls back to the
     * legacy design only while no template exists yet.
     */
    public function html(Payment $payment, string $paper = 'a5', bool $forPdf = false): string
    {
        $template = $this->templates->forPaper($paper);

        if ($template !== null) {
            return $this->documents->html(
                $template,
                $this->context->forPaymentBundle($payment),
                $forPdf,
                ['title' => 'Receipt '.$payment->receipt_number]
            );
        }

        return $this->legacyHtml($payment, $paper, $forPdf);
    }

    /**
     * Legacy Dompdf/Blade receipt (only used when the designer has no template).
     */
    private function legacyHtml(Payment $payment, string $paper = 'a5', bool $forPdf = false): string
    {
        $logo = public_path('assets/logo.png');
        $font = $this->khmerFontPath();

        return view('layouts.tuition.receipt', [
            'payment' => $payment,
            'paper' => $paper,
            'forPdf' => $forPdf,
            // Dompdf cannot read file:// URLs for Windows paths containing spaces,
            // so the logo is inlined as a (downscaled) data URI in PDF mode.
            'logoUrl' => $forPdf
                ? $this->logoDataUri()
                : (is_file($logo) ? asset('assets/logo.png') : null),
            // In PDF mode the Khmer font is registered directly with Dompdf's
            // FontMetrics (see registerFonts()), so no @font-face URL is needed.
            'fontUrl' => $font && ! $forPdf ? asset('fonts/Kh-Battambang.ttf') : null,
            'org' => [
                'name' => config('tuition.receipt.organization'),
                'name_kh' => config('tuition.receipt.organization_kh'),
                'address' => config('tuition.receipt.address'),
                'phone' => config('tuition.receipt.phone'),
                'email' => config('tuition.receipt.email'),
                'footer' => config('tuition.receipt.footer'),
            ],
        ])->render();
    }

    /**
     * Sends the PDF receipt to every chat linked to the student.
     *
     * @return array{sent: int, total: int, skipped: bool, reason?: string}
     */
    public function sendToTelegram(Payment $payment): array
    {
        $payment = $this->loadPayment($payment);

        $links = TelegramChatLink::query()
            ->where('student_id', $payment->student_id)
            ->get();

        if ($links->isEmpty()) {
            return ['sent' => 0, 'total' => 0, 'skipped' => true, 'reason' => 'no_linked_chat'];
        }

        if (! $this->telegram->isConfigured()) {
            return ['sent' => 0, 'total' => $links->count(), 'skipped' => true, 'reason' => 'telegram_not_configured'];
        }

        try {
            $pdfPath = $this->pdfAbsolutePath($payment) ?? $this->generatePdf($payment);
        } catch (Throwable $e) {
            Log::error('Receipt PDF failed before Telegram delivery', [
                'payment_id' => $payment->payment_id,
                'error' => $e->getMessage(),
            ]);

            return ['sent' => 0, 'total' => $links->count(), 'skipped' => true, 'reason' => 'pdf_failed'];
        }

        $caption = $this->receiptCaption($payment);
        $sent = 0;

        foreach ($links as $link) {
            $result = $this->telegram->sendDocument($link->chat_id, $pdfPath, $caption);

            TelegramMessage::query()->create([
                'payment_id' => $payment->payment_id,
                'invoice_id' => $payment->invoice_id,
                'chat_id' => $link->chat_id,
                'type' => TelegramMessage::TYPE_RECEIPT_PDF,
                'telegram_message_id' => $result['result']['message_id'] ?? null,
                'status' => $result['ok'] ? 'sent' : 'failed',
                'error' => $result['ok'] ? null : mb_substr((string) $result['description'], 0, 500),
            ]);

            if ($result['ok']) {
                $sent++;
            }
        }

        if ($sent > 0) {
            $payment->update(['receipt_sent_at' => now()]);
        }

        $this->audit->log('receipt.sent_telegram', 'payments', $payment->payment_id, [
            'sent' => $sent,
            'total' => $links->count(),
        ]);

        return ['sent' => $sent, 'total' => $links->count(), 'skipped' => false];
    }

    /**
     * Group chats that receive internal notifications (cashier group + admin group).
     *
     * @return array<int, string>
     */
    public function staffChatIds(): array
    {
        return array_values(array_unique(array_filter([
            trim((string) config('tuition.telegram.cashier_chat_id')),
            trim((string) config('tuition.telegram.admin_chat_id')),
        ], fn ($chatId) => $chatId !== '')));
    }

    /**
     * Sends a copy of the paid receipt (PDF) to the cashier/admin Telegram groups.
     *
     * @return array{sent: int, total: int, skipped: bool, reason?: string}
     */
    public function notifyStaffPayment(Payment $payment): array
    {
        $payment = $this->loadPayment($payment);
        $chatIds = $this->staffChatIds();

        if ($chatIds === []) {
            return ['sent' => 0, 'total' => 0, 'skipped' => true, 'reason' => 'no_staff_chat'];
        }

        if (! $this->telegram->isConfigured()) {
            return ['sent' => 0, 'total' => count($chatIds), 'skipped' => true, 'reason' => 'telegram_not_configured'];
        }

        try {
            $pdfPath = $this->pdfAbsolutePath($payment) ?? $this->generatePdf($payment);
        } catch (Throwable $e) {
            Log::error('Receipt PDF failed before staff group delivery', [
                'payment_id' => $payment->payment_id,
                'error' => $e->getMessage(),
            ]);

            return ['sent' => 0, 'total' => count($chatIds), 'skipped' => true, 'reason' => 'pdf_failed'];
        }

        $student = $payment->student;
        $name = $student?->s_name_en ?: $student?->s_name_kh ?: ($student?->student_code ?? '—');

        $caption = implode("\n", [
            '💰 <b>Tuition payment received</b>',
            'Receipt: <code>'.$this->escape($payment->receipt_number).'</code>',
            'Invoice: <code>'.$this->escape((string) ($payment->invoice?->invoice_number ?? '—')).'</code>',
            'Student: '.$this->escape($name).' ('.$this->escape((string) $student?->student_code).')',
            'Amount: <b>'.number_format((float) $payment->paid_amount, 2).' '.$this->escape($this->currency($payment)).'</b>',
            'Method: '.$this->escape((string) ($payment->paymentMethod?->payment_method_name ?? '—')),
            'Cashier: '.$this->escape((string) ($payment->createdBy?->username ?? 'System')),
            'Time: '.($payment->payment_date?->format('d/m/Y H:i') ?? '—'),
        ]);

        $sent = 0;

        foreach ($chatIds as $chatId) {
            $result = $this->telegram->sendDocument($chatId, $pdfPath, $caption);

            TelegramMessage::query()->create([
                'payment_id' => $payment->payment_id,
                'invoice_id' => $payment->invoice_id,
                'chat_id' => $chatId,
                'type' => TelegramMessage::TYPE_STAFF_RECEIPT,
                'telegram_message_id' => $result['result']['message_id'] ?? null,
                'status' => $result['ok'] ? 'sent' : 'failed',
                'error' => $result['ok'] ? null : mb_substr((string) $result['description'], 0, 500),
            ]);

            if ($result['ok']) {
                $sent++;
            }
        }

        $this->audit->log('receipt.sent_staff_groups', 'payments', $payment->payment_id, [
            'sent' => $sent,
            'total' => count($chatIds),
        ]);

        return ['sent' => $sent, 'total' => count($chatIds), 'skipped' => false];
    }

    /**
     * Alert the admin Telegram group (mismatched amount/currency, duplicate payment…).
     */
    public function alertAdmin(string $text): array
    {
        $chatId = trim((string) config('tuition.telegram.admin_chat_id'));

        if ($chatId === '' || ! $this->telegram->isConfigured()) {
            return ['sent' => 0, 'skipped' => true, 'reason' => 'admin_chat_not_configured'];
        }

        $result = $this->telegram->sendMessage($chatId, $text);

        TelegramMessage::query()->create([
            'chat_id' => $chatId,
            'type' => TelegramMessage::TYPE_ADMIN_ALERT,
            'telegram_message_id' => $result['result']['message_id'] ?? null,
            'status' => $result['ok'] ? 'sent' : 'failed',
            'error' => $result['ok'] ? null : mb_substr((string) $result['description'], 0, 500),
        ]);

        return ['sent' => $result['ok'] ? 1 : 0, 'skipped' => false];
    }

    public function receiptCaption(Payment $payment): string
    {
        $student = $payment->student;
        $name = $student?->s_name_en ?: $student?->s_name_kh ?: ($student?->student_code ?? '—');

        return implode("\n", [
            '🧾 <b>Tuition receipt</b>',
            'Receipt: <code>'.$this->escape($payment->receipt_number).'</code>',
            'Invoice: <code>'.$this->escape((string) ($payment->invoice?->invoice_number ?? '—')).'</code>',
            'Student: '.$this->escape($name).' ('.$this->escape((string) $student?->student_code).')',
            'Amount: <b>'.number_format((float) $payment->paid_amount, 2).' '.$this->escape($this->currency($payment)).'</b>',
            'Method: '.$this->escape((string) ($payment->paymentMethod?->payment_method_name ?? '—')),
            'Date: '.($payment->payment_date?->format('d/m/Y H:i') ?? '—'),
        ]);
    }

    public function currency(Payment $payment): string
    {
        $name = strtoupper((string) ($payment->moneyType?->money_type_name ?? 'USD'));

        if (str_starts_with($name, 'KHR')) {
            return 'KHR';
        }

        if (str_starts_with($name, 'USD')) {
            return 'USD';
        }

        return strtok($name, ' ') ?: 'USD';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Registers the Khmer font with Dompdf. Dompdf resolves @font-face URLs
     * through its own URL builder, which cannot handle Windows drive letters
     * (and spaces), so the TTF is loaded through a plain filesystem path.
     */
    private function registerFonts(Dompdf $dompdf, Options $options): void
    {
        $fontDir = storage_path('fonts');
        File::ensureDirectoryExists($fontDir);

        $options->setFontDir($fontDir);
        $options->setFontCache($fontDir);
        // An empty protocol key allows plain filesystem paths in FontMetrics.
        $options->setAllowedProtocols([
            '' => [],
            'data://' => [],
            'file://' => [],
            'http://' => [],
            'https://' => [],
        ]);

        $font = $this->khmerFontPath();

        if (! $font) {
            return;
        }

        try {
            $dompdf->getFontMetrics()->registerFont([
                'family' => 'KhmerOS',
                'weight' => 'normal',
                'style' => 'normal',
            ], $font);
        } catch (Throwable $e) {
            Log::warning('Receipt Khmer font could not be registered', [
                'font' => $font,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function khmerFontPath(): ?string
    {
        $font = public_path('fonts/Kh-Battambang.ttf');

        return is_file($font) ? $font : null;
    }

    /**
     * Inline (downscaled) logo so Dompdf can embed it without a file:// URL.
     */
    private function logoDataUri(): ?string
    {
        $logo = public_path('assets/logo.png');

        if (! is_file($logo)) {
            return null;
        }

        $binary = $this->downscalePng($logo, 150) ?? @file_get_contents($logo);

        return is_string($binary) && $binary !== ''
            ? 'data:image/png;base64,'.base64_encode($binary)
            : null;
    }

    private function downscalePng(string $path, int $targetHeight): ?string
    {
        if (! function_exists('imagecreatefrompng') || ! function_exists('imagepng')) {
            return null;
        }

        $info = @getimagesize($path);

        if (! $info || ($info[2] ?? null) !== IMAGETYPE_PNG) {
            return null;
        }

        $source = @imagecreatefrompng($path);

        if (! $source) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $newHeight = min($targetHeight, $height);
        $newWidth = max(1, (int) round($width * ($newHeight / $height)));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagepng($canvas);
        $binary = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($canvas);

        return $binary !== '' ? $binary : null;
    }

    /**
     * Timestamp of the newest receipt template/renderer file, used to detect
     * PDFs that were produced by an older design.
     */
    private function templateStamp(): int
    {
        $stamp = 0;

        $files = [
            resource_path('views/layouts/tuition/receipt.blade.php'),
            __FILE__,
            app_path('Services/InvoiceDesigner/InvoiceDocumentRenderer.php'),
            app_path('Services/InvoiceDesigner/InvoiceDocumentPdf.php'),
            app_path('Services/InvoiceDesigner/InvoiceLayoutFactory.php'),
        ];

        foreach ($files as $file) {
            if (is_file($file)) {
                $stamp = max($stamp, (int) filemtime($file));
            }
        }

        // Editing the Invoice Designer template must invalidate older PDFs.
        try {
            $latest = InvoiceTemplate::query()->max('updated_at');

            if ($latest) {
                $stamp = max($stamp, (int) \Carbon\Carbon::parse((string) $latest)->timestamp);
            }
        } catch (Throwable) {
            // table not migrated yet → keep the file based stamp
        }

        return $stamp;
    }
}
