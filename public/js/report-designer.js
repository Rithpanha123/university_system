/*
 * Report Designer — visual editor for the payment report Excel (boxes, buttons
 * and toggles only).
 *
 * Admin never writes HTML or code: the report is an ordered list of blocks
 * (Header / Body / Footer) plus an ordered list of table columns. The server
 * renders the preview HTML (ReportDocumentRenderer) and this script only shows
 * it inside a sandboxed iframe (sandbox="allow-same-origin", no allow-scripts),
 * so the Live Preview, Print and the Excel export always come from the same
 * design. Nothing is written to the database until Save is pressed.
 */
(function () {
    'use strict';

    var cfg = window.ReportDesignerConfig;
    var root = document.getElementById('reportDesigner');
    if (!cfg || !root) return;

    var PX_PER_MM = 96 / 25.4;
    var SECTIONS = ['header', 'body', 'footer'];
    var COLUMN_GROUPS = ['transactions', 'summary'];
    var CUSTOM_TYPES = ['text', 'image', 'line'];

    var LABELS = {
        bound: {
            school_name: 'ឈ្មោះសាលា', school_name_kh: 'ឈ្មោះសាលា (ខ្មែរ)', school_address: 'អាសយដ្ឋាន',
            school_phone: 'ទូរស័ព្ទ', document_title: 'ចំណងជើង', period_label: 'កាលបរិច្ឆេទ / រយៈពេល',
            printed_at: 'ពេលបោះពុម្ព', prepared_by: 'អ្នករៀបចំ', checked_by: 'អ្នកពិនិត្យ',
            approved_by: 'អ្នកអនុម័ត', footer_note: 'សារអរគុណ'
        },
        logo: 'Logo', signature: 'ហត្ថលេខា', stamp: 'ត្រា', image: 'រូបភាព',
        line: 'បន្ទាត់', text: 'អត្ថបទ', table: 'តារាងរបាយការណ៍',
        method_summary: 'សរុបតាមវិធីបង់ប្រាក់', totals: 'សរុបរួម', page_number: 'លេខទំព័រ'
    };

    var FONTS = [
        { key: '', label: 'តាមទូទៅ (Theme)' },
        { key: 'kh', label: 'Kh Battambang' },
        { key: 'sans', label: 'Sans Serif (Arial)' },
        { key: 'serif', label: 'Serif (Times)' }
    ];

    function $(id) { return document.getElementById(id); }
    function all(selector, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(selector)); }
    function num(value, fallback) { var n = parseFloat(value); return isFinite(n) ? n : fallback; }
    function round1(v) { return (Math.round(v * 10) / 10).toString(); }
    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    var el = {
        frame: $('rpdFrame'), wrap: $('rpdPaperWrap'), stage: $('rpdStage'),
        panel: $('rpdPanel'), backdrop: $('rpdBackdrop'), toast: $('rpdToast'),
        title: $('rpdTitle'), info: $('rpdInfo'), dirty: $('rpdDirty'),
        undo: $('rpdUndo'), redo: $('rpdRedo'), reset: $('rpdReset'), save: $('rpdSave'), print: $('rpdPrint'),
        panelToggle: $('rpdPanelToggle'), panelClose: $('rpdPanelClose'),
        zoomIn: $('rpdZoomIn'), zoomOut: $('rpdZoomOut'), zoomLabel: $('rpdZoomLabel'), fit: $('rpdFit'), pagesInfo: $('rpdPagesInfo'),
        name: $('rpdName'), paperSize: $('rpdPaperSize'), customDims: $('rpdCustomDims'), customW: $('rpdCustomW'), customH: $('rpdCustomH'),
        orientation: $('rpdOrientation'),
        marginSlider: $('rpdMarginSlider'), marginVal: $('rpdMarginVal'),
        marginTop: $('rpdMarginTop'), marginRight: $('rpdMarginRight'), marginBottom: $('rpdMarginBottom'), marginLeft: $('rpdMarginLeft'),
        font: $('rpdFont'), textColor: $('rpdTextColor'), accentColor: $('rpdAccentColor'),
        headerBg: $('rpdHeaderBg'), headerColor: $('rpdHeaderColor'), border: $('rpdBorder'),
        fontSize: $('rpdFontSize'), fontSizeVal: $('rpdFontSizeVal'), gap: $('rpdGap'), gapVal: $('rpdGapVal'),
        file: $('rpdFile'),
        hitButtons: all('.rpd-hit'), tabs: all('.rpd-tab'), panels: all('.rpd-panel-body > [data-panel]')
    };

    if (!el.frame || !el.wrap) return;

    // ------------------------------------------------------------------ state
    function fromTemplate(t) {
        t = t || {};
        return {
            name: String(t.name || ''),
            paper_size: String(t.paper_size || 'A4'),
            orientation: String(t.orientation || 'landscape'),
            custom_width_mm: num(t.custom_width_mm, 297),
            custom_height_mm: num(t.custom_height_mm, 210),
            margin_top: num(t.margin_top, 10),
            margin_right: num(t.margin_right, 10),
            margin_bottom: num(t.margin_bottom, 10),
            margin_left: num(t.margin_left, 10),
            layout: JSON.parse(JSON.stringify(t.layout || {}))
        };
    }

    var state = fromTemplate(cfg.template);
    var savedSnapshot = snapshot();
    var history = [savedSnapshot];
    var historyIndex = 0;
    var historyTimer = null;
    var renderTimer = null;
    var previewSeq = 0;
    var previewAbort = null;
    var toastTimer = null;
    var pendingSlot = null;
    var saving = false;
    var ui = { tab: 'paper', block: null };
    var zoom = 1;
    var fitMode = true;
    var pages = 1;
    var contentHeightPx = 0;

    function snapshot() { return JSON.stringify(state); }

    function layout() {
        if (!state.layout || typeof state.layout !== 'object') {
            state.layout = {};
        }
        state.layout.theme = state.layout.theme || {};
        state.layout.fields = state.layout.fields || {};
        state.layout.columns = state.layout.columns || {};
        state.layout.options = state.layout.options || {};
        state.layout.uploads = state.layout.uploads || {};
        state.layout.sections = state.layout.sections || {};
        return state.layout;
    }

    function sectionBlocks(section) {
        var l = layout();
        l.sections[section] = l.sections[section] || { blocks: [] };
        l.sections[section].blocks = l.sections[section].blocks || [];
        return l.sections[section].blocks;
    }

    function columns(group) {
        var l = layout();
        l.columns[group] = l.columns[group] || [];
        return l.columns[group];
    }

    function findBlock(section, id) {
        return sectionBlocks(section).filter(function (b) { return b.id === id; })[0] || null;
    }

    function selectedBlock() {
        return ui.block ? findBlock(ui.block.section, ui.block.id) : null;
    }

    function blockLabel(block) {
        if (block.type === 'bound') return LABELS.bound[block.key] || 'អត្ថបទ';
        return LABELS[block.type] || block.type;
    }

    function paperDims(st) {
        var def = (cfg.papers || {})[st.paper_size] || {};
        var width, height;

        if (st.paper_size === 'custom' || !def.width) {
            width = num(st.custom_width_mm, 297);
            height = num(st.custom_height_mm, 210);
        } else {
            width = num(def.width, 210);
            height = num(def.height, 297);
        }

        if (st.orientation === 'landscape') {
            return { w: Math.max(width, height), h: Math.min(width, height) };
        }

        return { w: Math.min(width, height), h: Math.max(width, height) };
    }


    // ---------------------------------------------------------------- preview
    function payload() {
        return {
            name: state.name,
            paper_size: state.paper_size,
            orientation: state.orientation,
            custom_width_mm: state.custom_width_mm,
            custom_height_mm: state.custom_height_mm,
            margin_top: state.margin_top,
            margin_right: state.margin_right,
            margin_bottom: state.margin_bottom,
            margin_left: state.margin_left,
            layout: state.layout,
            period: cfg.period,
            date: cfg.date
        };
    }

    function schedulePreview() {
        if (renderTimer) clearTimeout(renderTimer);
        renderTimer = setTimeout(requestPreview, 180);
    }

    function requestPreview() {
        renderTimer = null;
        var seq = ++previewSeq;

        if (previewAbort) {
            try { previewAbort.abort(); } catch (e) { /* ignore */ }
        }

        previewAbort = (typeof AbortController !== 'undefined') ? new AbortController() : null;

        fetch(cfg.urls.preview, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload()),
            signal: previewAbort ? previewAbort.signal : undefined
        }).then(function (response) {
            return response.json();
        }).then(function (data) {
            if (seq !== previewSeq) return;
            if (data && data.ok && data.html) showHtml(data.html);
        }).catch(function (error) {
            if (error && error.name === 'AbortError') return;
        });
    }

    function showHtml(html) {
        var p = paperDims(state);
        el.frame.style.width = p.w + 'mm';
        el.frame.style.height = '40px';
        el.frame.style.transform = 'scale(' + zoom + ')';
        el.frame.srcdoc = html;
    }

    function onFrameLoad() {
        var doc = el.frame.contentDocument;
        if (!doc || !doc.body) return;

        var sheet = doc.querySelector('.rpd-sheet');
        if (!sheet) return;

        var p = paperDims(state);
        var pageHeightPx = p.h * PX_PER_MM;

        el.frame.style.height = '40px';
        var measured = Math.max(sheet.scrollHeight, doc.documentElement.scrollHeight, Math.ceil(pageHeightPx));
        contentHeightPx = measured;
        el.frame.style.height = measured + 'px';

        pages = Math.max(1, Math.ceil((measured - 2) / pageHeightPx));

        addGuides(doc, sheet, pageHeightPx, pages);
        applyZoomLayout();
        syncChrome();
    }

    function addGuides(doc, sheet, pageHeightPx, pageCount) {
        var old = doc.querySelector('.rpd-guides');
        if (old && old.parentNode) old.parentNode.removeChild(old);

        if (!(pageHeightPx > 0)) return;

        var guide = doc.createElement('div');
        guide.className = 'rpd-guides';
        guide.style.cssText = 'position:absolute;inset:0;pointer-events:none;z-index:5;'
            + 'background-image:repeating-linear-gradient(to bottom, rgba(0,0,0,0) 0, rgba(0,0,0,0) '
            + (pageHeightPx - 1) + 'px, rgba(154,27,47,.45) ' + (pageHeightPx - 1) + 'px, rgba(154,27,47,.45) '
            + pageHeightPx + 'px);';
        sheet.appendChild(guide);
    }

    function layoutOverlay() {
        var doc = el.frame.contentDocument;
        if (!doc) return;

        var p = paperDims(state);
        var widthPx = p.w * PX_PER_MM;

        el.hitButtons.forEach(function (btn) {
            var name = btn.getAttribute('data-section');
            var node = doc.querySelector('.rpd-section-' + name);

            if (!node) {
                btn.hidden = true;
                return;
            }

            var rect = node.getBoundingClientRect();
            var top = rect.top + (doc.documentElement.scrollTop || 0) + (doc.body ? doc.body.scrollTop : 0);

            btn.hidden = false;
            btn.style.left = '0px';
            btn.style.width = Math.round(widthPx * zoom) + 'px';
            btn.style.top = Math.round(top * zoom) + 'px';
            btn.style.height = Math.max(18, Math.round(rect.height * zoom)) + 'px';
            btn.classList.toggle('is-active', ui.tab === name);
        });
    }

    function applyZoomLayout() {
        var p = paperDims(state);
        var widthPx = p.w * PX_PER_MM;

        el.frame.style.transform = 'scale(' + zoom + ')';
        el.wrap.style.width = Math.round(widthPx * zoom) + 'px';
        el.wrap.style.height = Math.round(contentHeightPx * zoom) + 'px';
        el.zoomLabel.textContent = Math.round(zoom * 100) + '%';

        layoutOverlay();
    }

    function computeFit() {
        var p = paperDims(state);
        var widthPx = p.w * PX_PER_MM;
        var available = (el.stage.clientWidth || 900) - 56;
        return Math.min(2, Math.max(0.2, available / widthPx));
    }

    function applyFit() {
        fitMode = true;
        zoom = computeFit();
        el.fit.setAttribute('aria-pressed', 'true');
        applyZoomLayout();
    }

    function setZoom(value) {
        fitMode = false;
        zoom = Math.min(3, Math.max(0.2, value));
        el.fit.setAttribute('aria-pressed', 'false');
        applyZoomLayout();
    }

    el.frame.addEventListener('load', onFrameLoad);
    if (typeof window.ReportDesignerInitialHtml === 'string' && window.ReportDesignerInitialHtml) {
        showHtml(window.ReportDesignerInitialHtml);
    }

    // ----------------------------------------------------------------- chrome
    function toast(message, isError) {
        el.toast.textContent = message;
        el.toast.classList.toggle('is-error', !!isError);
        el.toast.hidden = false;
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.toast.hidden = true; }, isError ? 5000 : 2600);
    }

    function syncChrome() {
        var p = paperDims(state);
        var theme = layout().theme || {};
        var paperLabel = ((cfg.papers || {})[state.paper_size] || {}).label || state.paper_size;

        el.title.textContent = state.name || '(គ្មានឈ្មោះ)';
        el.info.textContent = paperLabel + ' · ' + round1(p.w) + ' × ' + round1(p.h) + ' mm · '
            + (state.orientation === 'landscape' ? 'Landscape' : 'Portrait');
        el.dirty.hidden = snapshot() === savedSnapshot;
        el.pagesInfo.textContent = pages > 1 ? pages + ' ទំព័រ' : 'ទំព័រ 1';
        el.fontSizeVal.textContent = round1(num(theme.font_size, 9.5)) + ' pt';
        el.gapVal.textContent = round1(num(theme.gap, 2)) + ' mm';
        el.marginVal.textContent = round1(Math.max(state.margin_top, state.margin_right, state.margin_bottom, state.margin_left)) + ' mm';
        el.undo.disabled = historyIndex <= 0;
        el.redo.disabled = historyIndex >= history.length - 1;
    }

    function syncPaperForm() {
        var theme = layout().theme || {};

        el.name.value = state.name;
        el.paperSize.value = state.paper_size;
        el.customW.value = state.custom_width_mm;
        el.customH.value = state.custom_height_mm;
        el.customDims.hidden = state.paper_size !== 'custom';
        el.marginTop.value = state.margin_top;
        el.marginRight.value = state.margin_right;
        el.marginBottom.value = state.margin_bottom;
        el.marginLeft.value = state.margin_left;
        el.marginSlider.value = Math.min(30, Math.max(0, Math.max(state.margin_top, state.margin_right, state.margin_bottom, state.margin_left)));
        el.font.value = theme.font || 'kh';
        el.textColor.value = theme.text_color || '#1f2937';
        el.accentColor.value = theme.accent_color || '#7a1424';
        el.headerBg.value = theme.header_bg || theme.accent_color || '#7a1424';
        el.headerColor.value = theme.header_color || '#ffffff';
        el.fontSize.value = num(theme.font_size, 9.5);
        el.gap.value = num(theme.gap, 2);
        el.border.setAttribute('aria-pressed', theme.border === false ? 'false' : 'true');

        all('#rpdOrientation [data-orient]').forEach(function (btn) {
            btn.setAttribute('aria-pressed', btn.getAttribute('data-orient') === state.orientation ? 'true' : 'false');
        });

        // Colour inputs repeated in the Body tab (table header colours).
        all('[data-theme]').forEach(function (input) {
            var key = input.getAttribute('data-theme');
            var fallback = key === 'header_bg' ? (theme.accent_color || '#7a1424') : '#ffffff';
            input.value = theme[key] || fallback;
        });
    }

    function syncFields() {
        var fields = layout().fields || {};
        all('[data-field]').forEach(function (input) {
            var key = input.getAttribute('data-field');
            var value = fields[key] == null ? '' : String(fields[key]);
            if (input.value !== value) input.value = value;
        });
    }

    function syncOptions() {
        var options = layout().options || {};
        all('[data-option]').forEach(function (btn) {
            var key = btn.getAttribute('data-option');
            btn.setAttribute('aria-pressed', options[key] === false ? 'false' : 'true');
        });
    }

    function uploadUrl(fileId) {
        return String(cfg.urls.media || '').replace('__FILE__', encodeURIComponent(fileId));
    }

    function syncUploads() {
        var uploads = layout().uploads || {};

        all('.rpd-upload[data-slot]').forEach(function (box) {
            var slot = box.getAttribute('data-slot');
            var fileId = uploads[slot] || '';
            var img = box.querySelector('.rpd-thumb');
            var empty = box.querySelector('.rpd-thumb-empty');
            if (!img) return;

            if (fileId) {
                img.src = uploadUrl(fileId);
                img.hidden = false;
                if (empty) empty.hidden = true;
            } else {
                img.removeAttribute('src');
                img.hidden = true;
                if (empty) empty.hidden = false;
            }
        });
    }

    function syncTabs() {
        el.tabs.forEach(function (tab) {
            tab.setAttribute('aria-selected', tab.getAttribute('data-tab') === ui.tab ? 'true' : 'false');
        });
        el.panels.forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-panel') !== ui.tab;
        });
        layoutOverlay();
    }

    function selectTab(tab, openPanel) {
        if (SECTIONS.indexOf(tab) !== -1 || tab === 'paper') {
            ui.tab = tab;
        }
        syncTabs();

        if (openPanel && window.matchMedia('(max-width: 1024px)').matches) {
            el.panel.classList.add('is-open');
            el.backdrop.hidden = false;
            el.panelToggle.setAttribute('aria-expanded', 'true');
        }
    }


    // ----------------------------------------------------------------- blocks
    function renderBlocks(section) {
        var host = root.querySelector('[data-blocks="' + section + '"]');
        if (!host) return;

        var blocks = sectionBlocks(section);
        var html = '';

        blocks.forEach(function (block, index) {
            var selected = ui.block && ui.block.section === section && ui.block.id === block.id;
            var off = block.enabled === false;

            html += '<div class="rpd-blk' + (selected ? ' is-selected' : '') + (off ? ' is-off' : '') + '" data-id="' + esc(block.id) + '">'
                + '<button type="button" class="rpd-switch" data-act="toggle" aria-pressed="' + (off ? 'false' : 'true') + '" title="បើក/បិទ"><span></span></button>'
                + '<button type="button" class="rpd-blk-name" data-act="select">' + esc(blockLabel(block)) + '</button>'
                + '<button type="button" class="rpd-ic" data-act="up"' + (index === 0 ? ' disabled' : '') + ' title="ឡើងលើ">▲</button>'
                + '<button type="button" class="rpd-ic" data-act="down"' + (index === blocks.length - 1 ? ' disabled' : '') + ' title="ចុះក្រោម">▼</button>'
                + (CUSTOM_TYPES.indexOf(block.type) !== -1
                    ? '<button type="button" class="rpd-ic danger" data-act="delete" title="លុប">✕</button>'
                    : '')
                + '</div>';
        });

        host.innerHTML = html || '<p class="rpd-hint">គ្មានធាតុទេ។</p>';
    }

    function renderBlockEditor(section) {
        var host = root.querySelector('[data-block-editor="' + section + '"]');
        if (!host) return;

        var block = ui.block && ui.block.section === section ? selectedBlock() : null;

        if (!block) {
            host.innerHTML = '';
            return;
        }

        var style = block.style || {};
        var themeSize = num((layout().theme || {}).font_size, 9.5);
        var html = '<div class="rpd-be">';
        html += '<div class="rpd-be-title">' + esc(blockLabel(block)) + '</div>';

        if (block.type === 'bound' && (block.key === 'prepared_by' || block.key === 'checked_by' || block.key === 'approved_by')) {
            html += '<label class="rpd-field">អក្សរចំណងជើង (Caption)<input type="text" class="rpd-input" data-bstyle="caption" value="' + esc(block.caption || '') + '" maxlength="60"></label>';
        }

        if (block.type === 'text') {
            html += '<label class="rpd-field">អត្ថបទ<textarea class="rpd-input" data-btext rows="2" maxlength="400">' + esc(block.text || '') + '</textarea></label>';
        }

        if (block.type === 'line') {
            html += '<label class="rpd-field">កម្រាស់បន្ទាត់<input type="number" class="rpd-input" data-bnum="thickness" min="1" max="8" step="1" value="' + num(block.thickness, 1) + '"></label>';
        }

        if (block.type === 'logo' || block.type === 'signature' || block.type === 'stamp' || block.type === 'image') {
            html += '<label class="rpd-field">ទទឹង (mm)<input type="number" class="rpd-input" data-bnum="width_mm" min="4" max="200" step="1" value="' + num(block.width_mm, 24) + '"></label>';
            if (block.type !== 'logo') {
                html += '<label class="rpd-field">អក្សរចំណងជើង<input type="text" class="rpd-input" data-bstyle="caption" value="' + esc(block.caption || '') + '" maxlength="60"></label>';
            }
        }

        html += '<div class="rpd-stylebar">'
            + '<button type="button" data-bstyle="bold" aria-pressed="' + (style.bold ? 'true' : 'false') + '" title="ដិត"><b>B</b></button>'
            + '<button type="button" data-bstyle="italic" aria-pressed="' + (style.italic ? 'true' : 'false') + '" title="ទ្រេត"><i>I</i></button>'
            + '<button type="button" data-bstyle="align" data-value="left" aria-pressed="' + ((style.align || 'left') === 'left' ? 'true' : 'false') + '" title="តម្រឹមឆ្វេង">&#8676;</button>'
            + '<button type="button" data-bstyle="align" data-value="center" aria-pressed="' + (style.align === 'center' ? 'true' : 'false') + '" title="តម្រឹមកណ្តាល">&#8801;</button>'
            + '<button type="button" data-bstyle="align" data-value="right" aria-pressed="' + (style.align === 'right' ? 'true' : 'false') + '" title="តម្រឹមស្តាំ">&#8677;</button>'
            + '</div>';

        html += '<div class="rpd-row">'
            + '<label class="rpd-field">Font<select class="rpd-input" data-bstyle="font">'
            + FONTS.map(function (f) {
                return '<option value="' + esc(f.key) + '"' + ((style.font || '') === f.key ? ' selected' : '') + '>' + esc(f.label) + '</option>';
            }).join('')
            + '</select></label>'
            + '<label class="rpd-field">ពណ៌<input type="color" class="rpd-color" data-bstyle="color" value="' + esc(style.color || '#1f2937') + '"></label>'
            + '</div>';

        html += '<div class="rpd-range-row"><label class="rpd-field">ទំហំអក្សរ '
            + '<output class="rpd-range-val" data-size-val>' + round1(num(style.size, themeSize)) + ' pt</output></label>'
            + '<input type="range" data-bstyle="size" min="6" max="24" step="0.5" value="' + num(style.size, themeSize) + '"></div>';

        html += '</div>';
        host.innerHTML = html;
    }

    function selectBlock(section, id) {
        ui.block = { section: section, id: id };
        renderBlocks('header');
        renderBlocks('body');
        renderBlocks('footer');
        renderBlockEditor('header');
        renderBlockEditor('body');
        renderBlockEditor('footer');
    }


    // ---------------------------------------------------------------- columns
    function renderColumns(group) {
        var host = root.querySelector('[data-columns="' + group + '"]');
        if (!host) return;

        var list = columns(group);
        var html = '';

        list.forEach(function (col, index) {
            html += '<div class="rpd-col' + (col.enabled === false ? ' is-off' : '') + '" data-key="' + esc(col.key) + '">'
                + '<button type="button" class="rpd-switch" data-cact="toggle" aria-pressed="' + (col.enabled === false ? 'false' : 'true') + '" title="បើក/បិទ"><span></span></button>'
                + '<input type="text" data-cfield="label" value="' + esc(col.label || '') + '" maxlength="60" title="ឈ្មោះជួរឈរ">'
                + '<input type="number" data-cfield="width" value="' + num(col.width, 16) + '" min="5" max="80" step="1" title="ទទឹង">'
                + '<select data-cfield="align" title="តម្រឹម">'
                + '<option value="left"' + (col.align === 'left' ? ' selected' : '') + '>ឆ្វេង</option>'
                + '<option value="center"' + (col.align === 'center' ? ' selected' : '') + '>កណ្តាល</option>'
                + '<option value="right"' + (col.align === 'right' ? ' selected' : '') + '>ស្តាំ</option>'
                + '</select>'
                + '<button type="button" class="rpd-ic" data-cact="bold" aria-pressed="' + (col.bold ? 'true' : 'false') + '" title="ដិត"><b>B</b></button>'
                + '<button type="button" class="rpd-ic" data-cact="up"' + (index === 0 ? ' disabled' : '') + ' title="ឡើងលើ">▲</button>'
                + '<button type="button" class="rpd-ic" data-cact="down"' + (index === list.length - 1 ? ' disabled' : '') + ' title="ចុះក្រោម">▼</button>'
                + '</div>';
        });

        host.innerHTML = html || '<p class="rpd-hint">គ្មានជួរឈរទេ។</p>';
    }

    function syncAll() {
        syncPaperForm();
        syncFields();
        syncOptions();
        syncUploads();
        renderBlocks('header');
        renderBlocks('body');
        renderBlocks('footer');
        renderBlockEditor('header');
        renderBlockEditor('body');
        renderBlockEditor('footer');
        renderColumns('transactions');
        renderColumns('summary');
        renderColumns('card_fee');
        syncTabs();
        syncChrome();
    }

    // ---------------------------------------------------------------- history
    function pushHistory() {
        var snap = snapshot();

        if (history[historyIndex] === snap) return;

        history = history.slice(0, historyIndex + 1);
        history.push(snap);

        if (history.length > 60) history.shift();

        historyIndex = history.length - 1;
    }

    function touch() {
        if (historyTimer) clearTimeout(historyTimer);
        historyTimer = setTimeout(pushHistory, 420);

        syncChrome();
        schedulePreview();
    }

    function applySnapshot(snap) {
        state = JSON.parse(snap);
        syncAll();
        schedulePreview();
    }

    function undo() {
        if (historyIndex <= 0) return;
        historyIndex--;
        applySnapshot(history[historyIndex]);
    }

    function redo() {
        if (historyIndex >= history.length - 1) return;
        historyIndex++;
        applySnapshot(history[historyIndex]);
    }

    function reset() {
        state = JSON.parse(savedSnapshot);
        history = [savedSnapshot];
        historyIndex = 0;
        ui.block = null;
        syncAll();
        schedulePreview();
        toast('បានត្រឡប់ទៅទិន្នន័យដែលបាន Save។');
    }

    function save() {
        if (saving) return;

        saving = true;
        el.save.disabled = true;

        fetch(cfg.urls.update, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload())
        }).then(function (response) {
            return response.json().then(function (data) {
                return { ok: response.ok, data: data };
            });
        }).then(function (result) {
            if (!result.ok || !result.data || !result.data.ok) {
                var message = 'រក្សាទុកមិនបានទេ។ សូមពិនិត្យគែម (margin) ឬទំហំក្រដាស។';
                if (result.data && result.data.errors) {
                    var first = Object.keys(result.data.errors)[0];
                    if (first) message = result.data.errors[first][0];
                } else if (result.data && result.data.message) {
                    message = result.data.message;
                }
                toast(message, true);
                return;
            }

            state = fromTemplate(result.data.template);
            savedSnapshot = snapshot();
            history = [savedSnapshot];
            historyIndex = 0;
            syncAll();
            toast(result.data.message || 'បានរក្សាទុកដោយជោគជ័យ។');
        }).catch(function () {
            toast('ការតភ្ជាប់មានបញ្ហា។ សូមព្យាយាមម្ដងទៀត។', true);
        }).then(function () {
            saving = false;
            el.save.disabled = false;
        });
    }

    function printReport() {
        var url = cfg.urls.print + '?autoprint=1&period=' + encodeURIComponent(cfg.period) + '&date=' + encodeURIComponent(cfg.date);
        window.open(url, '_blank', 'noopener');
    }


    // ----------------------------------------------------------------- events
    function closest(node, selector) {
        while (node && node.nodeType === 1) {
            if (node.matches ? node.matches(selector) : false) return node;
            node = node.parentNode;
        }
        return null;
    }

    function blockFromEvent(target) {
        var row = closest(target, '.rpd-blk');
        var host = row ? closest(row, '[data-blocks]') : null;
        if (!row || !host) return null;
        return { section: host.getAttribute('data-blocks'), id: row.getAttribute('data-id') };
    }

    function columnFromEvent(target) {
        var row = closest(target, '.rpd-col');
        var host = row ? closest(row, '[data-columns]') : null;
        if (!row || !host) return null;
        return { group: host.getAttribute('data-columns'), key: row.getAttribute('data-key') };
    }

    function moveItem(list, index, delta) {
        var target = index + delta;
        if (index < 0 || target < 0 || target >= list.length) return;
        var item = list.splice(index, 1)[0];
        list.splice(target, 0, item);
    }

    function indexByKey(list, key, field) {
        for (var i = 0; i < list.length; i++) {
            if ((field === 'id' ? list[i].id : list[i].key) === key) return i;
        }
        return -1;
    }

    root.addEventListener('click', function (event) {
        var target = event.target;
        var orient = closest(target, '[data-orient]');

        if (orient) {
            state.orientation = orient.getAttribute('data-orient');
            syncPaperForm();
            touch();
            return;
        }

        if (closest(target, '#rpdBorder')) {
            layout().theme.border = layout().theme.border === false;
            syncPaperForm();
            touch();
            return;
        }

        var option = closest(target, '[data-option]');
        if (option) {
            var optionKey = option.getAttribute('data-option');
            layout().options[optionKey] = layout().options[optionKey] === false;
            syncOptions();
            touch();
            return;
        }

        var tab = closest(target, '.rpd-tab');
        if (tab) {
            selectTab(tab.getAttribute('data-tab'), false);
            return;
        }

        var hit = closest(target, '.rpd-hit');
        if (hit) {
            selectTab(hit.getAttribute('data-section'), true);
            return;
        }

        if (target.id === 'rpdPanelClose' || target.id === 'rpdBackdrop') {
            el.panel.classList.remove('is-open');
            el.backdrop.hidden = true;
            el.panelToggle.setAttribute('aria-expanded', 'false');
            return;
        }

        var actBtn = closest(target, '[data-act]');
        if (actBtn) {
            var ref = blockFromEvent(actBtn);
            if (!ref) return;

            var blocks = sectionBlocks(ref.section);
            var index = indexByKey(blocks, ref.id, 'id');
            if (index < 0) return;

            var act = actBtn.getAttribute('data-act');

            if (act === 'select') {
                selectBlock(ref.section, ref.id);
                return;
            }

            if (act === 'toggle') {
                blocks[index].enabled = blocks[index].enabled === false;
            } else if (act === 'up') {
                moveItem(blocks, index, -1);
            } else if (act === 'down') {
                moveItem(blocks, index, 1);
            } else if (act === 'delete') {
                blocks.splice(index, 1);
                if (ui.block && ui.block.id === ref.id) ui.block = null;
            }

            renderBlocks(ref.section);
            renderBlockEditor(ref.section);
            touch();
        }
    });


    root.addEventListener('click', function (event) {
        var target = event.target;

        var addBtn = closest(target, '[data-add]');
        if (addBtn) {
            var section = addBtn.getAttribute('data-section');
            var type = addBtn.getAttribute('data-add');
            var id = 'blk_' + Math.random().toString(16).slice(2, 10);
            var block = {
                id: id, type: type, enabled: true, key: null,
                text: type === 'text' ? 'អត្ថបទថ្មី' : '',
                width_mm: null, thickness: 1, gap: null, caption: null,
                style: { bold: false, italic: false, align: 'left', font: null, size: null, color: null },
                options: {}
            };

            sectionBlocks(section).push(block);
            selectBlock(section, id);
            touch();
            return;
        }

        var styleBtn = closest(target, '[data-bstyle]');
        if (styleBtn && styleBtn.tagName === 'BUTTON') {
            var block2 = selectedBlock();
            if (!block2) return;

            block2.style = block2.style || {};
            var name = styleBtn.getAttribute('data-bstyle');

            if (name === 'bold' || name === 'italic') {
                block2.style[name] = !block2.style[name];
            } else if (name === 'align') {
                block2.style.align = styleBtn.getAttribute('data-value') || 'left';
            }

            renderBlockEditor(ui.block.section);
            touch();
            return;
        }

        var cactBtn = closest(target, '[data-cact]');
        if (cactBtn) {
            var cref = columnFromEvent(cactBtn);
            if (!cref) return;

            var list = columns(cref.group);
            var cindex = indexByKey(list, cref.key, 'key');
            if (cindex < 0) return;

            var cact = cactBtn.getAttribute('data-cact');

            if (cact === 'toggle') {
                list[cindex].enabled = list[cindex].enabled === false;
            } else if (cact === 'bold') {
                list[cindex].bold = !list[cindex].bold;
            } else if (cact === 'up') {
                moveItem(list, cindex, -1);
            } else if (cact === 'down') {
                moveItem(list, cindex, 1);
            }

            renderColumns(cref.group);
            touch();
            return;
        }

        var upBtn = closest(target, '[data-up]');
        if (upBtn) {
            var box = closest(upBtn, '.rpd-upload');
            var slot = box ? box.getAttribute('data-slot') : '';
            if (!slot) return;

            if (upBtn.getAttribute('data-up') === 'upload') {
                pendingSlot = slot;
                el.file.value = '';
                el.file.click();
            } else {
                layout().uploads[slot] = null;
                syncUploads();
                touch();
            }
        }
    });


    root.addEventListener('input', function (event) {
        var target = event.target;

        if (target.id === 'rpdName') { state.name = target.value; touch(); return; }
        if (target.id === 'rpdCustomW') { state.custom_width_mm = num(target.value, state.custom_width_mm); touch(); return; }
        if (target.id === 'rpdCustomH') { state.custom_height_mm = num(target.value, state.custom_height_mm); touch(); return; }

        var margin = { rpdMarginTop: 'margin_top', rpdMarginRight: 'margin_right', rpdMarginBottom: 'margin_bottom', rpdMarginLeft: 'margin_left' };
        if (margin[target.id]) { state[margin[target.id]] = num(target.value, 0); touch(); return; }

        if (target.id === 'rpdMarginSlider') {
            var v = num(target.value, 0);
            state.margin_top = v;
            state.margin_right = v;
            state.margin_bottom = v;
            state.margin_left = v;
            el.marginTop.value = v;
            el.marginRight.value = v;
            el.marginBottom.value = v;
            el.marginLeft.value = v;
            touch();
            return;
        }

        if (target.id === 'rpdFontSize') {
            layout().theme.font_size = num(target.value, 9.5);
            syncChrome();
            touch();
            return;
        }

        if (target.id === 'rpdGap') {
            layout().theme.gap = num(target.value, 2);
            syncChrome();
            touch();
            return;
        }

        if (target.id === 'rpdFont') { layout().theme.font = target.value; touch(); return; }
        if (target.id === 'rpdTextColor') { layout().theme.text_color = target.value; touch(); return; }
        if (target.id === 'rpdAccentColor') { layout().theme.accent_color = target.value; touch(); return; }
        if (target.id === 'rpdHeaderBg') { layout().theme.header_bg = target.value; touch(); return; }
        if (target.id === 'rpdHeaderColor') { layout().theme.header_color = target.value; touch(); return; }

        if (target.hasAttribute('data-field')) {
            layout().fields[target.getAttribute('data-field')] = target.value;
            touch();
            return;
        }

        if (target.hasAttribute('data-theme')) {
            layout().theme[target.getAttribute('data-theme')] = target.value;
            syncPaperForm();
            touch();
            return;
        }

        var bstyle = target.getAttribute('data-bstyle');
        if (bstyle && target.tagName !== 'BUTTON') {
            var block = selectedBlock();
            if (!block) return;
            block.style = block.style || {};

            if (bstyle === 'caption') {
                block.caption = target.value;
            } else if (bstyle === 'size') {
                block.style.size = num(target.value, 10);
                var out = root.querySelector('[data-size-val]');
                if (out) out.textContent = round1(block.style.size) + ' pt';
            } else if (bstyle === 'font') {
                block.style.font = target.value || null;
            } else if (bstyle === 'color') {
                block.style.color = target.value;
            }

            touch();
            return;
        }

        if (target.hasAttribute('data-btext')) {
            var textBlock = selectedBlock();
            if (textBlock) { textBlock.text = target.value; touch(); }
            return;
        }

        if (target.hasAttribute('data-bnum')) {
            var numBlock = selectedBlock();
            if (!numBlock) return;
            var field = target.getAttribute('data-bnum');
            numBlock[field] = field === 'thickness' ? Math.round(num(target.value, 1)) : num(target.value, 24);
            touch();
            return;
        }

        var cfield = target.getAttribute('data-cfield');
        if (cfield) {
            var cref = columnFromEvent(target);
            if (!cref) return;
            var list = columns(cref.group);
            var cindex = indexByKey(list, cref.key, 'key');
            if (cindex < 0) return;

            if (cfield === 'label') list[cindex].label = target.value;
            if (cfield === 'width') list[cindex].width = num(target.value, 16);
            if (cfield === 'align') list[cindex].align = target.value;

            touch();
        }
    });


    el.paperSize.addEventListener('change', function () {
        state.paper_size = el.paperSize.value;
        syncPaperForm();
        touch();
    });

    el.file.addEventListener('change', function () {
        if (!el.file.files || !el.file.files[0] || !pendingSlot) return;

        var slot = pendingSlot;
        var data = new FormData();
        data.append('slot', slot);
        data.append('file', el.file.files[0]);

        fetch(cfg.urls.upload, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: data
        }).then(function (response) {
            return response.json();
        }).then(function (json) {
            if (!json || !json.ok) {
                toast((json && json.message) || 'Upload មិនបានទេ។', true);
                return;
            }

            layout().uploads[slot] = json.fileId;
            syncUploads();
            touch();
            toast('បាន Upload រូបភាព។ ចុច Save ដើម្បីរក្សាទុក។');
        }).catch(function () {
            toast('Upload មិនបានទេ។', true);
        }).then(function () {
            pendingSlot = null;
        });
    });

    el.undo.addEventListener('click', undo);
    el.redo.addEventListener('click', redo);
    el.reset.addEventListener('click', reset);
    el.save.addEventListener('click', save);
    el.print.addEventListener('click', printReport);

    el.zoomIn.addEventListener('click', function () { setZoom(zoom + 0.1); });
    el.zoomOut.addEventListener('click', function () { setZoom(zoom - 0.1); });
    el.fit.addEventListener('click', applyFit);

    el.panelToggle.addEventListener('click', function () {
        var open = !el.panel.classList.contains('is-open');
        el.panel.classList.toggle('is-open', open);
        el.backdrop.hidden = !open;
        el.panelToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('keydown', function (event) {
        if (!(event.ctrlKey || event.metaKey)) return;

        var key = (event.key || '').toLowerCase();

        if (key === 'z' && !event.shiftKey) {
            event.preventDefault();
            undo();
        } else if ((key === 'z' && event.shiftKey) || key === 'y') {
            event.preventDefault();
            redo();
        } else if (key === 's') {
            event.preventDefault();
            save();
        }
    });

    window.addEventListener('resize', function () {
        if (fitMode) applyFit();
    });

    // ------------------------------------------------------------------- init
    syncAll();
    if (fitMode) {
        zoom = computeFit();
        el.fit.setAttribute('aria-pressed', 'true');
        applyZoomLayout();
    }
})();

