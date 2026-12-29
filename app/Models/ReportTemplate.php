<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-designed payment report template (paper setup + visual layout).
 *
 * The design is a structured layout (JSON blocks + ordered columns) stored in
 * `report_templates.options['layout']`; it is never rendered as Blade/PHP.
 * Editing a template only changes how NEW previews / Excel exports look — the
 * payments and invoices themselves are never rewritten.
 */
class ReportTemplate extends Model
{
    use HasFactory;

    protected $table = 'report_templates';

    protected $primaryKey = 'report_template_id';

    public $timestamps = true;

    protected $fillable = [
        'name',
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
        return 'report_template_id';
    }

    /**
     * Visual layout (theme + fields + ordered columns + blocks). Falls back to
     * the built-in layout of the template paper while nothing is stored yet.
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

        return app(\App\Services\ReportDesigner\ReportLayoutFactory::class)
            ->defaultFor((string) $this->paper_size);
    }

    /**
     * @return array{label?: string, width?: float, height?: float}|null
     */
    public function paperDefinition(): ?array
    {
        $papers = (array) config('report_designer.papers', []);

        return $papers[$this->paper_size] ?? null;
    }

    public function isCustomPaper(): bool
    {
        return $this->paper_size === 'custom';
    }

    /**
     * Paper size in millimetres after applying the orientation.
     *
     * @return array{0: float, 1: float} [width, height]
     */
    public function paperDimensions(): array
    {
        if ($this->isCustomPaper()) {
            $defaults = (array) config('report_designer.defaults', []);
            $width = (float) ($this->custom_width_mm ?: ($defaults['custom_width_mm'] ?? 297));
            $height = (float) ($this->custom_height_mm ?: ($defaults['custom_height_mm'] ?? 210));
        } else {
            $paper = $this->paperDefinition() ?? (array) config('report_designer.defaults', []);
            $width = (float) ($paper['width'] ?? 210);
            $height = (float) ($paper['height'] ?? 297);
        }

        if ($this->orientation === 'landscape') {
            return [max($width, $height), min($width, $height)];
        }

        return [min($width, $height), max($width, $height)];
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
            'id' => (int) $this->report_template_id,
            'name' => (string) $this->name,
            'layout' => $this->layout(),
            'paper_size' => (string) $this->paper_size,
            'orientation' => (string) $this->orientation,
            'custom_width_mm' => (float) ($this->custom_width_mm ?? 297),
            'custom_height_mm' => (float) ($this->custom_height_mm ?? 210),
            'margin_top' => (float) $this->margin_top,
            'margin_right' => (float) $this->margin_right,
            'margin_bottom' => (float) $this->margin_bottom,
            'margin_left' => (float) $this->margin_left,
            'is_default' => (bool) $this->is_default,
            'width_mm' => $width,
            'height_mm' => $height,
            'updated_at' => $this->updated_at?->format('d/m/Y H:i'),
        ];
    }
}
