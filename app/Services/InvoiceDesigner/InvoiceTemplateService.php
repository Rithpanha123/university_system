<?php

namespace App\Services\InvoiceDesigner;

use App\Models\InvoiceTemplate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * CRUD + validation for the Invoice Designer templates.
 *
 * A template stores its design as a structured layout (JSON blocks) inside
 * `invoice_templates.options['layout']`. The client input is normalised and
 * sanitised here (whitelist of block types, numeric bounds, rich-text through
 * TemplateSanitizer), so no HTML, script or unknown key can reach the DB.
 * Existing invoices/payments are never touched: a template only changes how
 * NEW printouts look.
 */
class InvoiceTemplateService
{
    public function __construct(
        private readonly TemplateSanitizer $sanitizer,
        private readonly InvoiceLayoutFactory $factory,
        private readonly InvoiceMediaStore $media,
    ) {}

    /**
     * Inserts the built-in templates the first time the designer is opened.
     */
    public function ensureSeeded(?int $userId = null): void
    {
        if (InvoiceTemplate::query()->exists()) {
            return;
        }

        DB::transaction(function () use ($userId) {
            foreach ($this->factory->presets() as $preset) {
                [$top, $right, $bottom, $left] = $preset['margins'];

                InvoiceTemplate::query()->create([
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
     * @return Collection<int, InvoiceTemplate>
     */
    public function all(): Collection
    {
        return InvoiceTemplate::query()
            ->orderByDesc('is_default')
            ->orderBy('template_id')
            ->get();
    }

    public function defaultTemplate(): ?InvoiceTemplate
    {
        return InvoiceTemplate::query()->where('is_default', true)->orderBy('template_id')->first()
            ?? InvoiceTemplate::query()->orderBy('template_id')->first();
    }

    /**
     * Template used for a print/PDF request.
     *
     * 58mm / 80mm requests pick the thermal template when one exists; every
     * other request uses the default template. Returns null when the designer
     * has not been set up yet (or the table is missing in an old install), so
     * callers can fall back to the legacy receipt layout.
     */
    public function forPaper(string $paper = ''): ?InvoiceTemplate
    {
        $paper = strtolower(trim($paper));

        try {
            if (in_array($paper, ['80mm', '58mm'], true)) {
                $roll = InvoiceTemplate::query()
                    ->whereIn('paper_size', ['80mm', '58mm'])
                    ->orderByDesc('is_default')
                    ->orderBy('template_id')
                    ->first();

                if ($roll) {
                    return $roll;
                }
            }

            return $this->defaultTemplate();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $userId = null): InvoiceTemplate
    {
        $validated = $this->validatePaper($data);
        $count = InvoiceTemplate::query()->count();

        if ($count >= (int) config('invoice_designer.limits.max_templates', 60)) {
            throw ValidationException::withMessages([
                'name' => 'ចំនួន template បានដល់កំណត់ហើយ។ សូមលុប template ដែលមិនប្រើ។',
            ]);
        }

        return InvoiceTemplate::query()->create($validated + [
            'options' => ['layout' => $this->normalizeLayout($data['layout'] ?? null, (string) $validated['paper_size'])],
            'is_default' => $count === 0,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(InvoiceTemplate $template, array $data, ?int $userId = null): InvoiceTemplate
    {
        $validated = $this->validatePaper($data);
        $layout = $this->normalizeLayout($data['layout'] ?? $template->layout(), (string) $validated['paper_size']);

        $options = is_array($template->options) ? $template->options : [];
        $options['layout'] = $layout;

        $template->fill($validated);
        $template->options = $options;
        // The structured layout is the single source of truth now; the old
        // HTML columns are kept only as legacy columns and are cleared.
        $template->header_html = null;
        $template->body_html = null;
        $template->footer_html = null;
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
    public function draft(InvoiceTemplate $template, array $data): InvoiceTemplate
    {
        $validated = $this->validatePaper($data);
        $layout = $this->normalizeLayout($data['layout'] ?? $template->layout(), (string) $validated['paper_size']);

        $draft = new InvoiceTemplate;
        $draft->forceFill($validated + [
            'template_id' => (int) $template->template_id,
            'options' => ['layout' => $layout],
        ]);

        return $draft;
    }

    public function duplicate(InvoiceTemplate $template, ?int $userId = null): InvoiceTemplate
    {
        if (InvoiceTemplate::query()->count() >= (int) config('invoice_designer.limits.max_templates', 60)) {
            throw ValidationException::withMessages([
                'name' => 'ចំនួន template បានដល់កំណត់ហើយ។ សូមលុប template ដែលមិនប្រើ។',
            ]);
        }

        return InvoiceTemplate::query()->create([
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

    public function setDefault(InvoiceTemplate $template, ?int $userId = null): void
    {
        DB::transaction(function () use ($template, $userId) {
            InvoiceTemplate::query()
                ->where('template_id', '!=', $template->template_id)
                ->update(['is_default' => false, 'updated_by' => $userId]);

            $template->update(['is_default' => true, 'updated_by' => $userId]);
        });
    }

    public function delete(InvoiceTemplate $template): void
    {
        if ($template->is_default) {
            throw ValidationException::withMessages([
                'template' => 'មិនអាចលុប template លំនាំដើមបានទេ។ សូមកំណត់ template ផ្សេងជាលំនាំដើមជាមុន។',
            ]);
        }

        if (InvoiceTemplate::query()->count() <= 1) {
            throw ValidationException::withMessages([
                'template' => 'ត្រូវមាន template យ៉ាងតិច ១។',
            ]);
        }

        $template->delete();
    }

    /**
     * Normalises the visual layout coming from the browser (or a preset) into
     * the stored shape. Unknown block types / keys are dropped, numbers are
     * clamped, rich text is sanitized, uploads must exist on disk.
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
            'font' => in_array($themeIn['font'] ?? null, InvoiceLayoutFactory::FONTS, true) ? $themeIn['font'] : $themeDefaults['font'],
            'font_size' => $this->num($themeIn['font_size'] ?? null, 6, 24, (float) $themeDefaults['font_size']),
            'text_color' => $this->hex($themeIn['text_color'] ?? null, (string) $themeDefaults['text_color']),
            'accent_color' => $this->hex($themeIn['accent_color'] ?? null, (string) $themeDefaults['accent_color']),
            'gap' => $this->num($themeIn['gap'] ?? null, 0, 12, (float) $themeDefaults['gap']),
        ];

        $fieldsIn = is_array($input['fields'] ?? null) ? $input['fields'] : [];
        $fieldDefaults = (array) $defaults['fields'];
        $fields = [];

        foreach (array_keys($fieldDefaults) as $key) {
            $value = array_key_exists($key, $fieldsIn) ? $fieldsIn[$key] : ($fieldDefaults[$key] ?? '');
            $value = is_string($value) ? $value : '';

            if (in_array($key, InvoiceLayoutFactory::RICH_KEYS, true)) {
                $fields[$key] = mb_substr($this->sanitizer->sanitize($value), 0, $this->richLimit());
            } else {
                $fields[$key] = mb_substr(trim(strip_tags($value)), 0, 300);
            }
        }

        $columnsIn = is_array($input['columns'] ?? null) ? $input['columns'] : [];
        $columns = [];

        foreach (['index', 'description', 'quantity', 'unit', 'amount'] as $column) {
            $columns[$column] = array_key_exists($column, $columnsIn) ? (bool) $columnsIn[$column] : true;
        }

        $sections = [];

        foreach (InvoiceDocumentRenderer::SECTIONS as $section) {
            $blocksIn = $input['sections'][$section]['blocks'] ?? null;

            if (! is_array($blocksIn)) {
                $sections[$section] = ['blocks' => (array) ($defaults['sections'][$section]['blocks'] ?? [])];

                continue;
            }

            $blocks = [];
            $seen = [];
            $customCount = 0;

            foreach ($blocksIn as $raw) {
                $block = $this->normalizeBlock($raw, $seen);

                if ($block === null) {
                    continue;
                }

                if (in_array($block['type'], InvoiceLayoutFactory::CUSTOM_TYPES, true)) {
                    $customCount++;

                    if ($customCount > 12) {
                        continue;
                    }
                }

                $blocks[] = $block;

                if (count($blocks) >= 30) {
                    break;
                }
            }

            $sections[$section] = ['blocks' => $blocks];
        }

        $uploadsIn = is_array($input['uploads'] ?? null) ? $input['uploads'] : [];
        $allowedSlots = InvoiceLayoutFactory::UPLOAD_KEYS;

        foreach ($sections as $section) {
            foreach ($section['blocks'] as $block) {
                if ($block['type'] === 'image') {
                    $allowedSlots[] = $block['id'];
                }
            }
        }

        $uploads = [];

        foreach ($allowedSlots as $slot) {
            $fileId = $uploadsIn[$slot] ?? null;

            if (is_string($fileId) && $this->media->exists($fileId)) {
                $uploads[$slot] = $fileId;
            } elseif (in_array($slot, InvoiceLayoutFactory::UPLOAD_KEYS, true)) {
                $uploads[$slot] = null;
            }
        }

        return [
            'theme' => $theme,
            'fields' => $fields,
            'columns' => $columns,
            'uploads' => $uploads,
            'sections' => $sections,
        ];
    }

    /**
     * @param  array<string, bool>  $seen
     * @return array<string, mixed>|null
     */
    private function normalizeBlock(mixed $raw, array &$seen): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $type = (string) ($raw['type'] ?? '');

        if (! in_array($type, InvoiceLayoutFactory::BLOCK_TYPES, true)) {
            return null;
        }

        $custom = in_array($type, InvoiceLayoutFactory::CUSTOM_TYPES, true);
        $key = null;

        if ($type === 'bound') {
            $key = (string) ($raw['key'] ?? '');

            if (! in_array($key, InvoiceLayoutFactory::BOUND_KEYS, true)) {
                return null;
            }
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
            'align' => in_array($styleIn['align'] ?? null, ['left', 'center', 'right'], true) ? $styleIn['align'] : 'left',
            'font' => in_array($styleIn['font'] ?? null, InvoiceLayoutFactory::FONTS, true) ? $styleIn['font'] : null,
            'size' => isset($styleIn['size']) && is_numeric($styleIn['size']) ? $this->num($styleIn['size'], 6, 28, 10.5) : null,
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
            'gap' => isset($raw['gap']) && is_numeric($raw['gap']) ? $this->num($raw['gap'], 0, 30, 2.5) : null,
            'caption' => null,
            'style' => $style,
            'options' => [],
        ];

        if ($type === 'text') {
            $block['text'] = mb_substr($this->sanitizer->sanitize((string) ($raw['text'] ?? '')), 0, $this->richLimit());
        }

        if (in_array($type, ['logo', 'qr', 'signature', 'stamp', 'image'], true)) {
            $fallback = match ($type) {
                'logo' => 18.0,
                'qr' => 24.0,
                'signature' => 32.0,
                'stamp' => 26.0,
                default => 30.0,
            };
            $block['width_mm'] = $this->num($raw['width_mm'] ?? null, 4, 200, $fallback);
        }

        if ($type === 'line') {
            $block['thickness'] = (int) $this->num($raw['thickness'] ?? 1, 1, 8, 1);
        }

        if (in_array($type, ['signature', 'stamp', 'image'], true)) {
            $caption = trim(strip_tags((string) ($raw['caption'] ?? '')));
            $block['caption'] = $caption === '' ? null : mb_substr($caption, 0, 60);
        }

        $optionsIn = is_array($raw['options'] ?? null) ? $raw['options'] : [];

        if ($type === 'student_info') {
            foreach (['name', 'code', 'major', 'class', 'term', 'year'] as $option) {
                $block['options'][$option] = array_key_exists($option, $optionsIn) ? (bool) $optionsIn[$option] : true;
            }
        }

        if ($type === 'totals') {
            foreach (['subtotal', 'discount', 'total', 'paid', 'balance', 'balance_usd', 'balance_khr', 'words_en', 'words_kh'] as $option) {
                $block['options'][$option] = array_key_exists($option, $optionsIn) ? (bool) $optionsIn[$option] : true;
            }
        }

        return $block;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function validatePaper(array $data): array
    {
        $limits = (array) config('invoice_designer.limits', []);
        $papers = array_keys((array) config('invoice_designer.papers', []));
        $defaults = (array) config('invoice_designer.defaults', []);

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
        $paper = (array) config('invoice_designer.papers.'.$paperSize, []);

        if ($paperSize === 'custom') {
            $validated['custom_width_mm'] = (float) ($validated['custom_width_mm'] ?? $defaults['custom_width_mm'] ?? 210);
            $validated['custom_height_mm'] = (float) ($validated['custom_height_mm'] ?? $defaults['custom_height_mm'] ?? 297);
        }

        // Roll sizes (58mm / 80mm) are always portrait.
        if (! empty($paper['roll'])) {
            $validated['orientation'] = 'portrait';
        }

        [$width, $height] = $paperSize === 'custom'
            ? [(float) $validated['custom_width_mm'], (float) $validated['custom_height_mm']]
            : [(float) ($paper['width'] ?? 210), (float) ($paper['height'] ?? 297)];

        if ($validated['orientation'] === 'landscape' && empty($paper['roll'])) {
            [$width, $height] = [$height, $width];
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
        $max = (int) config('invoice_designer.limits.name', 100);
        $base = mb_substr(trim($base), 0, $max);
        $name = $base;
        $counter = 2;

        while (InvoiceTemplate::query()->where('name', $name)->exists()) {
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

    private function richLimit(): int
    {
        return max(1000, (int) config('invoice_designer.limits.max_rich_html', 20000));
    }
}