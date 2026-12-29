<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-designed invoice template (Header / Body / Footer HTML + paper setup).
 *
 * The HTML is sanitized on save (App\Services\InvoiceDesigner\TemplateSanitizer)
 * and rendered by replacing whitelisted {{placeholders}} only — never as Blade
 * or PHP. Existing invoices/payments are not touched when a template changes.
 */
class InvoiceTemplate extends Model
{
    use HasFactory;

    protected $table = 'invoice_templates';

    protected $primaryKey = 'template_id';

    public $timestamps = true;

    protected $fillable = [
        'name',
        'header_html',
        'body_html',
        'footer_html',
        'paper_size',
        'custom_width_mm',
        'custom_height_mm',
        'orientation',
        'margin_top',
        'margin_right',
        'margin_bottom',
        'margin_left',
        'options',
        'is_default',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'custom_width_mm' => 'float',
        'custom_height_mm' => 'float',
        'margin_top' => 'float',
        'margin_right' => 'float',
        'margin_bottom' => 'float',
        'margin_left' => 'float',
        'options' => 'array',
        'is_default' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'template_id';
    }

    /**
     * Visual layout (theme + fields + ordered blocks per section) used by the
     * designer and the renderer. Falls back to the built-in layout of the
     * template paper while a template has no stored layout yet.
     *
     * @return array<string, mixed>
     */
    public function layout(): array
    {
        $options = is_array($this->options) ? $this->options : [];
        $stored = $options['layout'] ?? null;

        if (is_array($stored) && is_array($stored['sections'] ?? null)) {
            return $stored;
        }

        return app(\App\Services\InvoiceDesigner\InvoiceLayoutFactory::class)->defaultFor((string) $this->paper_size);
    }

    /**
     * Paper definition from config/invoice_designer.php (null for "custom").
     *
     * @return array{label?: string, width?: float, height?: float, roll?: bool}|null
     */
    public function paperDefinition(): ?array
    {
        $papers = (array) config('invoice_designer.papers', []);

        return $papers[$this->paper_size] ?? null;
    }

    public function isRoll(): bool
    {
        return (bool) ($this->paperDefinition()['roll'] ?? false);
    }

    /**
     * Paper size in millimetres after applying orientation (roll sizes stay
     * portrait: their height grows with the content).
     *
     * @return array{0: float, 1: float} [width, height]
     */
    public function paperDimensions(): array
    {
        if ($this->paper_size === 'custom') {
            $defaults = (array) config('invoice_designer.defaults', []);
            $width = (float) ($this->custom_width_mm ?: ($defaults['custom_width_mm'] ?? 210));
            $height = (float) ($this->custom_height_mm ?: ($defaults['custom_height_mm'] ?? 297));
        } else {
            $paper = $this->paperDefinition() ?? (array) config('invoice_designer.defaults', []);
            $width = (float) ($paper['width'] ?? 210);
            $height = (float) ($paper['height'] ?? 297);
        }

        if ($this->orientation === 'landscape' && ! $this->isRoll()) {
            return [max($width, $height), min($width, $height)];
        }

        return [$width, $height];
    }

    public function printableWidthMm(): float
    {
        [$width] = $this->paperDimensions();

        return max(1.0, $width - (float) $this->margin_left - (float) $this->margin_right);
    }

    public function printableHeightMm(): float
    {
        [, $height] = $this->paperDimensions();

        return max(1.0, $height - (float) $this->margin_top - (float) $this->margin_bottom);
    }

    /**
     * Shape sent to the browser (edit page + JS preview state).
     *
     * @return array<string, mixed>
     */
    public function toDesignerArray(): array
    {
        [$width, $height] = $this->paperDimensions();

        return [
            'id' => (int) $this->template_id,
            'name' => (string) $this->name,
            'layout' => $this->layout(),
            'paper_size' => (string) $this->paper_size,
            'orientation' => (string) $this->orientation,
            'custom_width_mm' => (float) ($this->custom_width_mm ?? 210),
            'custom_height_mm' => (float) ($this->custom_height_mm ?? 297),
            'margin_top' => (float) $this->margin_top,
            'margin_right' => (float) $this->margin_right,
            'margin_bottom' => (float) $this->margin_bottom,
            'margin_left' => (float) $this->margin_left,
            'is_default' => (bool) $this->is_default,
            'width_mm' => $width,
            'height_mm' => $height,
            'is_roll' => $this->isRoll(),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
