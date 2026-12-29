@extends('layouts.app')

@section('title', 'Report Designer · '.$template->name)

@section('content')
<link href="https://fonts.googleapis.com/css2?family=Kantumruy+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .rpd { --ink:#2b1419; --plum:#7a1424; --gold:#d9a521; font-family:'Kantumruy Pro','Kh Battambang',sans-serif; color:var(--ink); display:flex; flex-direction:column; gap:.75rem; padding:.25rem 0 1rem; }
    .rpd button { font-family:inherit; cursor:pointer; }
    .rpd [hidden] { display:none !important; }
    .rpd :is(button,a,input,select,textarea):focus-visible { outline:3px solid rgba(217,165,33,.6); outline-offset:2px; }
    .rpd-top { display:flex; flex-wrap:wrap; align-items:center; gap:.75rem; justify-content:space-between; background:#fff; border:1px solid #efe7e9; border-radius:1rem; padding:.65rem .85rem; box-shadow:0 10px 30px -24px rgba(90,15,27,.5); }
    .rpd-top-left { display:flex; align-items:center; gap:.6rem; min-width:0; }
    .rpd-back { display:inline-flex; width:2.25rem; height:2.25rem; align-items:center; justify-content:center; border-radius:.7rem; border:1px solid #efe7e9; background:#faf7f8; color:var(--plum); }
    .rpd-title { font-weight:700; font-size:.95rem; display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
    .rpd-sub { font-size:.72rem; color:#806a70; }
    .rpd-dirty { color:#b45309; font-size:.7rem; font-weight:700; }
    .rpd-top-actions { display:flex; gap:.4rem; flex-wrap:wrap; }
    .rpd-btn { display:inline-flex; align-items:center; gap:.35rem; border:1px solid #e6dcdf; background:#fff; color:#5a0f1b; border-radius:.7rem; padding:.5rem .75rem; font-size:.78rem; font-weight:700; }
    .rpd-btn:hover { background:#fdf4f5; }
    .rpd-btn:disabled { opacity:.45; cursor:not-allowed; }
    .rpd-btn-save { background:linear-gradient(135deg,#f0c24a,#d9a521); border-color:transparent; color:#3b0a12; }
    .rpd-btn-print { background:#0f766e; border-color:transparent; color:#fff; }
    .rpd-btn-panel { display:none; background:#7a1424; color:#fff; border-color:transparent; }
    .rpd-body { display:grid; grid-template-columns:minmax(0,1fr) 430px; gap:.85rem; height:calc(100vh - 190px); min-height:540px; }
    .rpd-preview { display:flex; flex-direction:column; min-width:0; min-height:0; background:#efeceb; border:1px solid #e5dedf; border-radius:1rem; overflow:hidden; }
    .rpd-tools { display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; padding:.5rem .65rem; background:#fff; border-bottom:1px solid #efe7e9; font-size:.75rem; }
    .rpd-zoom { display:flex; align-items:center; gap:.15rem; border:1px solid #e6dcdf; border-radius:.65rem; padding:.1rem; }
    .rpd-zoom button { width:1.9rem; height:1.9rem; border:0; background:transparent; border-radius:.5rem; font-weight:700; color:#5a0f1b; font-size:.9rem; }
    .rpd-zoom span { min-width:3.2rem; text-align:center; font-weight:700; }
    .rpd-tool-btn { border:1px solid #e6dcdf; background:#fff; color:#5a0f1b; border-radius:.65rem; padding:.35rem .7rem; font-size:.75rem; font-weight:700; }
    .rpd-tool-btn[aria-pressed="true"] { background:#7a1424; border-color:#7a1424; color:#fff; }
    .rpd-picker { display:flex; align-items:center; gap:.35rem; margin-left:auto; }
    .rpd-picker select, .rpd-picker input { border:1px solid #e6dcdf; border-radius:.6rem; padding:.3rem .5rem; font-size:.72rem; background:#fff; }
    .rpd-stage { position:relative; flex:1; min-height:0; overflow:auto; padding:1.35rem 1.25rem; display:flex; justify-content:center; align-items:flex-start; background:repeating-linear-gradient(45deg,#efeceb 0 12px,#eae6e5 12px 24px); }
    .rpd-paper-wrap { position:relative; flex:none; }
    .rpd-frame { position:absolute; top:0; left:0; border:0; background:transparent; transform-origin:top left; pointer-events:none; box-shadow:0 10px 26px rgba(43,20,25,.18); }
    .rpd-hits { position:absolute; inset:0; }
    .rpd-hit { position:absolute; left:0; right:0; border:2px dashed transparent; background:transparent; padding:0; }
    .rpd-hit:hover, .rpd-hit:focus-visible { border-color:#9a1b2f; background:rgba(154,27,47,.05); }
    .rpd-hit.is-active { border-color:#0f766e; background:rgba(15,118,110,.06); }
    .rpd-hit-tag { position:absolute; left:0; top:0; transform:translateY(-100%); background:#9a1b2f; color:#fff; font-size:.66rem; font-weight:700; padding:.05rem .5rem; border-radius:.35rem .35rem 0 0; opacity:0; transition:opacity .12s; pointer-events:none; white-space:nowrap; }
    .rpd-hit:hover .rpd-hit-tag, .rpd-hit:focus-visible .rpd-hit-tag { opacity:1; }
    .rpd-hit.is-active .rpd-hit-tag { opacity:1; background:#0f766e; }
</style>

<div class="rpd" id="reportDesigner">
    <header class="rpd-top">
        <div class="rpd-top-left">
            <a class="rpd-back" href="{{ route('admin.report-designer.index') }}" title="ត្រឡប់ទៅបញ្ជី template" aria-label="ត្រឡប់ក្រោយ"><i class="fas fa-arrow-left"></i></a>
            <div>
                <div class="rpd-title">
                    <span id="rpdTitle">{{ $template->name }}</span>
                    <span class="rpd-dirty" id="rpdDirty" hidden>● មិនទាន់ Save</span>
                </div>
                <div class="rpd-sub" id="rpdInfo">ទិន្នន័យ៖ {{ $report['label'] }}</div>
            </div>
        </div>
        <div class="rpd-top-actions">
            <button type="button" class="rpd-btn" id="rpdUndo" title="Undo (Ctrl+Z)" disabled><i class="fas fa-rotate-left"></i><span>Undo</span></button>
            <button type="button" class="rpd-btn" id="rpdRedo" title="Redo (Ctrl+Shift+Z)" disabled><i class="fas fa-rotate-right"></i><span>Redo</span></button>
            <button type="button" class="rpd-btn" id="rpdReset" title="ត្រឡប់ទៅទិន្នន័យដែលបាន Save"><i class="fas fa-eraser"></i><span>Reset</span></button>
            <button type="button" class="rpd-btn rpd-btn-save" id="rpdSave"><i class="fas fa-floppy-disk"></i><span>Save</span></button>
            <button type="button" class="rpd-btn rpd-btn-print" id="rpdPrint"><i class="fas fa-print"></i><span>Print</span></button>
            <button type="button" class="rpd-btn rpd-btn-panel" id="rpdPanelToggle" aria-expanded="false"><i class="fas fa-sliders"></i><span>កែ · Edit</span></button>
        </div>
    </header>

    <div class="rpd-body">
        <section class="rpd-preview" aria-label="Live preview">
            <div class="rpd-tools">
                <div class="rpd-zoom">
                    <button type="button" id="rpdZoomOut" title="បង្រួម">−</button>
                    <span id="rpdZoomLabel">100%</span>
                    <button type="button" id="rpdZoomIn" title="ពង្រីក">+</button>
                </div>
                <button type="button" class="rpd-tool-btn" id="rpdFit" aria-pressed="true">Fit</button>
                <span id="rpdPagesInfo">ទំព័រ 1</span>
                <form class="rpd-picker" method="GET" action="{{ route('admin.report-designer.edit', ['template' => $template->report_template_id]) }}">
                    <label for="rpdPeriod">ទិន្នន័យ៖</label>
                    <select id="rpdPeriod" name="period" onchange="this.form.submit()">
                        <option value="day" @selected($designerConfig['period'] === 'day')>ប្រចាំថ្ងៃ (ប្រតិបត្តិការ)</option>
                        <option value="month" @selected($designerConfig['period'] === 'month')>ប្រចាំខែ (សរុប)</option>
                        <option value="year" @selected($designerConfig['period'] === 'year')>ប្រចាំឆ្នាំ (សរុប)</option>
                        <option value="card_fee" @selected($designerConfig['period'] === 'card_fee')>សិស្សបានបង់ថ្លៃកាត</option>
                    </select>
                    <input type="date" name="date" value="{{ $designerConfig['date'] }}" onchange="this.form.submit()">
                </form>
            </div>
            <div class="rpd-stage" id="rpdStage">
                <div class="rpd-paper-wrap" id="rpdPaperWrap">
                    <iframe class="rpd-frame" id="rpdFrame" sandbox="allow-same-origin" title="Report live preview"></iframe>
                    <div class="rpd-hits" id="rpdHits">
                        <button type="button" class="rpd-hit" data-section="header" aria-label="កែ Header"><span class="rpd-hit-tag">Header · ក្បាល</span></button>
                        <button type="button" class="rpd-hit" data-section="body" aria-label="កែ Body"><span class="rpd-hit-tag">Body · តួតារាង</span></button>
                        <button type="button" class="rpd-hit" data-section="footer" aria-label="កែ Footer"><span class="rpd-hit-tag">Footer · ក្បាលចុង</span></button>
                    </div>
                </div>
            </div>
        </section>


        <aside class="rpd-panel" id="rpdPanel" aria-label="ផ្ទាំងកែ">
            <div class="rpd-panel-head">
                <button type="button" class="rpd-tab" data-tab="paper" aria-selected="true">ក្រដាស</button>
                <button type="button" class="rpd-tab" data-tab="header" aria-selected="false">Header</button>
                <button type="button" class="rpd-tab" data-tab="body" aria-selected="false">Body</button>
                <button type="button" class="rpd-tab" data-tab="footer" aria-selected="false">Footer</button>
                <button type="button" class="rpd-panel-close" id="rpdPanelClose" aria-label="បិទផ្ទាំងកែ">✕</button>
            </div>
            <div class="rpd-panel-body">
                <section data-panel="paper">
                    <label class="rpd-field">ឈ្មោះ template
                        <input type="text" class="rpd-input" id="rpdName" maxlength="100" value="{{ $template->name }}">
                    </label>
                    <div class="rpd-row">
                        <label class="rpd-field">ទំហំក្រដាស
                            <select class="rpd-input" id="rpdPaperSize">
                                @foreach (config('report_designer.papers') as $key => $paper)
                                    <option value="{{ $key }}" @selected($template->paper_size === $key)>{{ $paper['label'] ?? $key }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div>
                            <span class="rpd-field">ទិសក្រដាស</span>
                            <div class="rpd-seg" id="rpdOrientation" role="group" aria-label="Orientation">
                                <button type="button" data-orient="portrait">Portrait</button>
                                <button type="button" data-orient="landscape">Landscape</button>
                            </div>
                        </div>
                    </div>
                    <div class="rpd-row" id="rpdCustomDims" @if ($template->paper_size !== 'custom') hidden @endif>
                        <label class="rpd-field">ទទឹង (mm)
                            <input type="number" class="rpd-input" id="rpdCustomW" min="20" max="1200" step="0.1" value="{{ (float) ($template->custom_width_mm ?? 297) }}">
                        </label>
                        <label class="rpd-field">កម្ពស់ (mm)
                            <input type="number" class="rpd-input" id="rpdCustomH" min="20" max="1200" step="0.1" value="{{ (float) ($template->custom_height_mm ?? 210) }}">
                        </label>
                    </div>
                    <div class="rpd-range-row">
                        <label class="rpd-field" for="rpdMarginSlider">Margin (mm) — អនុវត្តលើគែមទាំង ៤ <output id="rpdMarginVal" class="rpd-range-val"></output></label>
                        <input type="range" id="rpdMarginSlider" min="0" max="30" step="0.5">
                    </div>
                    <div class="rpd-row rpd-row-4">
                        <label class="rpd-field">លើ<input type="number" class="rpd-input" id="rpdMarginTop" min="0" max="60" step="0.5"></label>
                        <label class="rpd-field">ស្តាំ<input type="number" class="rpd-input" id="rpdMarginRight" min="0" max="60" step="0.5"></label>
                        <label class="rpd-field">ក្រោម<input type="number" class="rpd-input" id="rpdMarginBottom" min="0" max="60" step="0.5"></label>
                        <label class="rpd-field">ឆ្វេង<input type="number" class="rpd-input" id="rpdMarginLeft" min="0" max="60" step="0.5"></label>
                    </div>

                    <h3 class="rpd-sub">ពុម្ពអក្សរ និងពណ៌</h3>
                    <div class="rpd-row">
                        <label class="rpd-field">Font
                            <select class="rpd-input" id="rpdFont">
                                <option value="kh">Kh Battambang (ខ្មែរ)</option>
                                <option value="sans">Sans Serif (Arial)</option>
                                <option value="serif">Serif (Times New Roman)</option>
                            </select>
                        </label>
                        <label class="rpd-field">ពណ៌អក្សរ
                            <input type="color" class="rpd-color" id="rpdTextColor">
                        </label>
                    </div>
                    <div class="rpd-row">
                        <label class="rpd-field">ពណ៌សំខាន់ (Accent)
                            <input type="color" class="rpd-color" id="rpdAccentColor">
                        </label>
                        <label class="rpd-field">ពណ៌ក្បាលតារាង
                            <input type="color" class="rpd-color" id="rpdHeaderBg">
                        </label>
                    </div>
                    <div class="rpd-row">
                        <label class="rpd-field">ពណ៌អក្សរក្បាលតារាង
                            <input type="color" class="rpd-color" id="rpdHeaderColor">
                        </label>
                        <div>
                            <span class="rpd-field">ស៊ុមតារាង</span>
                            <button type="button" class="rpd-switch" id="rpdBorder" aria-pressed="true"><span></span></button>
                        </div>
                    </div>
                    <div class="rpd-range-row">
                        <label class="rpd-field">ទំហំអក្សរទូទៅ <output id="rpdFontSizeVal" class="rpd-range-val"></output></label>
                        <input type="range" id="rpdFontSize" min="6" max="20" step="0.5">
                    </div>
                    <div class="rpd-range-row">
                        <label class="rpd-field">គម្លាតរវាងធាតុ <output id="rpdGapVal" class="rpd-range-val"></output></label>
                        <input type="range" id="rpdGap" min="0" max="10" step="0.5">
                    </div>
                    <p class="rpd-hint">ក្រដាស A3 / A4 / A5 / Letter / Legal · Portrait/Landscape · Margin — Fit ១ ទំព័រទទឹង និងលេខទំព័រ ត្រូវបានអនុវត្តនៅពេល Export Excel។</p>
                </section>

                <section data-panel="header" hidden>
                    <h3 class="rpd-sub">ព័ត៌មានសាលា</h3>
                    <label class="rpd-field">ឈ្មោះសាលា<input type="text" class="rpd-input" data-field="school_name" maxlength="120"></label>
                    <label class="rpd-field">ឈ្មោះសាលា (ខ្មែរ)<input type="text" class="rpd-input" data-field="school_name_kh" maxlength="120"></label>
                    <label class="rpd-field">អាសយដ្ឋាន<input type="text" class="rpd-input" data-field="school_address" maxlength="200"></label>
                    <label class="rpd-field">ទូរស័ព្ទ<input type="text" class="rpd-input" data-field="school_phone" maxlength="60"></label>
                    <label class="rpd-field">ចំណងជើងរបាយការណ៍<input type="text" class="rpd-input" data-field="document_title" maxlength="120"></label>

                    <h3 class="rpd-sub">Logo</h3>
                    <div class="rpd-upload" data-slot="logo">
                        <div class="rpd-upload-head">
                            <b>Logo</b>
                            <span class="rpd-upload-actions">
                                <button type="button" class="rpd-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>
                                <button type="button" class="rpd-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>
                            </span>
                        </div>
                        <div class="rpd-upload-body">
                            <img class="rpd-thumb" alt="" hidden>
                            <span class="rpd-thumb-empty">មិនទាន់មានរូបភាព</span>
                        </div>
                        <p class="rpd-hint">Logo បង្ហាញក្នុង Live Preview និង Print/PDF (Excel គ្មានរូបភាពទេ — បង្ហាញជាអក្សរ)។</p>
                    </div>

                    <h3 class="rpd-sub">ធាតុក្នុង Header</h3>
                    <p class="rpd-hint">បើក/បិទ ធាតុនីមួយៗ · ប្ដូរលំដាប់ដោយ ▲ ▼ · ចុចលើឈ្មោះធាតុដើម្បីកែ (Bold, Italic, តម្រឹម, Font, ពណ៌, ទំហំ)។</p>
                    <div class="rpd-blocks" data-blocks="header"></div>
                    <div class="rpd-add">
                        <button type="button" class="rpd-mini" data-add="text" data-section="header"><i class="fas fa-plus"></i> អត្ថបទ</button>
                        <button type="button" class="rpd-mini" data-add="line" data-section="header"><i class="fas fa-minus"></i> បន្ទាត់</button>
                    </div>
                    <div class="rpd-block-editor" data-block-editor="header"></div>
                </section>


                <section data-panel="body" hidden>
                    <h3 class="rpd-sub">ជម្រើសតារាង</h3>
                    <div class="rpd-toggles">
                        <button type="button" class="rpd-toggle" data-option="show_totals_row" aria-pressed="true"><i class="fas fa-check"></i> បន្ទាត់សរុប (SUM/SUMIF)</button>
                        <button type="button" class="rpd-toggle" data-option="show_grand_total" aria-pressed="true"><i class="fas fa-check"></i> សរុបរួម</button>
                        <button type="button" class="rpd-toggle" data-option="repeat_header" aria-pressed="true"><i class="fas fa-check"></i> ក្បាលតារាងឡើងវិញគ្រប់ទំព័រ</button>
                    </div>

                    <h3 class="rpd-sub">ពណ៌ក្បាលតារាង</h3>
                    <div class="rpd-row">
                        <label class="rpd-field">ពណ៌ផ្ទៃក្បាលតារាង
                            <input type="color" class="rpd-color" data-theme="header_bg">
                        </label>
                        <label class="rpd-field">ពណ៌អក្សរក្បាលតារាង
                            <input type="color" class="rpd-color" data-theme="header_color">
                        </label>
                    </div>

                    <h3 class="rpd-sub">ជួរឈរ — ប្រតិបត្តិការ (ប្រចាំថ្ងៃ)</h3>
                    <p class="rpd-hint">បើក/បិទ · ប្ដូរឈ្មោះ · លំដាប់ (▲ ▼) · ទទឹង · តម្រឹម · ដិត។</p>
                    <div class="rpd-cols" data-columns="transactions"></div>

                    <h3 class="rpd-sub">ជួរឈរ — សរុប (ប្រចាំខែ / ឆ្នាំ)</h3>
                    <div class="rpd-cols" data-columns="summary"></div>

                    <h3 class="rpd-sub">ជួរឈរ — ថ្លៃកាត (សិស្សបានបង់ថ្លៃកាត)</h3>
                    <p class="rpd-hint">ប្រើសម្រាប់ Form «សិស្សបានបង់ថ្លៃកាត» ដែល Cashier ទាញយក។</p>
                    <div class="rpd-cols" data-columns="card_fee"></div>

                    <h3 class="rpd-sub">ធាតុក្នុង Body</h3>
                    <div class="rpd-blocks" data-blocks="body"></div>
                    <div class="rpd-add">
                        <button type="button" class="rpd-mini" data-add="text" data-section="body"><i class="fas fa-plus"></i> អត្ថបទ</button>
                        <button type="button" class="rpd-mini" data-add="line" data-section="body"><i class="fas fa-minus"></i> បន្ទាត់</button>
                    </div>
                    <div class="rpd-block-editor" data-block-editor="body"></div>
                </section>

                <section data-panel="footer" hidden>
                    <h3 class="rpd-sub">ហត្ថលេខា (អក្សរ)</h3>
                    <label class="rpd-field">អ្នករៀបចំ<input type="text" class="rpd-input" data-field="prepared_by" maxlength="120"></label>
                    <label class="rpd-field">អ្នកពិនិត្យ<input type="text" class="rpd-input" data-field="checked_by" maxlength="120"></label>
                    <label class="rpd-field">អ្នកអនុម័ត<input type="text" class="rpd-input" data-field="approved_by" maxlength="120"></label>
                    <label class="rpd-field">សារអរគុណ / កំណត់ចំណាំ
                        <textarea class="rpd-input" data-field="footer_note" rows="3" maxlength="300"></textarea>
                    </label>

                    <h3 class="rpd-sub">រូបភាព (Upload)</h3>
                    <div class="rpd-upload" data-slot="signature">
                        <div class="rpd-upload-head">
                            <b>ហត្ថលេខា</b>
                            <span class="rpd-upload-actions">
                                <button type="button" class="rpd-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>
                                <button type="button" class="rpd-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>
                            </span>
                        </div>
                        <div class="rpd-upload-body">
                            <img class="rpd-thumb" alt="" hidden>
                            <span class="rpd-thumb-empty">មិនទាន់មានរូបភាព</span>
                        </div>
                    </div>
                    <div class="rpd-upload" data-slot="stamp">
                        <div class="rpd-upload-head">
                            <b>ត្រា</b>
                            <span class="rpd-upload-actions">
                                <button type="button" class="rpd-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>
                                <button type="button" class="rpd-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>
                            </span>
                        </div>
                        <div class="rpd-upload-body">
                            <img class="rpd-thumb" alt="" hidden>
                            <span class="rpd-thumb-empty">មិនទាន់មានរូបភាព</span>
                        </div>
                    </div>

                    <h3 class="rpd-sub">ធាតុក្នុង Footer</h3>
                    <p class="rpd-hint">បើក/បិទ · ប្ដូរលំដាប់ ▲ ▼ · ចុចលើឈ្មោះដើម្បីកែអក្សរចំណងជើង (Caption) និងទំហំ។</p>
                    <div class="rpd-blocks" data-blocks="footer"></div>
                    <div class="rpd-add">
                        <button type="button" class="rpd-mini" data-add="text" data-section="footer"><i class="fas fa-plus"></i> អត្ថបទ</button>
                        <button type="button" class="rpd-mini" data-add="line" data-section="footer"><i class="fas fa-minus"></i> បន្ទាត់</button>
                    </div>
                    <div class="rpd-block-editor" data-block-editor="footer"></div>
                </section>
            </div>
        </aside>
    </div>
</div>

<div class="rpd-backdrop" id="rpdBackdrop" hidden></div>
<div class="rpd-toast" id="rpdToast" role="status" hidden></div>
<input type="file" id="rpdFile" accept="image/png,image/jpeg,image/webp" hidden>


<style>
    .rpd-panel { display:flex; flex-direction:column; min-height:0; background:#fff; border:1px solid #efe7e9; border-radius:1rem; overflow:hidden; }
    .rpd-panel-head { display:flex; align-items:center; gap:.2rem; padding:.5rem .5rem; border-bottom:1px solid #efe7e9; background:#faf7f8; }
    .rpd-tab { flex:1; border:0; background:transparent; border-radius:.6rem; padding:.45rem .3rem; font-size:.74rem; font-weight:700; color:#806a70; }
    .rpd-tab[aria-selected="true"] { background:linear-gradient(115deg,#5a0f1b,#8a182c); color:#fff; }
    .rpd-panel-close { display:none; border:0; background:transparent; font-size:.95rem; color:#5a0f1b; width:2rem; height:2rem; border-radius:.5rem; }
    .rpd-panel-body { flex:1; min-height:0; overflow:auto; padding:.85rem; display:flex; flex-direction:column; gap:.8rem; }
    .rpd-panel-body > section { display:flex; flex-direction:column; gap:.6rem; }
    .rpd-field { display:block; font-size:.76rem; font-weight:600; color:#3b0a12; }
    .rpd-input { display:block; width:100%; margin-top:.25rem; border:1.5px solid #e6dcdf; border-radius:.65rem; padding:.5rem .65rem; font-size:.82rem; font-weight:400; background:#fcfbfb; color:#1f2937; }
    .rpd-color { display:block; width:100%; height:2.3rem; margin-top:.25rem; border:1.5px solid #e6dcdf; border-radius:.65rem; background:#fff; padding:.15rem; }
    .rpd-row { display:grid; grid-template-columns:1fr 1fr; gap:.6rem; }
    .rpd-row-4 { grid-template-columns:repeat(4,1fr); gap:.4rem; }
    .rpd-seg { display:flex; gap:.25rem; background:#f3e8ea; border-radius:.7rem; padding:.2rem; margin-top:.25rem; }
    .rpd-seg button { flex:1; border:0; background:transparent; border-radius:.55rem; padding:.42rem .3rem; font-size:.74rem; font-weight:700; color:#7a1424; }
    .rpd-seg button[aria-pressed="true"] { background:#fff; box-shadow:0 2px 6px rgba(90,15,27,.12); }
    .rpd-sub { font-size:.8rem; font-weight:700; color:#5a0f1b; margin-top:.35rem; padding-bottom:.2rem; border-bottom:1px dashed #e6dcdf; }
    .rpd-hint { font-size:.7rem; color:#6f5a60; line-height:1.55; }
    .rpd-range-row { display:grid; gap:.15rem; }
    .rpd-range-row input[type=range] { width:100%; accent-color:#7a1424; }
    .rpd-range-val { font-size:.72rem; font-weight:700; color:#7a1424; }
    .rpd-mini { display:inline-flex; align-items:center; gap:.3rem; border:1px solid #e6dcdf; background:#fff; color:#5a0f1b; border-radius:.6rem; padding:.35rem .6rem; font-size:.72rem; font-weight:700; }
    .rpd-mini:hover { background:#fdf4f5; }
    .rpd-mini.danger { border-color:#fecdd3; color:#be123c; }
    .rpd-blocks { display:grid; gap:.35rem; }
    .rpd-blk { display:flex; align-items:center; gap:.35rem; border:1px solid #efe7e9; background:#faf7f8; border-radius:.7rem; padding:.35rem .45rem; }
    .rpd-blk.is-selected { border-color:#7a1424; background:#fdf4f5; }
    .rpd-blk.is-off .rpd-blk-name { color:#a08b90; text-decoration:line-through; }
    .rpd-blk-name { flex:1; min-width:0; border:0; background:transparent; text-align:left; font-size:.78rem; font-weight:700; color:#3b0a12; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding:.15rem 0; }
    .rpd-switch { position:relative; width:2.1rem; height:1.15rem; border:0; border-radius:99px; background:#d6c7ca; padding:0; transition:background .15s; margin-top:.35rem; }
    .rpd-switch span { position:absolute; top:.15rem; left:.15rem; width:.85rem; height:.85rem; border-radius:50%; background:#fff; transition:transform .15s; }
    .rpd-switch[aria-pressed="true"] { background:#0f766e; }
    .rpd-switch[aria-pressed="true"] span { transform:translateX(.95rem); }
    .rpd-ic { flex:none; width:1.7rem; height:1.7rem; border:1px solid #e6dcdf; background:#fff; border-radius:.5rem; color:#5a0f1b; font-size:.68rem; display:inline-flex; align-items:center; justify-content:center; }
    .rpd-ic:disabled { opacity:.3; cursor:not-allowed; }
    .rpd-ic.danger { border-color:#fecdd3; color:#be123c; }
    .rpd-add { display:flex; flex-wrap:wrap; gap:.35rem; }
</style>


<style>
    .rpd-upload { border:1px solid #efe7e9; border-radius:.8rem; padding:.55rem .65rem; background:#faf7f8; display:grid; gap:.45rem; }
    .rpd-upload-head { display:flex; align-items:center; justify-content:space-between; gap:.4rem; font-size:.78rem; }
    .rpd-upload-actions { display:inline-flex; gap:.3rem; }
    .rpd-upload-body { display:flex; align-items:center; gap:.6rem; flex-wrap:wrap; }
    .rpd-thumb { width:3.2rem; height:3.2rem; object-fit:contain; border:1px solid #e6dcdf; border-radius:.6rem; background:#fff; padding:.15rem; }
    .rpd-thumb-empty { font-size:.7rem; color:#a08b90; }
    .rpd-block-editor { display:grid; gap:.55rem; }
    .rpd-be { border:1px solid #e6dcdf; border-radius:.8rem; padding:.65rem; background:#fbfaf9; display:grid; gap:.55rem; }
    .rpd-be-title { font-size:.78rem; font-weight:700; color:#5a0f1b; }
    .rpd-stylebar { display:flex; flex-wrap:wrap; gap:.3rem; align-items:center; }
    .rpd-stylebar button { width:2rem; height:1.9rem; border:1px solid #e6dcdf; background:#fff; border-radius:.5rem; color:#5a0f1b; font-size:.78rem; display:inline-flex; align-items:center; justify-content:center; }
    .rpd-stylebar button[aria-pressed="true"] { background:#7a1424; border-color:#7a1424; color:#fff; }
    .rpd-toggles { display:flex; flex-wrap:wrap; gap:.3rem; }
    .rpd-toggle { display:inline-flex; align-items:center; gap:.3rem; border:1px solid #e6dcdf; background:#fff; border-radius:99px; padding:.25rem .65rem; font-size:.7rem; font-weight:700; color:#5a0f1b; }
    .rpd-toggle[aria-pressed="false"] { opacity:.55; }
    .rpd-cols { display:grid; gap:.4rem; }
    .rpd-col { display:grid; grid-template-columns:1.6rem minmax(0,1fr) 3.4rem 4.6rem 1.9rem 1.7rem 1.7rem; gap:.3rem; align-items:center; border:1px solid #efe7e9; background:#faf7f8; border-radius:.7rem; padding:.3rem .35rem; }
    .rpd-col.is-off { opacity:.6; }
    .rpd-col input[type=text] { border:1px solid #e6dcdf; border-radius:.45rem; padding:.25rem .4rem; font-size:.74rem; min-width:0; }
    .rpd-col input[type=number] { border:1px solid #e6dcdf; border-radius:.45rem; padding:.25rem .3rem; font-size:.74rem; width:100%; }
    .rpd-col select { border:1px solid #e6dcdf; border-radius:.45rem; padding:.25rem .2rem; font-size:.72rem; width:100%; }
    .rpd-toast { position:fixed; left:50%; bottom:1.25rem; transform:translateX(-50%); background:#111827; color:#fff; font-size:.8rem; padding:.55rem 1rem; border-radius:.7rem; z-index:90; box-shadow:0 10px 30px rgba(0,0,0,.25); max-width:90vw; text-align:center; }
    .rpd-toast.is-error { background:#be123c; }
    .rpd-backdrop { position:fixed; inset:0; background:rgba(43,20,25,.35); z-index:55; }
    @media (max-width: 1024px) {
        .rpd-body { grid-template-columns:1fr; height:auto; min-height:0; }
        .rpd-preview { height:calc(100vh - 250px); min-height:360px; }
        .rpd-btn-panel { display:inline-flex; }
        .rpd-panel { position:fixed; left:0; right:0; bottom:0; z-index:60; max-height:84vh; border-radius:1.1rem 1.1rem 0 0; transform:translateY(106%); transition:transform .25s ease; box-shadow:0 -14px 40px rgba(43,20,25,.28); }
        .rpd-panel.is-open { transform:translateY(0); }
        .rpd-panel-close { display:inline-flex; align-items:center; justify-content:center; }
        .rpd-picker { margin-left:0; width:100%; }
    }
</style>

<script>
    window.ReportDesignerConfig = {{ Illuminate\Support\Js::from($designerConfig) }};
    window.ReportDesignerInitialHtml = {{ Illuminate\Support\Js::from($initialHtml) }};
</script>
<script src="{{ asset('js/report-designer.js') }}"></script>
@endsection

