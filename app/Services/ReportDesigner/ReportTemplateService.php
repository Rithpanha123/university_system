<?php

namespace App\Services\ReportDesigner;

use App\Models\ReportTemplate;
use App\Services\InvoiceDesigner\InvoiceMediaStore;
use App\Services\InvoiceDesigner\TemplateSanitizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * CRUD + validation for the Report Designer templates.
 *
 * The browser only sends a structured layout (blocks + ordered columns); it is
 * normalised and sanitised here (whitelist of block types, column keys and
 * colours, numeric bounds, uploads must exist on disk), so no HTML, script or
 * unknown key can reach the database. Existing payments / invoices are never
 * touched: a template only changes how a NEW preview or Excel file looks.
 */
class ReportTemplateService
{
    public function __construct(
        private readonly TemplateSanitizer $sanitizer,
        private readonly ReportLayoutFactory $factory,
        private readonly InvoiceMediaStore $media,
    ) {}

    /**
     * Inserts the built-in templates the first time the designer is opened.
     */
    public function ensureSeeded(?int $userId = null): void
    {
        if (ReportTemplate::query()->exists()) {
            return;
        }

        DB::transaction(function () use ($userId) {
            foreach ($this->factory->presets() as $preset) {
                [$top, $right, $bottom, $left] = $preset['margins'];

                ReportTemplate::query()->create([
                    'name' => $preset['name'],
                    'paper_size' => $preset['paper_size'],
                    'orientation' => $preset['orientation'],
                    'margin_top' => $top,
                    'margin_right' => $right,
                    'margin_bottom' => $bottom,
                    'margin_left' => $left,
                    'options' => ['layout' => $this->normalizeLayout($preset['layout'], $preset['paper_size'])],
                    'is_default' => (bool) $preset['is_default'],
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);
            }
        });
    }

    /**
     * @return Collection<int, ReportTemplate>
     */
    public function all(): Collection
    {
        return ReportTemplate::query()
            ->orderByDesc('is_default')
            ->orderBy('report_template_id')
            ->get();
    }

    public function defaultTemplate(): ?ReportTemplate
    {
        try {
            return ReportTemplate::query()->where('is_default', true)->orderBy('report_template_id')->first()
                ?? ReportTemplate::query()->orderBy('report_template_id')->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Template used by the Excel export. Returns an unsaved template built from
     * the built-in layout while the designer has not been set up yet, so the
     * export always works.
     */
    public function forExport(): ReportTemplate
    {
        $template = $this->defaultTemplate();

        if ($template !== null) {
            return $template;
        }

        $defaults = (array) config('report_designer.defaults', []);
        $paper = (string) ($defaults['paper_size'] ?? 'A4');

        $draft = new ReportTemplate;
        $draft->forceFill([
            'report_template_id' => 0,
            'name' => 'លំនាំដើម',
            'paper_size' => $paper,
            'orientation' => $defaults['orientation'] ?? 'landscape',
            'custom_width_mm' => $defaults['custom_width_mm'] ?? 297,
            'custom_height_mm' => $defaults['custom_height_mm'] ?? 210,
            'margin_top' => $defaults['margin_top'] ?? 10,
            'margin_right' => $defaults['margin_right'] ?? 10,
            'margin_bottom' => $defaults['margin_bottom'] ?? 10,
            'margin_left' => $defaults['margin_left'] ?? 10,
            'options' => ['layout' => $this->normalizeLayout(null, $paper)],
        ]);

        return $draft;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $userId = null): ReportTemplate
    {
        $validated = $this->validatePaper($data);
        $count = ReportTemplate::query()->count();

        if ($count >= (int) config('report_designer.limits.max_templates', 30)) {
            throw ValidationException::withMessages([
                'name' => 'ចំនួន template បានដល់កំណត់ហើយ។ សូមលុប template ដែលមិនប្រើ។',
            ]);
        }

        return ReportTemplate::query()->create($validated + [
            'options' => ['layout' => $this->normalizeLayout($data['layout'] ?? null, (string) $validated['paper_size'])],
            'is_default' => $count === 0,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ReportTemplate $template, array $data, ?int $userId = null): ReportTemplate
    {
        $validated = $this->validatePaper($data);
        $layout = $this->normalizeLayout($data['layout'] ?? $template->layout(), (string) $validated['paper_size']);

        $options = is_array($template->options) ? $template->options : [];
        $options['layout'] = $layout;

        $template->fill($validated);
        $template->options = $options;
        $template->updated_by = $userId;
        $template->save();

        return $template;
    }

    /**
     * Unsaved copy of a template carrying the paper + layout sent by the
     * browser. Used to render the live preview without touching the database.
     *
     * @param  array<string, mixed>  $data
     */
    public function draft(ReportTemplate $template, array $data): ReportTemplate
    {
        $validated = $this->validatePaper($data);
        $layout = $this->normalizeLayout($data['layout'] ?? $template->layout(), (string) $validated['paper_size']);

        $draft = new ReportTemplate;
        $draft->forceFill($validated + [
            'report_template_id' => (int) $template->report_template_id,
            'options' => ['layout' => $layout],
        ]);

        return $draft;
    }

    public function duplicate(ReportTemplate $template, ?int $userId = null): ReportTemplate
    {
        if (ReportTemplate::query()->count() >= (int) config('report_designer.limits.max_templates', 30)) {
            throw ValidationException::withMessages([
                'name' => 'ចំនួន template បានដល់កំណត់ហើយ។ សូមលុប template ដែលមិនប្រើ។',
            ]);
        }

        return ReportTemplate::query()->create([
            'name' => $this->uniqueName($template->name.' (ច្បាប់ចម្លង)'),
            'paper_size' => $template->paper_size,
            'custom_width_mm' => $template->custom_width_mm,
            'custom_height_mm' => $template->custom_height_mm,
            'orientation' => $template->orientation,
            'margin_top' => $template->margin_top,
            'margin_right' => $template->margin_right,
            'margin_bottom' => $template->margin_bottom,
            'margin_left' => $template->margin_left,
            'options' => ['layout' => $template->layout()],
            'is_default' => false,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }

    public function setDefault(ReportTemplate $template, ?int $userId = null): void
    {
        DB::transaction(function () use ($template, $userId) {
            ReportTemplate::query()
                ->where('report_template_id', '!=', $template->report_template_id)
                ->update(['is_default' => false, 'updated_by' => $userId]);

            $template->update(['is_default' => true, 'updated_by' => $userId]);
        });
    }

    public function delete(ReportTemplate $template): void
    {
        if ($template->is_default) {
            throw ValidationException::withMessages([
                'template' => 'មិនអាចលុប template លំនាំដើមបានទេ។ សូមកំណត់ template ផ្សេងជាលំនាំដើមជាមុន។',
            ]);
        }

        if (ReportTemplate::query()->count() <= 1) {
            throw ValidationException::withMessages([
                'template' => 'ត្រូវមាន template យ៉ាងតិច ១។',
            ]);
        }

        $template->delete();
    }

    /**
     * Normalises the visual layout coming from the browser (or a preset) into
     * the stored shape. Unknown block types / keys / columns are dropped,
     * numbers are clamped, colours must be #rrggbb, text is stripped of tags
     * and uploads must exist on disk.
     *
     * @return array<string, mixed>
     */
    public function normalizeLayout(mixed $input, string $paperSize): array
    {
        $defaults = $this->factory->defaultFor($paperSize);
        $input = is_array($input) ? $input : [];

        $themeIn = is_array($input['theme'] ?? null) ? $input['theme'] : [];
        $themeDefaults = (array) $defaults['theme'];

        $theme = [
            'font' => in_array($themeIn['font'] ?? null, ReportLayoutFactory::FONTS, true) ? $themeIn['font'] : $themeDefaults['font'],
            'font_size' => $this->num($themeIn['font_size'] ?? null, 6, 24, (float) $themeDefaults['font_size']),
            'text_color' => $this->hex($themeIn['text_color'] ?? null, (string) $themeDefaults['text_color']),
            'accent_color' => $this->hex($themeIn['accent_color'] ?? null, (string) $themeDefaults['accent_color']),
            'header_bg' => $this->hex($themeIn['header_bg'] ?? null, (string) $themeDefaults['header_bg']),
            'header_color' => $this->hex($themeIn['header_color'] ?? null, (string) $themeDefaults['header_color']),
            'border' => array_key_exists('border', $themeIn) ? (bool) $themeIn['border'] : (bool) ($themeDefaults['border'] ?? true),
            'gap' => $this->num($themeIn['gap'] ?? null, 0, 12, (float) $themeDefaults['gap']),
        ];

        $fieldsIn = is_array($input['fields'] ?? null) ? $input['fields'] : [];
        $fieldDefaults = (array) $defaults['fields'];
        $fields = [];

        foreach (ReportLayoutFactory::FIELD_KEYS as $key) {
            $value = array_key_exists($key, $fieldsIn) ? $fieldsIn[$key] : ($fieldDefaults[$key] ?? '');
            $value = is_string($value) ? $value : '';
            $fields[$key] = mb_substr(trim(strip_tags($value)), 0, 300);
        }

        $labelLimit = max(10, (int) config('report_designer.limits.max_label', 60));
        $columnsIn = is_array($input['columns'] ?? null) ? $input['columns'] : [];
        $columns = [];

        foreach (ReportLayoutFactory::COLUMN_GROUPS as $group) {
            $meta = (array) config('report_designer.columns.'.$group, []);
            $listIn = is_array($columnsIn[$group] ?? null) ? $columnsIn[$group] : null;

            if ($listIn === null) {
                $columns[$group] = (array) ($defaults['columns'][$group] ?? []);

                continue;
            }

            $list = [];
            $seen = [];

            foreach ($listIn as $raw) {
                if (! is_array($raw)) {
                    continue;
                }

                $key = (string) ($raw['key'] ?? '');

                if (! array_key_exists($key, $meta) || isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $label = trim(strip_tags((string) ($raw['label'] ?? '')));

                $list[] = [
                    'key' => $key,
                    'label' => $label === '' ? (string) ($meta[$key]['label'] ?? $key) : mb_substr($label, 0, $labelLimit),
                    'enabled' => (bool) ($raw['enabled'] ?? true),
                    'width' => $this->num($raw['width'] ?? null, 5, 80, (float) ($meta[$key]['width'] ?? 16)),
                    'align' => in_array($raw['align'] ?? null, ReportLayoutFactory::ALIGNS, true) ? $raw['align'] : (string) ($meta[$key]['align'] ?? 'left'),
                    'bold' => (bool) ($raw['bold'] ?? false),
                ];
            }

            $columns[$group] = $list === [] ? (array) ($defaults['columns'][$group] ?? []) : $list;
        }

        $optionsIn = is_array($input['options'] ?? null) ? $input['options'] : [];
        $options = [];

        foreach (['show_totals_row', 'show_grand_total', 'repeat_header'] as $option) {
            $options[$option] = array_key_exists($option, $optionsIn) ? (bool) $optionsIn[$option] : true;
        }

        $sections = [];

        foreach (ReportLayoutFactory::SECTION_KEYS as $section) {
            $blocksIn = $input['sections'][$section]['blocks'] ?? null;

            if (! is_array($blocksIn)) {
                $sections[$section] = ['blocks' => (array) ($defaults['sections'][$section]['blocks'] ?? [])];

                continue;
            }

            $blocks = [];
            $seen = [];
            $customCount = 0;

            foreach ($blocksIn as $raw) {
                $block = $this->normalizeBlock($raw, $section, $seen);

                if ($block === null) {
                    continue;
                }

                if (in_array($block['type'], ReportLayoutFactory::CUSTOM_TYPES, true)) {
                    $customCount++;

                    if ($customCount > 8) {
                        continue;
                    }
                }

                $blocks[] = $block;

                if (count($blocks) >= 20) {
                    break;
                }
            }

            $sections[$section] = ['blocks' => $blocks];
        }

        $uploadsIn = is_array($input['uploads'] ?? null) ? $input['uploads'] : [];
        $allowedSlots = ReportLayoutFactory::UPLOAD_KEYS;

        foreach ($sections as $section) {
            foreach ($section['blocks'] as $block) {
                if ($block['type'] === 'image') {
                    $allowedSlots[] = $block['id'];
                }
            }
        }

        $uploads = [];

        foreach (array_unique($allowedSlots) as $slot) {
            $fileId = $uploadsIn[$slot] ?? null;

            if (is_string($fileId) && $this->media->exists($fileId)) {
                $uploads[$slot] = $fileId;
            } elseif (in_array($slot, ReportLayoutFactory::UPLOAD_KEYS, true)) {
                $uploads[$slot] = null;
            }
        }

        return [
            'theme' => $theme,
            'fields' => $fields,
            'columns' => $columns,
            'options' => $options,
            'uploads' => $uploads,
            'sections' => $sections,
        ];
    }

    /**
     * @param  array<string, bool>  $seen
     * @return array<string, mixed>|null
     */
    private function normalizeBlock(mixed $raw, string $section, array &$seen): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $type = (string) ($raw['type'] ?? '');

        if (! in_array($type, ReportLayoutFactory::BLOCK_TYPES, true)) {
            return null;
        }

        $custom = in_array($type, ReportLayoutFactory::CUSTOM_TYPES, true);
        $key = null;

        if ($type === 'bound') {
            $key = (string) ($raw['key'] ?? '');
            $allowed = match ($section) {
                'header' => ReportLayoutFactory::HEADER_KEYS,
                'footer' => ReportLayoutFactory::FOOTER_KEYS,
                default => [],
            };

            if (! in_array($key, $allowed, true)) {
                return null;
            }
        }

        // Report table blocks live in the Body only; pictures never do.
        if (in_array($type, ['table', 'method_summary', 'totals'], true) && $section !== 'body') {
            return null;
        }

        if (in_array($type, ['logo', 'signature', 'stamp'], true) && $section === 'body') {
            return null;
        }

        $id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($raw['id'] ?? '')) ?? '';

        if ($id === '' || strlen($id) > 30) {
            $id = 'blk_'.substr(bin2hex(random_bytes(4)), 0, 8);
        }

        if (! $custom) {
            $unique = $type.':'.($key ?? '');

            if (isset($seen[$unique])) {
                return null;
            }

            $seen[$unique] = true;
        } elseif (isset($seen['id:'.$id])) {
            $id = 'blk_'.substr(bin2hex(random_bytes(4)), 0, 8);
        }

        $seen['id:'.$id] = true;

        $styleIn = is_array($raw['style'] ?? null) ? $raw['style'] : [];

        $style = [
            'bold' => (bool) ($styleIn['bold'] ?? false),
            'italic' => (bool) ($styleIn['italic'] ?? false),
            'align' => in_array($styleIn['align'] ?? null, ReportLayoutFactory::ALIGNS, true) ? $styleIn['align'] : 'left',
            'font' => in_array($styleIn['font'] ?? null, ReportLayoutFactory::FONTS, true) ? $styleIn['font'] : null,
            'size' => isset($styleIn['size']) && is_numeric($styleIn['size']) ? $this->num($styleIn['size'], 6, 28, 10.0) : null,
            'color' => $this->hexOrNull($styleIn['color'] ?? null),
        ];

        $block = [
            'id' => $id,
            'type' => $type,
            'enabled' => (bool) ($raw['enabled'] ?? true),
            'key' => $key,
            'text' => '',
            'width_mm' => null,
            'thickness' => 1,
            'gap' => isset($raw['gap']) && is_numeric($raw['gap']) ? $this->num($raw['gap'], 0, 30, 2.0) : null,
            'caption' => null,
            'style' => $style,
            'options' => [],
        ];

        if ($type === 'text') {
            $block['text'] = mb_substr($this->sanitizer->sanitize((string) ($raw['text'] ?? '')), 0, 4000);
        }

        if (in_array($type, ['logo', 'signature', 'stamp', 'image'], true)) {
            $fallback = match ($type) {
                'logo' => 16.0,
                'signature' => 30.0,
                'stamp' => 24.0,
                default => 30.0,
            };
            $block['width_mm'] = $this->num($raw['width_mm'] ?? null, 4, 200, $fallback);
        }

        if ($type === 'line') {
            $block['thickness'] = (int) $this->num($raw['thickness'] ?? 1, 1, 8, 1);
        }

        if (in_array($type, ['signature', 'stamp', 'image', 'bound'], true)) {
            $caption = trim(strip_tags((string) ($raw['caption'] ?? '')));
            $block['caption'] = $caption === '' ? null : mb_substr($caption, 0, 60);
        }

        return $block;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatePaper(array $data): array
    {
        $limits = (array) config('report_designer.limits', []);
        $papers = array_keys((array) config('report_designer.papers', []));
        $defaults = (array) config('report_designer.defaults', []);

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:'.(int) ($limits['name'] ?? 100)],
            'paper_size' => ['required', 'string', Rule::in($papers)],
            'orientation' => ['required', 'string', Rule::in(['portrait', 'landscape'])],
            'custom_width_mm' => ['nullable', 'numeric', 'min:'.($limits['min_mm'] ?? 20), 'max:'.($limits['max_mm'] ?? 1200)],
            'custom_height_mm' => ['nullable', 'numeric', 'min:'.($limits['min_mm'] ?? 20), 'max:'.($limits['max_mm'] ?? 1200)],
            'margin_top' => ['required', 'numeric', 'min:0', 'max:'.($limits['max_margin_mm'] ?? 60)],
            'margin_right' => ['required', 'numeric', 'min:0', 'max:'.($limits['max_margin_mm'] ?? 60)],
            'margin_bottom' => ['required', 'numeric', 'min:0', 'max:'.($limits['max_margin_mm'] ?? 60)],
            'margin_left' => ['required', 'numeric', 'min:0', 'max:'.($limits['max_margin_mm'] ?? 60)],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();
        $paperSize = (string) $validated['paper_size'];
        $paper = (array) config('report_designer.papers.'.$paperSize, []);

        if ($paperSize === 'custom') {
            $validated['custom_width_mm'] = (float) ($validated['custom_width_mm'] ?? $defaults['custom_width_mm'] ?? 297);
            $validated['custom_height_mm'] = (float) ($validated['custom_height_mm'] ?? $defaults['custom_height_mm'] ?? 210);
            [$width, $height] = [(float) $validated['custom_width_mm'], (float) $validated['custom_height_mm']];
        } else {
            [$width, $height] = [(float) ($paper['width'] ?? 210), (float) ($paper['height'] ?? 297)];
        }

        if ($validated['orientation'] === 'landscape') {
            [$width, $height] = [max($width, $height), min($width, $height)];
        }

        if ((float) $validated['margin_left'] + (float) $validated['margin_right'] > max(0.0, $width - 5.0)
            || (float) $validated['margin_top'] + (float) $validated['margin_bottom'] > max(0.0, $height - 5.0)) {
            throw ValidationException::withMessages([
                'margin_top' => 'គែម (margin) ធំលើសទំហំក្រដាស។ សូមបន្ថយគែម។',
            ]);
        }

        return $validated;
    }

    private function uniqueName(string $base): string
    {
        $max = (int) config('report_designer.limits.name', 100);
        $base = mb_substr(trim($base), 0, $max);
        $name = $base;
        $counter = 2;

        while (ReportTemplate::query()->where('name', $name)->exists()) {
            $suffix = ' '.$counter;
            $name = mb_substr($base, 0, $max - mb_strlen($suffix)).$suffix;
            $counter++;
        }

        return $name;
    }

    private function num(mixed $value, float $min, float $max, float $fallback): float
    {
        $number = is_numeric($value) ? (float) $value : $fallback;

        return max($min, min($max, $number));
    }

    private function hex(mixed $value, string $fallback): string
    {
        return is_string($value) && $this->hexOrNull($value) !== null ? $value : $fallback;
    }

    private function hexOrNull(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : null;
    }
}
