@extends('layouts.app')

@section('title', 'Invoice Designer · '.$template->name)

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .idz { --ink:#2b1419; --plum:#7a1424; --gold:#d9a521; font-family:'Kantumruy Pro','Kh Battambang',sans-serif; color:var(--ink); display:flex; flex-direction:column; gap:.75rem; padding:.25rem 0 1rem; }
    .idz button { font-family:inherit; cursor:pointer; }
    .idz [hidden] { display:none !important; }
    .idz :is(button,a,input,select,textarea):focus-visible { outline:3px solid rgba(217,165,33,.6); outline-offset:2px; }

    .idz-top { display:flex; flex-wrap:wrap; align-items:center; gap:.75rem; justify-content:space-between; background:#fff; border:1px solid #efe7e9; border-radius:1rem; padding:.65rem .85rem; box-shadow:0 10px 30px -24px rgba(90,15,27,.5); }
    .idz-top-left { display:flex; align-items:center; gap:.6rem; min-width:0; }
    .idz-back { display:inline-flex; width:2.25rem; height:2.25rem; align-items:center; justify-content:center; border-radius:.7rem; border:1px solid #efe7e9; background:#faf7f8; color:var(--plum); }
    .idz-title { font-weight:700; font-size:.95rem; display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
    .idz-sub { font-size:.72rem; color:#806a70; }
    .idz-dirty { color:#b45309; font-size:.7rem; font-weight:700; }
    .idz-top-actions { display:flex; gap:.4rem; flex-wrap:wrap; }
    .idz-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid #e6dcdf; background:#fff; color:#5a0f1b; border-radius:.7rem; padding:.5rem .75rem; font-size:.78rem; font-weight:700; }
    .idz-btn:hover { background:#fdf4f5; }
    .idz-btn:disabled { opacity:.45; cursor:not-allowed; }
    .idz-btn-save { background:linear-gradient(135deg,#f0c24a,#d9a521); border-color:transparent; color:#3b0a12; }
    .idz-btn-print { background:#0f766e; border-color:transparent; color:#fff; }
    .idz-btn-panel { display:none; background:#7a1424; color:#fff; border-color:transparent; }

    .idz-body { display:grid; grid-template-columns:minmax(0,1fr) 420px; gap:.85rem; height:calc(100vh - 190px); min-height:540px; }
    .idz-preview { display:flex; flex-direction:column; min-width:0; min-height:0; background:#efeceb; border:1px solid #e5dedf; border-radius:1rem; overflow:hidden; }
    .idz-tools { display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; padding:.5rem .65rem; background:#fff; border-bottom:1px solid #efe7e9; font-size:.75rem; }
    .idz-zoom { display:flex; align-items:center; gap:.15rem; border:1px solid #e6dcdf; border-radius:.65rem; padding:.1rem; }
    .idz-zoom button { width:1.9rem; height:1.9rem; border:0; background:transparent; border-radius:.5rem; font-weight:700; color:#5a0f1b; font-size:.9rem; }
    .idz-zoom span { min-width:3.2rem; text-align:center; font-weight:700; }
    .idz-tool-btn { border:1px solid #e6dcdf; background:#fff; color:#5a0f1b; border-radius:.65rem; padding:.35rem .7rem; font-size:.75rem; font-weight:700; }
    .idz-tool-btn[aria-pressed="true"] { background:#7a1424; border-color:#7a1424; color:#fff; }
    .idz-picker { display:flex; align-items:center; gap:.35rem; margin-left:auto; }
    .idz-picker select { border:1px solid #e6dcdf; border-radius:.6rem; padding:.3rem .5rem; font-size:.72rem; background:#fff; max-width:12rem; }
    .idz-stage { position:relative; flex:1; min-height:0; overflow:auto; padding:1.35rem 1.25rem; display:flex; justify-content:center; align-items:flex-start; background:repeating-linear-gradient(45deg,#efeceb 0 12px,#eae6e5 12px 24px); }
    .idz-paper-wrap { position:relative; flex:none; }
    .idz-frame { position:absolute; top:0; left:0; border:0; background:transparent; transform-origin:top left; pointer-events:none; box-shadow:0 10px 26px rgba(43,20,25,.18); }
    .idz-hits { position:absolute; inset:0; }
    .idz-hit { position:absolute; left:0; right:0; border:2px dashed transparent; background:transparent; padding:0; }
    .idz-hit:hover, .idz-hit:focus-visible { border-color:#9a1b2f; background:rgba(154,27,47,.05); }
    .idz-hit.is-active { border-color:#0f766e; background:rgba(15,118,110,.06); }
    .idz-hit-tag { position:absolute; left:0; top:0; transform:translateY(-100%); background:#9a1b2f; color:#fff; font-size:.66rem; font-weight:700; padding:.05rem .5rem; border-radius:.35rem .35rem 0 0; opacity:0; transition:opacity .12s; pointer-events:none; white-space:nowrap; }
    .idz-hit:hover .idz-hit-tag, .idz-hit:focus-visible .idz-hit-tag { opacity:1; }
    .idz-hit.is-active .idz-hit-tag { opacity:1; background:#0f766e; }
</style>
@php
    $contextLabel = str_starts_with((string) $designerConfig['contextSource'], 'invoice:')
        ? 'វិក្កយបត្រ '.substr((string) $designerConfig['contextSource'], 8)
        : 'ទិន្នន័យសាកល្បង (Sample)';
@endphp

<div class="idz" id="invoiceDesigner">
    <header class="idz-top">
        <div class="idz-top-left">
            <a class="idz-back" href="{{ route('admin.invoice-designer.index') }}" title="ត្រឡប់ទៅបញ្ជី template" aria-label="ត្រឡប់ក្រោយ"><i class="fas fa-arrow-left"></i></a>
            <div>
                <div class="idz-title">
                    <span id="idzTitle">{{ $template->name }}</span>
                    <span class="idz-dirty" id="idzDirty" hidden>● មិនទាន់ Save</span>
                </div>
                <div class="idz-sub" id="idzPaperInfo">{{ $contextLabel }}</div>
            </div>
        </div>
        <div class="idz-top-actions">
            <button type="button" class="idz-btn" id="idzUndo" title="Undo (Ctrl+Z)" disabled><i class="fas fa-rotate-left"></i><span>Undo</span></button>
            <button type="button" class="idz-btn" id="idzRedo" title="Redo (Ctrl+Shift+Z)" disabled><i class="fas fa-rotate-right"></i><span>Redo</span></button>
            <button type="button" class="idz-btn" id="idzReset" title="ត្រឡប់ទៅទិន្នន័យដែលបាន Save"><i class="fas fa-eraser"></i><span>Reset</span></button>
            <button type="button" class="idz-btn idz-btn-save" id="idzSave"><i class="fas fa-floppy-disk"></i><span>Save</span></button>
            <button type="button" class="idz-btn idz-btn-print" id="idzPrint"><i class="fas fa-print"></i><span>Print</span></button>
            <button type="button" class="idz-btn idz-btn-panel" id="idzPanelToggle" aria-expanded="false"><i class="fas fa-sliders"></i><span>កែ · Edit</span></button>
        </div>
    </header>

    <div class="idz-body">
        <section class="idz-preview" aria-label="Live preview">
            <div class="idz-tools">
                <div class="idz-zoom">
                    <button type="button" id="idzZoomOut" title="បង្រួម">−</button>
                    <span id="idzZoomLabel">100%</span>
                    <button type="button" id="idzZoomIn" title="ពង្រីក">+</button>
                </div>
                <button type="button" class="idz-tool-btn" id="idzFit" aria-pressed="true">Fit</button>
                <span id="idzPagesInfo">ទំព័រ 1</span>
                <form class="idz-picker" method="GET" action="{{ route('admin.invoice-designer.edit', ['template' => $template->template_id]) }}">
                    <label for="idzInvoice">ទិន្នន័យ៖</label>
                    <select id="idzInvoice" name="invoice" onchange="this.form.submit()">
                        <option value="0">Sample (សាកល្បង)</option>
                        @foreach ($recentInvoices as $invoiceRow)
                            <option value="{{ $invoiceRow->invoice_id }}" @selected(($designerConfig['selectedInvoiceId'] ?? null) === $invoiceRow->invoice_id)>
                                {{ $invoiceRow->invoice_number }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="idz-stage" id="idzStage">
                <div class="idz-paper-wrap" id="idzPaperWrap">
                    <iframe class="idz-frame" id="idzFrame" sandbox="allow-same-origin" title="Invoice live preview"></iframe>
                    <div class="idz-hits" id="idzHits">
                        <button type="button" class="idz-hit" data-section="header" aria-label="កែ Header"><span class="idz-hit-tag">Header · ក្បាល</span></button>
                        <button type="button" class="idz-hit" data-section="body" aria-label="កែ Body"><span class="idz-hit-tag">Body · តួ</span></button>
                        <button type="button" class="idz-hit" data-section="footer" aria-label="កែ Footer"><span class="idz-hit-tag">Footer · ក្បាលចុង</span></button>
                    </div>
                </div>
            </div>
        </section>
        <aside class="idz-panel" id="idzPanel" aria-label="ផ្ទាំងកែ">
            <div class="idz-panel-head">
                <button type="button" class="idz-tab" data-tab="paper" aria-selected="true">ក្រដាស</button>
                <button type="button" class="idz-tab" data-tab="header" aria-selected="false">Header</button>
                <button type="button" class="idz-tab" data-tab="body" aria-selected="false">Body</button>
                <button type="button" class="idz-tab" data-tab="footer" aria-selected="false">Footer</button>
                <button type="button" class="idz-panel-close" id="idzPanelClose" aria-label="បិទផ្ទាំងកែ">✕</button>
            </div>
            <div class="idz-panel-body">
                <section data-panel="paper">
                    <label class="idz-field">ឈ្មោះ template
                        <input type="text" class="idz-input" id="idzName" maxlength="100" value="{{ $template->name }}">
                    </label>
                    <div class="idz-row">
                        <label class="idz-field">ទំហំក្រដាស
                            <select class="idz-input" id="idzPaperSize">
                                @foreach (config('invoice_designer.papers') as $key => $paper)
                                    <option value="{{ $key }}" @selected($template->paper_size === $key)>{{ $paper['label'] ?? $key }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div>
                            <span class="idz-field">ទិសក្រដាស</span>
                            <div class="idz-seg" id="idzOrientation" role="group" aria-label="Orientation">
                                <button type="button" data-orient="portrait">Portrait</button>
                                <button type="button" data-orient="landscape">Landscape</button>
                            </div>
                        </div>
                    </div>
                    <div class="idz-row" id="idzCustomDims" @if ($template->paper_size !== 'custom') hidden @endif>
                        <label class="idz-field">ទទឹង (mm)
                            <input type="number" class="idz-input" id="idzCustomW" min="20" max="1200" step="0.1" value="{{ (float) ($template->custom_width_mm ?? 210) }}">
                        </label>
                        <label class="idz-field">កម្ពស់ (mm)
                            <input type="number" class="idz-input" id="idzCustomH" min="20" max="1200" step="0.1" value="{{ (float) ($template->custom_height_mm ?? 297) }}">
                        </label>
                    </div>
                    <p class="idz-hint" id="idzRollHint" hidden>ក្រដាសវិល (Thermal) តែងតែ Portrait ហើយកម្ពស់វែងតាមមាតិកា។</p>

                    <div class="idz-range-row">
                        <label class="idz-field" for="idzMarginSlider">Margin (mm) — អនុវត្តលើគែមទាំង ៤ <output id="idzMarginVal" class="idz-range-val"></output></label>
                        <input type="range" id="idzMarginSlider" min="0" max="30" step="0.5">
                    </div>
                    <div class="idz-row idz-row-4">
                        <label class="idz-field">លើ<input type="number" class="idz-input" id="idzMarginTop" min="0" max="60" step="0.5"></label>
                        <label class="idz-field">ស្តាំ<input type="number" class="idz-input" id="idzMarginRight" min="0" max="60" step="0.5"></label>
                        <label class="idz-field">ក្រោម<input type="number" class="idz-input" id="idzMarginBottom" min="0" max="60" step="0.5"></label>
                        <label class="idz-field">ឆ្វេង<input type="number" class="idz-input" id="idzMarginLeft" min="0" max="60" step="0.5"></label>
                    </div>

                    <h3 class="idz-sub">ពុម្ពអក្សរ និងពណ៌</h3>
                    <div class="idz-row">
                        <label class="idz-field">Font
                            <select class="idz-input" id="idzFont">
                                <option value="kh">Kh Battambang (ខ្មែរ)</option>
                                <option value="sans">Sans Serif (Arial)</option>
                                <option value="serif">Serif (Times New Roman)</option>
                            </select>
                        </label>
                        <label class="idz-field">ពណ៌អក្សរ
                            <input type="color" class="idz-color" id="idzTextColor">
                        </label>
                        <label class="idz-field">ពណ៌សំខាន់
                            <input type="color" class="idz-color" id="idzAccentColor">
                        </label>
                    </div>
                    <div class="idz-range-row">
                        <label class="idz-field">ទំហំអក្សរទូទៅ <output id="idzFontSizeVal" class="idz-range-val"></output></label>
                        <input type="range" id="idzFontSize" min="6" max="20" step="0.5">
                    </div>
                    <div class="idz-range-row">
                        <label class="idz-field">គម្លាតរវាងធាតុ <output id="idzGapVal" class="idz-range-val"></output></label>
                        <input type="range" id="idzGap" min="0" max="10" step="0.5">
                    </div>
                    <p class="idz-hint">ទិសក្រដាស / គែម / ពណ៌ ប្ដូរ Preview ភ្លាម។ ចុច Save ដើម្បីរក្សាទុក។</p>
                </section>
                <section data-panel="header" hidden>
                    <h3 class="idz-sub">ព័ត៌មានសាលា</h3>
                    <label class="idz-field">ឈ្មោះសាលា<input type="text" class="idz-input" data-field="school_name" maxlength="120"></label>
                    <label class="idz-field">ឈ្មោះសាលា (ខ្មែរ)<input type="text" class="idz-input" data-field="school_name_kh" maxlength="120"></label>
                    <label class="idz-field">អាសយដ្ឋាន<input type="text" class="idz-input" data-field="school_address" maxlength="200"></label>
                    <label class="idz-field">ទូរស័ព្ទ<input type="text" class="idz-input" data-field="school_phone" maxlength="60"></label>
                    <label class="idz-field">ចំណងជើង<input type="text" class="idz-input" data-field="document_title" maxlength="120"></label>

                    <h3 class="idz-sub">រូបភាព (Upload)</h3>
                    <div class="idz-upload" data-slot="logo">
                        <div class="idz-upload-head">
                            <b>Logo</b>
                            <span class="idz-upload-actions">
                                <button type="button" class="idz-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>
                                <button type="button" class="idz-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>
                            </span>
                        </div>
                        <div class="idz-upload-body">
                            <img class="idz-thumb" alt="" hidden>
                            <span class="idz-thumb-empty">មិនទាន់មានរូបភាព</span>
                            <label class="idz-slot-size">ទំហំ <input type="range" class="idz-slot-width" min="6" max="80" step="1" data-width-for="logo"><output class="idz-range-val" data-width-val="logo"></output></label>
                        </div>
                    </div>

                    <h3 class="idz-sub">ធាតុក្នុង Header</h3>
                    <p class="idz-hint">បើក/បិទ ធាតុនីមួយៗ · ប្ដូរលំដាប់ដោយ ▲ ▼ · ចុចលើឈ្មោះធាតុដើម្បីកែ (Bold, Italic, តម្រឹម, Font, ពណ៌, ទំហំ)។</p>
                    <div class="idz-blocks" data-section="header"></div>
                    <div class="idz-add">
                        <button type="button" class="idz-mini" data-add="text" data-section="header"><i class="fas fa-plus"></i> អត្ថបទ</button>
                        <button type="button" class="idz-mini" data-add="image" data-section="header"><i class="fas fa-image"></i> រូបភាព</button>
                        <button type="button" class="idz-mini" data-add="line" data-section="header"><i class="fas fa-minus"></i> បន្ទាត់</button>
                    </div>
                    <div class="idz-block-editor" data-section="header"></div>
                </section>

                <section data-panel="body" hidden>
                    <h3 class="idz-sub">កំណត់ចំណាំ (បង្ហាញក្នុង Body)</h3>
                    <textarea id="idzNotes" class="idz-rich" rows="4"></textarea>
                    @include('layouts.admin.invoice-designer._chips', ['editorId' => 'idzNotes'])

                    <h3 class="idz-sub">ធាតុក្នុង Body</h3>
                    <p class="idz-hint">ចុចលើធាតុដើម្បីកែ · បើក/បិទជួរឈរតារាង ឬជួរសរុបបានក្នុងប្រអប់កែខាងក្រោម។</p>
                    <div class="idz-blocks" data-section="body"></div>
                    <div class="idz-add">
                        <button type="button" class="idz-mini" data-add="text" data-section="body"><i class="fas fa-plus"></i> អត្ថបទ</button>
                        <button type="button" class="idz-mini" data-add="image" data-section="body"><i class="fas fa-image"></i> រូបភាព</button>
                        <button type="button" class="idz-mini" data-add="line" data-section="body"><i class="fas fa-minus"></i> បន្ទាត់</button>
                    </div>
                    <div class="idz-block-editor" data-section="body"></div>
                </section>
                <section data-panel="footer" hidden>
                    <h3 class="idz-sub">ព័ត៌មានធនាគារ</h3>
                    <label class="idz-field">ឈ្មោះធនាគារ<input type="text" class="idz-input" data-field="bank_name" maxlength="120"></label>
                    <label class="idz-field">ឈ្មោះគណនី<input type="text" class="idz-input" data-field="bank_account_name" maxlength="120"></label>
                    <label class="idz-field">លេខគណនី<input type="text" class="idz-input" data-field="bank_account_number" maxlength="60"></label>

                    <h3 class="idz-sub">កំណត់ចំណាំ / សារអរគុណ</h3>
                    <textarea id="idzFooterNote" class="idz-rich" rows="3"></textarea>
                    @include('layouts.admin.invoice-designer._chips', ['editorId' => 'idzFooterNote'])

                    <h3 class="idz-sub">រូបភាព (Upload)</h3>
                    <div class="idz-upload" data-slot="qr">
                        <div class="idz-upload-head">
                            <b>QR បង់ប្រាក់</b>
                            <span class="idz-upload-actions">
                                <button type="button" class="idz-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>
                                <button type="button" class="idz-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>
                            </span>
                        </div>
                        <div class="idz-upload-body">
                            <img class="idz-thumb" alt="" hidden>
                            <span class="idz-thumb-empty">មិនទាន់មានរូបភាព</span>
                            <label class="idz-slot-size">ទំហំ <input type="range" class="idz-slot-width" min="6" max="100" step="1" data-width-for="qr"><output class="idz-range-val" data-width-val="qr"></output></label>
                        </div>
                    </div>
                    <div class="idz-upload" data-slot="signature">
                        <div class="idz-upload-head">
                            <b>ហត្ថលេខា</b>
                            <span class="idz-upload-actions">
                                <button type="button" class="idz-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>
                                <button type="button" class="idz-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>
                            </span>
                        </div>
                        <div class="idz-upload-body">
                            <img class="idz-thumb" alt="" hidden>
                            <span class="idz-thumb-empty">មិនទាន់មានរូបភាព</span>
                            <label class="idz-slot-size">ទំហំ <input type="range" class="idz-slot-width" min="6" max="100" step="1" data-width-for="signature"><output class="idz-range-val" data-width-val="signature"></output></label>
                        </div>
                    </div>
                    <div class="idz-upload" data-slot="stamp">
                        <div class="idz-upload-head">
                            <b>ត្រា</b>
                            <span class="idz-upload-actions">
                                <button type="button" class="idz-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>
                                <button type="button" class="idz-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>
                            </span>
                        </div>
                        <div class="idz-upload-body">
                            <img class="idz-thumb" alt="" hidden>
                            <span class="idz-thumb-empty">មិនទាន់មានរូបភាព</span>
                            <label class="idz-slot-size">ទំហំ <input type="range" class="idz-slot-width" min="6" max="100" step="1" data-width-for="stamp"><output class="idz-range-val" data-width-val="stamp"></output></label>
                        </div>
                    </div>

                    <h3 class="idz-sub">ធាតុក្នុង Footer</h3>
                    <p class="idz-hint">ចុចលើធាតុដើម្បីកែ (Bold, Italic, តម្រឹម, ទំហំ) · ប្ដូរលំដាប់ដោយ ▲ ▼។</p>
                    <div class="idz-blocks" data-section="footer"></div>
                    <div class="idz-add">
                        <button type="button" class="idz-mini" data-add="text" data-section="footer"><i class="fas fa-plus"></i> អត្ថបទ</button>
                        <button type="button" class="idz-mini" data-add="image" data-section="footer"><i class="fas fa-image"></i> រូបភាព</button>
                        <button type="button" class="idz-mini" data-add="line" data-section="footer"><i class="fas fa-minus"></i> បន្ទាត់</button>
                    </div>
                    <div class="idz-block-editor" data-section="footer"></div>
                </section>
            </div>
        </aside>
    </div>
</div>

<div class="idz-backdrop" id="idzBackdrop" hidden></div>
<div class="idz-toast" id="idzToast" role="status" hidden></div>
<input type="file" id="idzFile" accept="image/png,image/jpeg,image/webp" hidden>
<style>
    .idz-panel { display:flex; flex-direction:column; min-height:0; background:#fff; border:1px solid #efe7e9; border-radius:1rem; overflow:hidden; }
    .idz-panel-head { display:flex; align-items:center; gap:.2rem; padding:.5rem .5rem; border-bottom:1px solid #efe7e9; background:#faf7f8; }
    .idz-tab { flex:1; border:0; background:transparent; border-radius:.6rem; padding:.45rem .3rem; font-size:.74rem; font-weight:700; color:#806a70; }
    .idz-tab[aria-selected="true"] { background:linear-gradient(115deg,#5a0f1b,#8a182c); color:#fff; }
    .idz-panel-close { display:none; border:0; background:transparent; font-size:.95rem; color:#5a0f1b; width:2rem; height:2rem; border-radius:.5rem; }
    .idz-panel-body { flex:1; min-height:0; overflow:auto; padding:.85rem; display:flex; flex-direction:column; gap:.8rem; }
    .idz-panel-body > section { display:flex; flex-direction:column; gap:.6rem; }
    .idz-field { display:block; font-size:.76rem; font-weight:600; color:#3b0a12; }
    .idz-input { display:block; width:100%; margin-top:.25rem; border:1.5px solid #e6dcdf; border-radius:.65rem; padding:.5rem .65rem; font-size:.82rem; font-weight:400; background:#fcfbfb; color:#1f2937; }
    .idz-color { display:block; width:100%; height:2.3rem; margin-top:.25rem; border:1.5px solid #e6dcdf; border-radius:.65rem; background:#fff; padding:.15rem; }
    .idz-row { display:grid; grid-template-columns:1fr 1fr; gap:.6rem; }
    .idz-row-4 { grid-template-columns:repeat(4,1fr); gap:.4rem; }
    .idz-seg { display:flex; gap:.25rem; background:#f3e8ea; border-radius:.7rem; padding:.2rem; margin-top:.25rem; }
    .idz-seg button { flex:1; border:0; background:transparent; border-radius:.55rem; padding:.42rem .3rem; font-size:.74rem; font-weight:700; color:#7a1424; }
    .idz-seg button[aria-pressed="true"] { background:#fff; box-shadow:0 2px 6px rgba(90,15,27,.12); }
    .idz-seg button:disabled { opacity:.35; cursor:not-allowed; }
    .idz-sub { font-size:.8rem; font-weight:700; color:#5a0f1b; margin-top:.35rem; padding-bottom:.2rem; border-bottom:1px dashed #e6dcdf; }
    .idz-hint { font-size:.7rem; color:#6f5a60; line-height:1.55; }
    .idz-range-row { display:grid; gap:.15rem; }
    .idz-range-row input[type=range] { width:100%; accent-color:#7a1424; }
    .idz-range-val { font-size:.72rem; font-weight:700; color:#7a1424; }
    .idz-mini { display:inline-flex; align-items:center; gap:.3rem; border:1px solid #e6dcdf; background:#fff; color:#5a0f1b; border-radius:.6rem; padding:.35rem .6rem; font-size:.72rem; font-weight:700; }
    .idz-mini:hover { background:#fdf4f5; }
    .idz-mini.danger { border-color:#fecdd3; color:#be123c; }
    .idz-rich { width:100%; border:1.5px solid #e6dcdf; border-radius:.65rem; padding:.5rem; font-size:.82rem; }
    .idz-chips { display:flex; flex-wrap:wrap; gap:.3rem; align-items:center; }
    .idz-chips-label { font-size:.7rem; color:#806a70; font-weight:600; }
    .idz-chip { border:1px solid #f3d9a4; background:#fdf6e0; color:#7a5a0a; border-radius:99px; padding:.15rem .55rem; font-size:.68rem; font-weight:700; }
    .idz-chip:hover { background:#f9ecbf; }
    .idz-blocks { display:grid; gap:.35rem; }
    .idz-blk { display:flex; align-items:center; gap:.35rem; border:1px solid #efe7e9; background:#faf7f8; border-radius:.7rem; padding:.35rem .45rem; }
    .idz-blk.is-selected { border-color:#7a1424; background:#fdf4f5; }
    .idz-blk.is-off .idz-blk-name { color:#a08b90; text-decoration:line-through; }
    .idz-blk-name { flex:1; min-width:0; border:0; background:transparent; text-align:left; font-size:.78rem; font-weight:700; color:#3b0a12; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding:.15rem 0; }
    .idz-switch { flex:none; position:relative; width:2.1rem; height:1.15rem; border:0; border-radius:99px; background:#d6c7ca; padding:0; transition:background .15s; }
    .idz-switch span { position:absolute; top:.15rem; left:.15rem; width:.85rem; height:.85rem; border-radius:50%; background:#fff; transition:transform .15s; }
    .idz-switch[aria-pressed="true"] { background:#0f766e; }
    .idz-switch[aria-pressed="true"] span { transform:translateX(.95rem); }
    .idz-ic { flex:none; width:1.7rem; height:1.7rem; border:1px solid #e6dcdf; background:#fff; border-radius:.5rem; color:#5a0f1b; font-size:.68rem; display:inline-flex; align-items:center; justify-content:center; }
    .idz-ic:disabled { opacity:.3; cursor:not-allowed; }
    .idz-ic.danger { border-color:#fecdd3; color:#be123c; }
    .idz-add { display:flex; flex-wrap:wrap; gap:.35rem; }
</style>
<style>
    .idz-upload { border:1px solid #efe7e9; border-radius:.8rem; padding:.55rem .65rem; background:#faf7f8; display:grid; gap:.45rem; }
    .idz-upload-head { display:flex; align-items:center; justify-content:space-between; gap:.4rem; font-size:.78rem; }
    .idz-upload-actions { display:inline-flex; gap:.3rem; }
    .idz-upload-body { display:flex; align-items:center; gap:.6rem; flex-wrap:wrap; }
    .idz-thumb { width:3.2rem; height:3.2rem; object-fit:contain; border:1px solid #e6dcdf; border-radius:.6rem; background:#fff; padding:.15rem; }
    .idz-thumb-empty { font-size:.7rem; color:#a08b90; }
    .idz-slot-size { flex:1; min-width:9rem; display:flex; align-items:center; gap:.35rem; font-size:.7rem; color:#6f5a60; }
    .idz-slot-size input[type=range] { flex:1; accent-color:#7a1424; }

    .idz-block-editor { display:grid; gap:.55rem; }
    .idz-be { border:1px solid #e6dcdf; border-radius:.8rem; padding:.65rem; background:#fbfaf9; display:grid; gap:.55rem; }
    .idz-be-title { font-size:.78rem; font-weight:700; color:#5a0f1b; display:flex; align-items:center; justify-content:space-between; gap:.4rem; }
    .idz-stylebar { display:flex; flex-wrap:wrap; gap:.3rem; align-items:center; }
    .idz-stylebar button { width:2rem; height:1.9rem; border:1px solid #e6dcdf; background:#fff; border-radius:.5rem; color:#5a0f1b; font-size:.78rem; display:inline-flex; align-items:center; justify-content:center; }
    .idz-stylebar button[aria-pressed="true"] { background:#7a1424; border-color:#7a1424; color:#fff; }
    .idz-stylebar .sep { width:1px; height:1.4rem; background:#e6dcdf; }
    .idz-toggles { display:flex; flex-wrap:wrap; gap:.3rem; }
    .idz-toggle { display:inline-flex; align-items:center; gap:.3rem; border:1px solid #e6dcdf; background:#fff; border-radius:99px; padding:.2rem .6rem; font-size:.7rem; font-weight:700; color:#5a0f1b; }
    .idz-toggle input { accent-color:#0f766e; }
    .idz-toast { position:fixed; left:50%; bottom:1.25rem; transform:translateX(-50%); background:#111827; color:#fff; font-size:.8rem; padding:.55rem 1rem; border-radius:.7rem; z-index:90; box-shadow:0 10px 30px rgba(0,0,0,.25); max-width:90vw; text-align:center; }
    .idz-toast.is-error { background:#be123c; }
    .idz-backdrop { position:fixed; inset:0; background:rgba(43,20,25,.35); z-index:55; }

    @media (max-width: 1024px) {
        .idz-body { grid-template-columns:1fr; height:auto; min-height:0; }
        .idz-preview { height:calc(100vh - 250px); min-height:360px; }
        .idz-btn-panel { display:inline-flex; }
        .idz-panel { position:fixed; left:0; right:0; bottom:0; z-index:60; max-height:84vh; border-radius:1.1rem 1.1rem 0 0; transform:translateY(106%); transition:transform .25s ease; box-shadow:0 -14px 40px rgba(43,20,25,.28); }
        .idz-panel.is-open { transform:translateY(0); }
        .idz-panel-close { display:inline-flex; align-items:center; justify-content:center; }
        .idz-picker { margin-left:0; width:100%; }
        .idz-picker select { max-width:none; flex:1; }
    }
</style>

<script>
    window.InvoiceDesignerConfig = {{ Illuminate\Support\Js::from($designerConfig) }};
    window.InvoiceDesignerInitialHtml = {{ Illuminate\Support\Js::from($initialHtml) }};
</script>
<script src="{{ asset('vendor/tinymce/tinymce.min.js') }}"></script>
<script src="{{ asset('js/invoice-designer.js') }}"></script>
@endsection
