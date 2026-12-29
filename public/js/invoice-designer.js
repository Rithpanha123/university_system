/*
 * Invoice Designer — visual editor (boxes, buttons and toggles only).
 *
 * Admin never types HTML: every section is an ordered list of blocks that is
 * edited with form controls. The server renders the preview HTML
 * (InvoiceDocumentRenderer) and this script only shows it inside a sandboxed
 * iframe (sandbox="allow-same-origin", no allow-scripts), so the live preview
 * is exactly the same document as Print / PDF.
 *
 * TinyMCE (self-hosted, GPL) is used only for the long-text boxes and is
 * initialised without the "code" plugin → no Source Code button.
 */
(function () {
    'use strict';

    var cfg = window.InvoiceDesignerConfig;
    var root = document.getElementById('invoiceDesigner');
    if (!cfg || !root) return;

    var PX_PER_MM = 96 / 25.4;
    var SECTIONS = ['header', 'body', 'footer'];
    var CUSTOM_TYPES = ['text', 'image', 'line'];
    var IMAGE_TYPES = ['logo', 'qr', 'signature', 'stamp', 'image'];

    var LABELS = {
        bound: {
            school_name: 'ឈ្មោះសាលា', school_name_kh: 'ឈ្មោះសាលា (ខ្មែរ)', school_address: 'អាសយដ្ឋាន',
            school_phone: 'ទូរស័ព្ទ', document_title: 'ចំណងជើង', notes: 'កំណត់ចំណាំ',
            footer_note: 'សារអរគុណ', bank_name: 'ឈ្មោះធនាគារ', bank_account_name: 'ឈ្មោះគណនី',
            bank_account_number: 'លេខគណនី', invoice_no: 'លេខវិក្កយបត្រ', invoice_date: 'កាលបរិច្ឆេទ', due_date: 'ថ្ងៃកំណត់បង់'
        },
        logo: 'Logo', qr: 'QR បង់ប្រាក់', signature: 'ហត្ថលេខា', stamp: 'ត្រា', image: 'រូបភាព',
        line: 'បន្ទាត់', text: 'អត្ថបទ', student_info: 'ព័ត៌មាននិស្សិត', items_table: 'តារាងថ្លៃសិក្សា',
        totals: 'សរុបទឹកប្រាក់', page_number: 'លេខទំព័រ'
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
        frame: $('idzFrame'), wrap: $('idzPaperWrap'), stage: $('idzStage'),
        panel: $('idzPanel'), backdrop: $('idzBackdrop'), toast: $('idzToast'),
        title: $('idzTitle'), info: $('idzPaperInfo'), dirty: $('idzDirty'),
        undo: $('idzUndo'), redo: $('idzRedo'), reset: $('idzReset'), save: $('idzSave'), print: $('idzPrint'),
        panelToggle: $('idzPanelToggle'), panelClose: $('idzPanelClose'),
        zoomIn: $('idzZoomIn'), zoomOut: $('idzZoomOut'), zoomLabel: $('idzZoomLabel'), fit: $('idzFit'), pagesInfo: $('idzPagesInfo'),
        name: $('idzName'), paperSize: $('idzPaperSize'), customDims: $('idzCustomDims'), customW: $('idzCustomW'), customH: $('idzCustomH'),
        orientation: $('idzOrientation'), rollHint: $('idzRollHint'),
        marginSlider: $('idzMarginSlider'), marginVal: $('idzMarginVal'),
        marginTop: $('idzMarginTop'), marginRight: $('idzMarginRight'), marginBottom: $('idzMarginBottom'), marginLeft: $('idzMarginLeft'),
        font: $('idzFont'), textColor: $('idzTextColor'), accentColor: $('idzAccentColor'),
        fontSize: $('idzFontSize'), fontSizeVal: $('idzFontSizeVal'), gap: $('idzGap'), gapVal: $('idzGapVal'),
        file: $('idzFile'), notes: $('idzNotes'), footerNote: $('idzFooterNote'),
        hitButtons: all('.idz-hit'), tabs: all('.idz-tab'), panels: all('.idz-panel-body > [data-panel]')
    };

    if (!el.frame || !el.wrap) return;

    // ---------------------------------------------------------------- state
    function fromTemplate(t) {
        t = t || {};
        return {
            name: String(t.name || ''),
            paper_size: String(t.paper_size || 'A4'),
            orientation: String(t.orientation || 'portrait'),
            custom_width_mm: num(t.custom_width_mm, 210),
            custom_height_mm: num(t.custom_height_mm, 297),
            margin_top: num(t.margin_top, 12),
            margin_right: num(t.margin_right, 12),
            margin_bottom: num(t.margin_bottom, 12),
            margin_left: num(t.margin_left, 12),
            layout: JSON.parse(JSON.stringify(t.layout || {}))
        };
    }

    var state = fromTemplate(cfg.template);
    var savedSnapshot = snapshot();
    var history = [savedSnapshot];
    var historyIndex = 0;
    var ui = { tab: 'paper', block: null };
    var zoom = 1;
    var fitMode = true;
    var pages = 1;
    var contentHeightPx = 0;
    var renderTimer = null;
    var historyTimer = null;
    var toastTimer = null;
    var previewSeq = 0;
    var previewAbort = null;
    var saving = false;
    var applyingRich = false;
    var richPending = {};
    var richHandlers = {};
    var pendingSlot = null;

    function snapshot() { return JSON.stringify(state); }

    function layout() {
        if (!state.layout || typeof state.layout !== 'object') {
            state.layout = { theme: {}, fields: {}, columns: {}, uploads: {}, sections: {} };
        }
        return state.layout;
    }

    function sectionBlocks(section) {
        var l = layout();
        l.sections = l.sections || {};
        l.sections[section] = l.sections[section] || { blocks: [] };
        l.sections[section].blocks = l.sections[section].blocks || [];
        return l.sections[section].blocks;
    }

    function findBlock(section, id) {
        return sectionBlocks(section).filter(function (b) { return b.id === id; })[0] || null;
    }

    function selectedBlock() {
        return ui.block ? findBlock(ui.block.section, ui.block.id) : null;
    }

    function blockByType(type) {
        for (var i = 0; i < SECTIONS.length; i++) {
            var blocks = sectionBlocks(SECTIONS[i]);
            for (var j = 0; j < blocks.length; j++) {
                if (blocks[j].type === type) return blocks[j];
            }
        }
        return null;
    }

    function blockLabel(block) {
        if (block.type === 'bound') return LABELS.bound[block.key] || 'អត្ថបទ';
        return LABELS[block.type] || block.type;
    }

    function paperDims(st) {
        var def = (cfg.papers || {})[st.paper_size] || {};
        var width, height, roll = false;

        if (st.paper_size === 'custom' || !def.width) {
            width = num(st.custom_width_mm, 210);
            height = num(st.custom_height_mm, 297);
        } else {
            width = num(def.width, 210);
            height = num(def.height, 297);
            roll = !!def.roll;
        }

        if (st.orientation === 'landscape' && !roll) {
            var swap = width;
            width = height;
            height = swap;
        }

        return { w: width, h: height, roll: roll };
    }

    function contextLabel() {
        var source = String(cfg.contextSource || '');
        return source.indexOf('invoice:') === 0
            ? 'វិក្កយបត្រ ' + source.substring(8)
            : 'ទិន្នន័យសាកល្បង (Sample)';
    }

    // -------------------------------------------------------------- preview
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
            invoice_id: cfg.selectedInvoiceId || 0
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

    el.frame.addEventListener('load', onFrameLoad);

    function onFrameLoad() {
        var doc = el.frame.contentDocument;
        if (!doc || !doc.body) return;

        var sheet = doc.querySelector('.inv-sheet');
        if (!sheet) return;

        var p = paperDims(state);
        var pageHeightPx = p.h * PX_PER_MM;

        el.frame.style.height = '40px';
        var measured = Math.max(sheet.scrollHeight, doc.documentElement.scrollHeight, Math.ceil(pageHeightPx));
        contentHeightPx = measured;
        el.frame.style.height = measured + 'px';

        pages = p.roll ? 1 : Math.max(1, Math.ceil((measured - 2) / pageHeightPx));

        addGuides(doc, sheet, pageHeightPx, pages);
        applyZoomLayout();
        syncChrome();
    }

    function addGuides(doc, sheet, pageHeightPx, pageCount) {
        var old = doc.querySelector('.inv-guides');
        if (old) old.parentNode.removeChild(old);

        if (!(pageHeightPx > 0)) return;

        var guide = doc.createElement('div');
        guide.className = 'inv-guides';
        guide.style.cssText = 'position:absolute;inset:0;pointer-events:none;z-index:5;'
            + 'background-image:repeating-linear-gradient(to bottom, rgba(0,0,0,0) 0, rgba(0,0,0,0) '
            + (pageHeightPx - 1) + 'px, rgba(154,27,47,.45) ' + (pageHeightPx - 1) + 'px, rgba(154,27,47,.45) '
            + pageHeightPx + 'px);';
        sheet.appendChild(guide);

        for (var i = 1; i < pageCount; i++) {
            var tag = doc.createElement('div');
            tag.textContent = 'ទំព័រ ' + (i + 1);
            tag.style.cssText = 'position:absolute;right:0;top:' + Math.round(i * pageHeightPx - 15)
                + 'px;background:#9a1b2f;color:#fff;font:700 9px/1.4 sans-serif;padding:1px 6px;'
                + 'border-radius:4px 4px 0 0;pointer-events:none;z-index:6;';
            sheet.appendChild(tag);
        }
    }

    function layoutOverlay() {
        var doc = el.frame.contentDocument;
        if (!doc) return;

        var p = paperDims(state);
        var widthPx = p.w * PX_PER_MM;

        el.hitButtons.forEach(function (btn) {
            var name = btn.getAttribute('data-section');
            var node = doc.querySelector('.inv-section-' + name);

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

    // ------------------------------------------------------- rich text boxes
    function khmerEditorCss() {
        var font = (cfg.fonts && cfg.fonts.khmer) ? cfg.fonts.khmer : '';
        var face = font ? "@font-face{font-family:'Kh Battambang';src:url('" + font + "') format('truetype');}" : '';
        return face + "body{font-family:'Kh Battambang',sans-serif;font-size:13px;line-height:1.5;color:#1f2937;margin:6px;}"
            + "p{margin:0 0 4px;} ul,ol{margin:0 0 4px 18px;padding:0;}";
    }

    function initRich(editorId, onInput, initialHtml) {
        var ta = document.getElementById(editorId);
        if (!ta) return;
        richHandlers[editorId] = onInput;

        if (typeof tinymce === 'undefined') {
            // Library missing → the plain textarea still works.
            if (ta.value !== (initialHtml || '')) ta.value = initialHtml || '';
            if (!ta.getAttribute('data-fallback')) {
                ta.setAttribute('data-fallback', '1');
                ta.addEventListener('input', function () {
                    if (richHandlers[editorId]) richHandlers[editorId](ta.value);
                });
            }
            return;
        }

        if (tinymce.get(editorId) || richPending[editorId]) {
            setRich(editorId, initialHtml || '');
            return;
        }

        richPending[editorId] = true;

        tinymce.init({
            target: ta,
            license_key: 'gpl',
            promotion: false,
            base_url: cfg.tinymceBase || '/vendor/tinymce',
            suffix: '.min',
            menubar: false,
            statusbar: false,
            height: 170,
            plugins: 'lists autolink',
            toolbar: 'bold italic underline | alignleft aligncenter alignright | bullist numlist | removeformat',
            toolbar_mode: 'wrap',
            content_style: khmerEditorCss(),
            valid_elements: 'p[style],div[style],br,strong/b,em/i,u,span[style],ul,ol,li',
            setup: function (editor) {
                editor.on('input change undo redo ExecCommand KeyUp', function () {
                    if (applyingRich) return;
                    if (richHandlers[editorId]) richHandlers[editorId](editor.getContent());
                });
            }
        }).then(function () {
            richPending[editorId] = false;
            setRich(editorId, initialHtml || '');
        }).catch(function () {
            richPending[editorId] = false;
        });
    }

    function setRich(editorId, html) {
        html = html || '';
        var editor = (typeof tinymce !== 'undefined') ? tinymce.get(editorId) : null;

        if (!editor) {
            var ta = document.getElementById(editorId);
            if (ta && ta.value !== html) ta.value = html;
            return;
        }

        if (editor.getContent() === html) return;

        applyingRich = true;
        try {
            editor.setContent(html, { format: 'raw' });
            editor.undoManager.clear();
            editor.undoManager.add();
        } finally {
            applyingRich = false;
        }
    }

    function destroyRich(editorId) {
        var editor = (typeof tinymce !== 'undefined') ? tinymce.get(editorId) : null;
        if (editor) {
            applyingRich = true;
            try { editor.remove(); } catch (e) { /* ignore */ }
            applyingRich = false;
        }
        delete richPending[editorId];
        delete richHandlers[editorId];
    }

    function ensureFieldRich(kind) {
        var fields = layout().fields || {};
        if (kind === 'notes') {
            initRich('idzNotes', function (html) {
                layout().fields = layout().fields || {};
                layout().fields.notes = html;
                touch();
            }, fields.notes || '');
        } else if (kind === 'footer_note') {
            initRich('idzFooterNote', function (html) {
                layout().fields = layout().fields || {};
                layout().fields.footer_note = html;
                touch();
            }, fields.footer_note || '');
        }
    }

    function syncRichAll() {
        var fields = layout().fields || {};
        setRich('idzNotes', fields.notes || '');
        setRich('idzFooterNote', fields.footer_note || '');
    }

    function insertToken(editorId, token) {
        if (!editorId) return;
        var editor = (typeof tinymce !== 'undefined') ? tinymce.get(editorId) : null;

        if (editor) {
            editor.focus();
            editor.insertContent(token);
            if (richHandlers[editorId]) richHandlers[editorId](editor.getContent());
            return;
        }

        var ta = document.getElementById(editorId);
        if (!ta) return;
        var start = ta.selectionStart || ta.value.length;
        var end = ta.selectionEnd || start;
        ta.value = ta.value.slice(0, start) + token + ta.value.slice(end);
        ta.dispatchEvent(new Event('input'));
    }

    // ---------------------------------------------------------------- chrome
    function syncChrome() {
        var p = paperDims(state);
        var theme = layout().theme || {};
        var paperLabel = ((cfg.papers || {})[state.paper_size] || {}).label || state.paper_size;

        el.title.textContent = state.name || '(គ្មានឈ្មោះ)';
        el.info.textContent = contextLabel() + ' · ' + paperLabel + ' · ' + round1(p.w) + ' × ' + round1(p.h)
            + ' mm · ' + (state.orientation === 'landscape' && !p.roll ? 'Landscape' : 'Portrait');
        el.dirty.hidden = snapshot() === savedSnapshot;
        el.pagesInfo.textContent = pages > 1 ? pages + ' ទំព័រ' : 'ទំព័រ 1';
        el.fontSizeVal.textContent = round1(num(theme.font_size, 10.5)) + ' pt';
        el.gapVal.textContent = round1(num(theme.gap, 2.5)) + ' mm';
        el.marginVal.textContent = round1(Math.max(state.margin_top, state.margin_right, state.margin_bottom, state.margin_left)) + ' mm';
    }

    function syncPaperForm() {
        var p = paperDims(state);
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
        el.fontSize.value = num(theme.font_size, 10.5);
        el.gap.value = num(theme.gap, 2.5);
        el.rollHint.hidden = !p.roll;

        all('#idzOrientation [data-orient]').forEach(function (btn) {
            var orient = btn.getAttribute('data-orient');
            btn.setAttribute('aria-pressed', orient === state.orientation ? 'true' : 'false');
            btn.disabled = p.roll && orient === 'landscape';
        });
    }

    function syncFieldInputs() {
        var fields = layout().fields || {};
        all('[data-field]').forEach(function (input) {
            var key = input.getAttribute('data-field');
            var value = fields[key] == null ? '' : String(fields[key]);
            if (input.value !== value) input.value = value;
        });
    }

    function toast(message, isError) {
        el.toast.textContent = message;
        el.toast.classList.toggle('is-error', !!isError);
        el.toast.hidden = false;
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { el.toast.hidden = true; }, isError ? 5000 : 2600);
    }

    // -------------------------------------------------------- paper + theme
    function snake(key) { return key.replace(/[A-Z]/g, function (m) { return '_' + m.toLowerCase(); }); }

    el.name.addEventListener('input', function () { state.name = el.name.value; touch(); });
    el.paperSize.addEventListener('change', function () {
        state.paper_size = el.paperSize.value;
        var def = (cfg.papers || {})[state.paper_size] || {};
        if (def.roll) state.orientation = 'portrait';
        syncPaperForm();
        touch();
    });
    el.customW.addEventListener('input', function () { state.custom_width_mm = num(el.customW.value, state.custom_width_mm); touch(); });
    el.customH.addEventListener('input', function () { state.custom_height_mm = num(el.customH.value, state.custom_height_mm); touch(); });
    el.orientation.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-orient]');
        if (!btn || btn.disabled) return;
        state.orientation = btn.getAttribute('data-orient');
        syncPaperForm();
        touch();
    });

    ['marginTop', 'marginRight', 'marginBottom', 'marginLeft'].forEach(function (key) {
        el[key].addEventListener('input', function () {
            state[snake(key)] = num(el[key].value, 0);
            touch();
        });
    });

    el.marginSlider.addEventListener('input', function () {
        var v = num(el.marginSlider.value, 0);
        state.margin_top = v;
        state.margin_right = v;
        state.margin_bottom = v;
        state.margin_left = v;
        el.marginTop.value = v;
        el.marginRight.value = v;
        el.marginBottom.value = v;
        el.marginLeft.value = v;
        touch();
    });

    el.font.addEventListener('change', function () { layout().theme = layout().theme || {}; layout().theme.font = el.font.value; touch(); });
    el.textColor.addEventListener('input', function () { layout().theme = layout().theme || {}; layout().theme.text_color = el.textColor.value; touch(); });
    el.accentColor.addEventListener('input', function () { layout().theme = layout().theme || {}; layout().theme.accent_color = el.accentColor.value; touch(); });
    el.fontSize.addEventListener('input', function () { layout().theme = layout().theme || {}; layout().theme.font_size = num(el.fontSize.value, 10.5); syncChrome(); touch(); });
    el.gap.addEventListener('input', function () { layout().theme = layout().theme || {}; layout().theme.gap = num(el.gap.value, 2.5); syncChrome(); touch(); });

    all('[data-field]').forEach(function (input) {
        input.addEventListener('input', function () {
            layout().fields = layout().fields || {};
            layout().fields[input.getAttribute('data-field')] = input.value;
            touch();
        });
    });

    // -------------------------------------------------------------- uploads
    function uploadUrl(fileId) {
        return String(cfg.urls.media || '').replace('__FILE__', encodeURIComponent(fileId));
    }

    function syncUploads() {
        var uploads = layout().uploads || {};

        all('.idz-upload[data-slot]').forEach(function (box) {
            var slot = box.getAttribute('data-slot');
            var fileId = uploads[slot] || '';
            var img = box.querySelector('.idz-thumb');
            var empty = box.querySelector('.idz-thumb-empty');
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

        all('[data-width-for]').forEach(function (range) {
            var type = range.getAttribute('data-width-for');
            var block = blockByType(type);
            var out = document.querySelector('[data-width-val="' + type + '"]');
            if (!block) {
                range.disabled = true;
                if (out) out.textContent = '—';
                return;
            }
            range.disabled = false;
            range.value = num(block.width_mm, 20);
            if (out) out.textContent = round1(num(block.width_mm, 20)) + ' mm';
        });
    }

    document.addEventListener('click', function (event) {
        if (!event.target.closest) return;
        var btn = event.target.closest('[data-up]');
        if (!btn) return;
        var box = btn.closest('.idz-upload[data-slot]');
        if (!box) return;
        var slot = box.getAttribute('data-slot');

        if (btn.getAttribute('data-up') === 'upload') {
            pendingSlot = slot;
            el.file.value = '';
            el.file.click();
        } else {
            layout().uploads = layout().uploads || {};
            layout().uploads[slot] = null;
            syncUploads();
            touch();
        }
    });

    el.file.addEventListener('change', function () {
        if (!el.file.files || !el.file.files[0] || !pendingSlot) return;
        uploadFile(pendingSlot, el.file.files[0]);
    });

    function uploadFile(slot, file) {
        var fd = new FormData();
        fd.append('slot', slot);
        fd.append('file', file);

        fetch(cfg.urls.upload, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': cfg.csrf,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: fd
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (data) {
                return { ok: response.ok, data: data || {} };
            });
        }).then(function (result) {
            if (!result.ok || !result.data.ok) throw new Error(result.data.message || 'Upload មិនបាន។');
            layout().uploads = layout().uploads || {};
            layout().uploads[slot] = result.data.fileId;
            syncUploads();
            touch();
            toast('បាន Upload រូបភាព។');
        }).catch(function (error) {
            toast('Upload មិនបាន៖ ' + (error && error.message ? error.message : ''), true);
        });
    }

    document.addEventListener('input', function (event) {
        var target = event.target;
        if (!target || !target.getAttribute) return;
        var type = target.getAttribute('data-width-for');
        if (!type) return;
        var block = blockByType(type);
        if (!block) return;
        block.width_mm = num(target.value, 20);
        var out = document.querySelector('[data-width-val="' + type + '"]');
        if (out) out.textContent = round1(block.width_mm) + ' mm';
        touch();
    });

    // --------------------------------------------------------------- blocks
    function renderBlocks(section) {
        var host = document.querySelector('.idz-blocks[data-section="' + section + '"]');
        if (!host) return;

        var blocks = sectionBlocks(section);

        host.innerHTML = blocks.map(function (block, index) {
            var selected = ui.block && ui.block.section === section && ui.block.id === block.id;
            var custom = CUSTOM_TYPES.indexOf(block.type) !== -1;

            return '<div class="idz-blk' + (selected ? ' is-selected' : '') + (block.enabled === false ? ' is-off' : '') + '" data-block-id="' + esc(block.id) + '">'
                + '<button type="button" class="idz-switch" data-act="toggle" aria-pressed="' + (block.enabled === false ? 'false' : 'true') + '" title="បើក/បិទ"><span></span></button>'
                + '<button type="button" class="idz-blk-name" data-act="select" title="ចុចដើម្បីកែ">' + esc(blockLabel(block)) + '</button>'
                + '<button type="button" class="idz-ic" data-act="up" title="ឡើង"' + (index === 0 ? ' disabled' : '') + '><i class="fas fa-chevron-up"></i></button>'
                + '<button type="button" class="idz-ic" data-act="down" title="ចុះ"' + (index === blocks.length - 1 ? ' disabled' : '') + '><i class="fas fa-chevron-down"></i></button>'
                + (custom ? '<button type="button" class="idz-ic danger" data-act="delete" title="លុប"><i class="fas fa-trash"></i></button>' : '')
                + '</div>';
        }).join('') || '<p class="idz-hint">គ្មានធាតុទេ។</p>';
    }

    function renderAllBlocks() {
        SECTIONS.forEach(renderBlocks);
    }

    function blockAction(btn) {
        var row = btn.closest('.idz-blk');
        var host = btn.closest('.idz-blocks');
        if (!row || !host) return;

        var section = host.getAttribute('data-section');
        var id = row.getAttribute('data-block-id');
        var blocks = sectionBlocks(section);
        var index = -1;

        for (var i = 0; i < blocks.length; i++) {
            if (blocks[i].id === id) { index = i; break; }
        }
        if (index === -1) return;

        var block = blocks[index];
        var act = btn.getAttribute('data-act');

        if (act === 'toggle') {
            block.enabled = block.enabled === false;
            renderBlocks(section);
            touch();
            return;
        }

        if (act === 'select') {
            ui.block = { section: section, id: id };
            renderBlocks(section);
            renderBlockEditors();
            return;
        }

        if (act === 'up' && index > 0) {
            blocks[index] = blocks[index - 1];
            blocks[index - 1] = block;
            renderBlocks(section);
            touch();
            return;
        }

        if (act === 'down' && index < blocks.length - 1) {
            blocks[index] = blocks[index + 1];
            blocks[index + 1] = block;
            renderBlocks(section);
            touch();
            return;
        }

        if (act === 'delete' && CUSTOM_TYPES.indexOf(block.type) !== -1) {
            blocks.splice(index, 1);
            if (layout().uploads) delete layout().uploads[id];
            if (ui.block && ui.block.id === id) ui.block = null;
            renderBlocks(section);
            renderBlockEditors();
            syncUploads();
            touch();
        }
    }

    function addBlock(section, type) {
        if (CUSTOM_TYPES.indexOf(type) === -1) return;

        var blocks = sectionBlocks(section);
        var id = 'blk_' + Math.random().toString(16).slice(2, 10);

        var block = {
            id: id,
            type: type,
            enabled: true,
            key: null,
            text: type === 'text' ? '<p>អត្ថបទថ្មី</p>' : '',
            width_mm: type === 'image' ? 30 : null,
            thickness: 1,
            gap: null,
            caption: null,
            style: { bold: false, italic: false, align: 'left', font: null, size: null, color: null },
            options: {}
        };

        if (type === 'image') {
            layout().uploads = layout().uploads || {};
            layout().uploads[id] = null;
        }

        blocks.push(block);
        ui.block = { section: section, id: id };
        renderBlocks(section);
        renderBlockEditors();
        syncUploads();
        touch();
    }

    function renderAll() {
        if (ui.block && !selectedBlock()) ui.block = null;
        syncPaperForm();
        syncFieldInputs();
        syncUploads();
        renderAllBlocks();
        renderBlockEditors();
        syncRichAll();
        syncChrome();
        syncHistoryButtons();
    }

    document.addEventListener('click', function (event) {
        if (!event.target.closest) return;

        var btn = event.target.closest('.idz-blk [data-act]');
        if (btn) { blockAction(btn); return; }

        var add = event.target.closest('[data-add]');
        if (add) { addBlock(add.getAttribute('data-section'), add.getAttribute('data-add')); return; }

        var chip = event.target.closest('.idz-chip');
        if (chip) {
            var wrap = chip.closest('.idz-chips');
            var editorId = wrap ? wrap.getAttribute('data-editor') : '';
            insertToken(editorId, '{{' + chip.getAttribute('data-token') + '}}');
        }
    });

    // --------------------------------------------------------- block editor
    function chipsHtml(editorId) {
        return '<div class="idz-chips" data-editor="' + esc(editorId) + '"><span class="idz-chips-label">បញ្ចូលទិន្នន័យ៖</span>'
            + (cfg.chips || []).map(function (chip) {
                return '<button type="button" class="idz-chip" data-token="' + esc(chip.key) + '">' + esc(chip.label) + '</button>';
            }).join('')
            + '</div>';
    }

    function alignBtn(align, style) {
        var icons = { left: 'fa-align-left', center: 'fa-align-center', right: 'fa-align-right' };
        return '<button type="button" data-align="' + align + '" aria-pressed="' + ((style.align || 'left') === align ? 'true' : 'false') + '" title="តម្រឹម ' + align + '"><i class="fas ' + icons[align] + '"></i></button>';
    }

    function stylebar(style) {
        return '<div class="idz-stylebar">'
            + '<button type="button" data-bstyle="bold" aria-pressed="' + (style.bold ? 'true' : 'false') + '" title="Bold"><i class="fas fa-bold"></i></button>'
            + '<button type="button" data-bstyle="italic" aria-pressed="' + (style.italic ? 'true' : 'false') + '" title="Italic"><i class="fas fa-italic"></i></button>'
            + '<span class="sep"></span>'
            + alignBtn('left', style) + alignBtn('center', style) + alignBtn('right', style)
            + '</div>';
    }

    function fontSelect(style) {
        return '<select class="idz-input" data-bstyle="font">' + FONTS.map(function (font) {
            return '<option value="' + font.key + '"' + ((style.font || '') === font.key ? ' selected' : '') + '>' + esc(font.label) + '</option>';
        }).join('') + '</select>';
    }

    function colorRow(style, theme) {
        var color = style.color || theme.accent_color || '#7a1424';
        return '<input type="color" class="idz-color" data-bstyle="color" value="' + esc(color) + '">'
            + '<button type="button" class="idz-mini" data-bstyle="color-clear">តាមទូទៅ</button>';
    }

    function sizeSlider(style, theme) {
        var size = style.size != null ? num(style.size, 10.5) : num(theme.font_size, 10.5);
        return '<label class="idz-field">ទំហំអក្សរ <output class="idz-range-val" data-size-val>' + round1(size) + ' pt</output>'
            + '<input type="range" data-bstyle="size" min="6" max="28" step="0.5" value="' + round1(size) + '"></label>';
    }

    function gapRow(block, theme) {
        var gap = block.gap != null ? num(block.gap, 2.5) : num(theme.gap, 2.5);
        return '<label class="idz-field">គម្លាតក្រោម <output class="idz-range-val" data-gap-val>' + round1(gap) + ' mm</output>'
            + '<input type="range" data-gap min="0" max="20" step="0.5" value="' + round1(gap) + '"></label>'
            + (block.gap != null ? '<button type="button" class="idz-mini" data-gap-auto>តាមទូទៅ (Theme)</button>' : '');
    }

    function toggles(items, current, attr) {
        return '<div class="idz-toggles">' + items.map(function (item) {
            var on = current ? current[item.key] !== false : true;
            return '<label class="idz-toggle"><input type="checkbox" ' + attr + '="' + esc(item.key) + '"' + (on ? ' checked' : '') + '> ' + esc(item.label) + '</label>';
        }).join('') + '</div>';
    }

    function blockEditorHtml(block, theme) {
        var style = block.style || {};
        var parts = ['<div class="idz-be">', '<div class="idz-be-title"><span>' + esc(blockLabel(block)) + '</span></div>'];

        if (block.type === 'text') {
            parts.push('<textarea id="idzBlockText" class="idz-rich" rows="4"></textarea>');
            parts.push(chipsHtml('idzBlockText'));
            parts.push(stylebar(style));
            parts.push('<div class="idz-row"><label class="idz-field">Font' + fontSelect(style) + '</label><label class="idz-field">ពណ៌' + colorRow(style, theme) + '</label></div>');
            parts.push(sizeSlider(style, theme));
        } else if (block.type === 'bound' || block.type === 'page_number') {
            parts.push(stylebar(style));
            parts.push('<div class="idz-row"><label class="idz-field">Font' + fontSelect(style) + '</label><label class="idz-field">ពណ៌' + colorRow(style, theme) + '</label></div>');
            parts.push(sizeSlider(style, theme));

            var hint = 'អត្ថបទកែនៅប្រអប់ «ព័ត៌មាន» ខាងលើ។';
            if (block.key === 'notes' || block.key === 'footer_note') hint = 'អត្ថបទកែនៅប្រអប់ «កំណត់ចំណាំ» ខាងលើ។';
            parts.push('<p class="idz-hint">' + hint + '</p>');
        } else if (block.type === 'items_table') {
            parts.push('<p class="idz-hint">ជួរឈរតារាង (បើក/បិទ):</p>');
            parts.push(toggles([
                { key: 'index', label: '#' }, { key: 'description', label: 'បរិយាយ' }, { key: 'quantity', label: 'ចំនួន' },
                { key: 'unit', label: 'តម្លៃរាយ' }, { key: 'amount', label: 'ទឹកប្រាក់' }
            ], layout().columns, 'data-col'));
        } else if (block.type === 'student_info') {
            parts.push('<p class="idz-hint">ជួរព័ត៌មាននិស្សិត:</p>');
            parts.push(toggles([
                { key: 'name', label: 'ឈ្មោះ' }, { key: 'code', label: 'លេខកូដ' }, { key: 'major', label: 'ជំនាញ' },
                { key: 'class', label: 'ថ្នាក់' }, { key: 'term', label: 'ឆមាស' }, { key: 'year', label: 'ឆ្នាំសិក្សា' }
            ], block.options, 'data-opt'));
        } else if (block.type === 'totals') {
            parts.push('<p class="idz-hint">ជួរសរុប:</p>');
            parts.push(toggles([
                { key: 'subtotal', label: 'សរុបរង' }, { key: 'discount', label: 'បញ្ចុះតម្លៃ' }, { key: 'total', label: 'ត្រូវបង់' },
                { key: 'paid', label: 'បានបង់' }, { key: 'balance', label: 'នៅខ្វះ' }, { key: 'balance_usd', label: 'នៅខ្វះ USD' },
                { key: 'balance_khr', label: 'នៅខ្វះ KHR' }, { key: 'words_kh', label: 'អក្សរខ្មែរ' }, { key: 'words_en', label: 'អក្សរអង់គ្លេស' }
            ], block.options, 'data-opt'));
        } else if (block.type === 'line') {
            parts.push('<label class="idz-field">កម្រាស់បន្ទាត់ <output class="idz-range-val" data-thickness-val>' + (block.thickness || 1) + ' px</output>'
                + '<input type="range" data-thickness min="1" max="8" step="1" value="' + (block.thickness || 1) + '"></label>');
            parts.push('<div class="idz-row"><label class="idz-field">ពណ៌' + colorRow(style, theme) + '</label></div>');
        } else if (IMAGE_TYPES.indexOf(block.type) !== -1) {
            parts.push(stylebar(style));
            parts.push('<label class="idz-field">ទទឹងរូបភាព <output class="idz-range-val" data-width-val2>' + round1(num(block.width_mm, 20)) + ' mm</output>'
                + '<input type="range" data-bwidth min="6" max="120" step="1" value="' + round1(num(block.width_mm, 20)) + '"></label>');

            if (block.type === 'image') {
                parts.push('<div class="idz-upload" data-slot="' + esc(block.id) + '">'
                    + '<div class="idz-upload-head"><b>រូបភាព</b><span class="idz-upload-actions">'
                    + '<button type="button" class="idz-mini" data-up="upload"><i class="fas fa-upload"></i> Upload</button>'
                    + '<button type="button" class="idz-mini danger" data-up="remove"><i class="fas fa-trash"></i> លុប</button>'
                    + '</span></div>'
                    + '<div class="idz-upload-body"><img class="idz-thumb" alt="" hidden><span class="idz-thumb-empty">មិនទាន់មានរូបភាព</span></div>'
                    + '</div>');
            } else {
                parts.push('<p class="idz-hint">Upload / លុប រូបភាព នៅក្នុងប្រអប់ «រូបភាព (Upload)» ខាងលើ។</p>');
            }

            if (block.type === 'signature' || block.type === 'stamp' || block.type === 'image') {
                var ph = block.type === 'signature' ? 'ហត្ថលេខា / Signature' : (block.type === 'stamp' ? 'ត្រា / Stamp' : '');
                parts.push('<label class="idz-field">អត្ថបទក្រោមរូបភាព'
                    + '<input type="text" class="idz-input" data-caption maxlength="60" value="' + esc(block.caption || '') + '" placeholder="' + esc(ph) + '"></label>');
            }
        }

        parts.push(gapRow(block, theme));
        parts.push('</div>');
        return parts.join('');
    }

    function renderBlockEditors() {
        destroyRich('idzBlockText');

        SECTIONS.forEach(function (section) {
            var host = document.querySelector('.idz-block-editor[data-section="' + section + '"]');
            if (!host) return;
            host.innerHTML = '';

            if (ui.block && ui.block.section === section) {
                var block = selectedBlock();
                if (block) {
                    host.innerHTML = blockEditorHtml(block, layout().theme || {});
                    bindBlockEditor(host, block);
                }
            }
        });
    }

    function bindBlockEditor(host, block) {
        block.style = block.style || { bold: false, italic: false, align: 'left', font: null, size: null, color: null };
        block.options = block.options || {};
        var theme = layout().theme || {};

        all('[data-bstyle="bold"]', host).forEach(function (btn) {
            btn.addEventListener('click', function () {
                block.style.bold = !block.style.bold;
                btn.setAttribute('aria-pressed', block.style.bold ? 'true' : 'false');
                touch();
            });
        });

        all('[data-bstyle="italic"]', host).forEach(function (btn) {
            btn.addEventListener('click', function () {
                block.style.italic = !block.style.italic;
                btn.setAttribute('aria-pressed', block.style.italic ? 'true' : 'false');
                touch();
            });
        });

        all('[data-align]', host).forEach(function (btn) {
            btn.addEventListener('click', function () {
                block.style.align = btn.getAttribute('data-align');
                all('[data-align]', host).forEach(function (other) {
                    other.setAttribute('aria-pressed', other === btn ? 'true' : 'false');
                });
                touch();
            });
        });

        var fontSel = host.querySelector('[data-bstyle="font"]');
        if (fontSel) fontSel.addEventListener('change', function () { block.style.font = fontSel.value || null; touch(); });

        var color = host.querySelector('[data-bstyle="color"]');
        if (color) color.addEventListener('input', function () { block.style.color = color.value; touch(); });

        var colorClear = host.querySelector('[data-bstyle="color-clear"]');
        if (colorClear) colorClear.addEventListener('click', function () {
            block.style.color = null;
            if (color) color.value = theme.accent_color || '#7a1424';
            touch();
        });

        var size = host.querySelector('[data-bstyle="size"]');
        if (size) size.addEventListener('input', function () {
            block.style.size = num(size.value, 10.5);
            var out = host.querySelector('[data-size-val]');
            if (out) out.textContent = round1(block.style.size) + ' pt';
            touch();
        });

        var gap = host.querySelector('[data-gap]');
        if (gap) gap.addEventListener('input', function () {
            block.gap = num(gap.value, 2.5);
            var out = host.querySelector('[data-gap-val]');
            if (out) out.textContent = round1(block.gap) + ' mm';
            touch();
        });

        var gapAuto = host.querySelector('[data-gap-auto]');
        if (gapAuto) gapAuto.addEventListener('click', function () {
            block.gap = null;
            renderBlockEditors();
            touch();
        });

        var thickness = host.querySelector('[data-thickness]');
        if (thickness) thickness.addEventListener('input', function () {
            block.thickness = num(thickness.value, 1);
            var out = host.querySelector('[data-thickness-val]');
            if (out) out.textContent = round1(block.thickness) + ' px';
            touch();
        });

        var width = host.querySelector('[data-bwidth]');
        if (width) width.addEventListener('input', function () {
            block.width_mm = num(width.value, 20);
            var out = host.querySelector('[data-width-val2]');
            if (out) out.textContent = round1(block.width_mm) + ' mm';
            syncUploads();
            touch();
        });

        var caption = host.querySelector('[data-caption]');
        if (caption) caption.addEventListener('input', function () { block.caption = caption.value; touch(); });

        all('[data-col]', host).forEach(function (box) {
            box.addEventListener('change', function () {
                layout().columns = layout().columns || {};
                layout().columns[box.getAttribute('data-col')] = box.checked;
                touch();
            });
        });

        all('[data-opt]', host).forEach(function (box) {
            box.addEventListener('change', function () {
                block.options[box.getAttribute('data-opt')] = box.checked;
                touch();
            });
        });

        if (block.type === 'text') {
            initRich('idzBlockText', function (html) {
                var current = selectedBlock();
                if (!current || current.type !== 'text') return;
                current.text = html;
                touch();
            }, block.text || '');
        }

        if (IMAGE_TYPES.indexOf(block.type) !== -1) syncUploads();
    }

    // ------------------------------------------------------- history + tabs
    function touch() {
        syncChrome();
        schedulePreview();
        scheduleHistory();
    }

    function scheduleHistory() {
        if (historyTimer) clearTimeout(historyTimer);
        historyTimer = setTimeout(pushHistory, 450);
    }

    function pushHistory() {
        if (historyTimer) {
            clearTimeout(historyTimer);
            historyTimer = null;
        }

        var snap = snapshot();
        if (history[historyIndex] === snap) return;

        history = history.slice(0, historyIndex + 1);
        history.push(snap);
        if (history.length > 60) history.shift();
        historyIndex = history.length - 1;
        syncHistoryButtons();
    }

    function syncHistoryButtons() {
        el.undo.disabled = historyIndex <= 0;
        el.redo.disabled = historyIndex >= history.length - 1;
    }

    function applySnapshot(snap) {
        state = JSON.parse(snap);
        renderAll();
        schedulePreview();
    }

    function undo() {
        if (historyIndex <= 0) return;
        historyIndex -= 1;
        applySnapshot(history[historyIndex]);
        syncHistoryButtons();
    }

    function redo() {
        if (historyIndex >= history.length - 1) return;
        historyIndex += 1;
        applySnapshot(history[historyIndex]);
        syncHistoryButtons();
    }

    function resetToSaved() {
        if (snapshot() === savedSnapshot) {
            toast('គ្មានការផ្លាស់ប្ដូរទេ។');
            return;
        }

        if (!window.confirm('ត្រឡប់ទៅទិន្នន័យដែលបាន Save ចុងក្រោយ?')) return;

        state = JSON.parse(savedSnapshot);
        history = [savedSnapshot];
        historyIndex = 0;
        renderAll();
        schedulePreview();
    }

    function showTab(name) {
        ui.tab = name;

        el.tabs.forEach(function (tab) {
            tab.setAttribute('aria-selected', tab.getAttribute('data-tab') === name ? 'true' : 'false');
        });

        el.panels.forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-panel') !== name;
        });

        if (name === 'body') ensureFieldRich('notes');
        if (name === 'footer') ensureFieldRich('footer_note');

        if (SECTIONS.indexOf(name) !== -1) {
            if (ui.block && ui.block.section !== name) ui.block = null;
            renderBlocks(name);
            renderBlockEditors();
        }

        highlightActiveHit();
    }

    function highlightActiveHit() {
        el.hitButtons.forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-section') === ui.tab);
        });
    }

    el.tabs.forEach(function (tab) {
        tab.addEventListener('click', function () { showTab(tab.getAttribute('data-tab')); });
    });

    el.hitButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var section = btn.getAttribute('data-section');
            ui.block = null;
            destroyRich('idzBlockText');
            showTab(section);
            openPanel();
        });
    });

    function isMobile() { return window.matchMedia('(max-width: 1024px)').matches; }

    function openPanel() {
        if (!isMobile()) return;
        el.panel.classList.add('is-open');
        el.backdrop.hidden = false;
        el.panelToggle.setAttribute('aria-expanded', 'true');
    }

    function closePanel() {
        el.panel.classList.remove('is-open');
        el.backdrop.hidden = true;
        el.panelToggle.setAttribute('aria-expanded', 'false');
    }

    el.panelToggle.addEventListener('click', function () {
        if (el.panel.classList.contains('is-open')) closePanel(); else openPanel();
    });
    el.panelClose.addEventListener('click', closePanel);
    el.backdrop.addEventListener('click', closePanel);

    el.zoomIn.addEventListener('click', function () { setZoom(zoom + 0.1); });
    el.zoomOut.addEventListener('click', function () { setZoom(zoom - 0.1); });
    el.fit.addEventListener('click', applyFit);

    el.stage.addEventListener('wheel', function (event) {
        if (!event.ctrlKey) return;
        event.preventDefault();
        setZoom(zoom + (event.deltaY < 0 ? 0.1 : -0.1));
    }, { passive: false });

    // ----------------------------------------------------------- save + print
    function save() {
        return new Promise(function (resolve) {
            if (saving) { resolve(false); return; }

            pushHistory();
            saving = true;
            el.save.disabled = true;
            var label = el.save.querySelector('span');
            if (label) label.textContent = 'កំពុងរក្សាទុក...';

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
                return response.json().catch(function () { return {}; }).then(function (data) {
                    return { ok: response.ok, data: data || {} };
                });
            }).then(function (result) {
                if (!result.ok) {
                    var message = result.data.message || 'រក្សាទុកមិនបាន។';
                    var errors = result.data.errors || {};
                    var firstKey = Object.keys(errors)[0];
                    if (firstKey && errors[firstKey] && errors[firstKey][0]) message = errors[firstKey][0];
                    throw new Error(message);
                }

                if (result.data.template) {
                    state = fromTemplate(result.data.template);
                    savedSnapshot = snapshot();
                    history = [savedSnapshot];
                    historyIndex = 0;
                    renderAll();
                    schedulePreview();
                } else {
                    savedSnapshot = snapshot();
                    syncChrome();
                }

                syncHistoryButtons();
                toast(result.data.message || 'បានរក្សាទុក។');
                resolve(true);
            }).catch(function (error) {
                toast('រក្សាទុកមិនបាន៖ ' + (error && error.message ? error.message : ''), true);
                resolve(false);
            }).then(function () {
                saving = false;
                el.save.disabled = false;
                if (label) label.textContent = 'Save';
            });
        });
    }

    function printDoc() {
        var open = function () {
            var url = cfg.urls.print + '?autoprint=1'
                + (cfg.selectedInvoiceId ? '&invoice=' + encodeURIComponent(cfg.selectedInvoiceId) : '');
            window.open(url, '_blank', 'noopener');
        };

        if (snapshot() !== savedSnapshot) {
            save().then(function (ok) { if (ok) open(); });
        } else {
            open();
        }
    }

    el.save.addEventListener('click', function () { save(); });
    el.print.addEventListener('click', printDoc);
    el.undo.addEventListener('click', undo);
    el.redo.addEventListener('click', redo);
    el.reset.addEventListener('click', resetToSaved);

    // ------------------------------------------------------------ shortcuts
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closePanel();

        var withModifier = event.ctrlKey || event.metaKey;
        if (!withModifier || (event.key || '').toLowerCase() !== 's') return;

        event.preventDefault();
        save();
    });

    document.addEventListener('keydown', function (event) {
        var target = event.target || {};
        var tag = (target.tagName || '').toLowerCase();
        if (tag === 'textarea' || tag === 'input' || target.isContentEditable) return;

        if ((event.ctrlKey || event.metaKey) && !event.shiftKey && (event.key || '').toLowerCase() === 'z') {
            event.preventDefault();
            undo();
        } else if ((event.ctrlKey || event.metaKey) && event.shiftKey && (event.key || '').toLowerCase() === 'z') {
            event.preventDefault();
            redo();
        }
    });

    // ----------------------------------------------------------------- misc
    window.addEventListener('beforeunload', function (event) {
        if (snapshot() === savedSnapshot) return;
        event.preventDefault();
        event.returnValue = '';
        return '';
    });

    window.addEventListener('resize', function () {
        if (resizeTimer) clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (fitMode) {
                zoom = computeFit();
                applyZoomLayout();
            }
        }, 120);
    });

    var resizeTimer = null;

    // ------------------------------------------------------------------ init
    function init() {
        syncPaperForm();
        syncFieldInputs();
        syncUploads();
        renderAllBlocks();
        renderBlockEditors();
        syncChrome();
        syncHistoryButtons();
        showTab('paper');
        fitMode = true;
        zoom = computeFit();
        showHtml(window.InvoiceDesignerInitialHtml || '');
    }

    init();
})();
