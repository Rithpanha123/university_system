/*!
 * cambodia-address.js
 * ខេត្ត/រាជធានី → ស្រុក/ខណ្ឌ → ឃុំ/សង្កាត់ → ភូមិ
 *
 * Data: github.com/sokhai-cambodia/cambodia-provincial-municipal (NCDD Gazetteer, unofficial copy)
 *
 * HTML:
 *   <div id="home">
 *     <select data-level="province"></select>
 *     <select data-level="district"></select>
 *     <select data-level="commune"></select>
 *     <select data-level="village"></select>
 *   </div>
 *
 * JS:
 *   CambodiaAddress.attach('#home', { dataUrl: '/data/cambodia-address.json' });
 *
 * Each field is a searchable list that shows at most 5 results
 * (options: searchable, maxResults).
 * Any other <select>: CambodiaAddress.searchable(selectElement, { lang: 'en' });
 *
 * Saved value: <select data-level="province" data-value="12">
 */
(function (global) {
    'use strict';

    const LEVELS = ['province', 'district', 'commune', 'village'];

    const TEXT = {
        km: {
            province: 'ជ្រើសរើសខេត្ត/រាជធានី',
            district: 'ជ្រើសរើសស្រុក/ខណ្ឌ',
            commune: 'ជ្រើសរើសឃុំ/សង្កាត់',
            village: 'ជ្រើសរើសភូមិ',
            loading: 'កំពុងផ្ទុក...',
            failed: 'មិនអាចផ្ទុកទិន្នន័យបានទេ',
            unknown: 'តម្លៃដែលបានរក្សាទុក',
            search: 'ស្វែងរក',
            empty: 'រកមិនឃើញទេ',
            more: (shown, total) => `បង្ហាញ ${shown} ក្នុងចំណោម ${total}, វាយដើម្បីស្វែងរក`,
            clear: 'លុបការជ្រើសរើស'
        },
        en: {
            province: 'Select province / capital',
            district: 'Select district / khan',
            commune: 'Select commune / sangkat',
            village: 'Select village',
            loading: 'Loading...',
            failed: 'Could not load data',
            unknown: 'Saved value',
            search: 'Search',
            empty: 'No results',
            more: (shown, total) => `Showing ${shown} of ${total}, type to search`,
            clear: 'Clear selection'
        }
    };

    const cache = {};

    // data may be a URL or an already loaded array
    function loadData(source) {
        if (Array.isArray(source)) return Promise.resolve(source);

        if (!cache[source]) {
            cache[source] = fetch(source)
                .then(response => {
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    return response.json();
                })
                .catch(error => {
                    delete cache[source]; // allow a retry
                    throw error;
                });
        }

        return cache[source];
    }

    const CSS = `
.ca-box{position:relative}
.ca-native{position:absolute!important;width:1px!important;height:1px!important;opacity:0;pointer-events:none}
.ca-toggle{width:100%;display:flex;justify-content:space-between;align-items:center;gap:8px;text-align:left;cursor:pointer}
.ca-toggle:disabled{cursor:not-allowed;opacity:.6}
.ca-panel{position:fixed;z-index:9999;margin:0;padding:8px;border:1px solid #e3c4ca;border-radius:12px;background:#fff;box-shadow:0 8px 20px rgba(59,10,18,.12)}
.ca-panel[hidden]{display:none}
.ca-bar{display:flex;gap:6px;margin-bottom:6px}
.ca-input{flex:1;min-width:0;padding:8px 10px;border:1px solid #e2e8f0;border-radius:8px;font:inherit;font-size:14px;outline:none}
.ca-input:focus{border-color:#9a1b2f}
.ca-search{padding:8px 14px;border:0;border-radius:8px;background:#7a1424;color:#fff;font:inherit;font-size:14px;cursor:pointer}
.ca-item{display:block;width:100%;height:40px;padding:0 10px;border:0;border-radius:8px;background:none;text-align:left;font:inherit;font-size:14px;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer}
.ca-item:hover,.ca-item:focus{background:#fbe9ec;outline:none}
.ca-item[aria-selected="true"]{background:#fdf6e0;font-weight:700}
.ca-empty,.ca-more{padding:10px;font-size:13px;color:#94a3b8}
.ca-clear{padding:6px 10px;border:0;background:none;font:inherit;font-size:13px;color:#7a1424;text-decoration:underline;cursor:pointer}
.ca-clear[hidden]{display:none}`;

    function element(tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        if (text) node.textContent = text;
        if (tag === 'button') node.type = 'button'; // never submits the form
        return node;
    }

    // ignore case, spaces and invisible Khmer word breaks
    const normalize = value => value.normalize('NFC').toLowerCase().replace(/[\s\u200B-\u200D]/g, '');

    // Replaces the look of a <select>; the select itself still submits the value.
    function makeSearchable(select, text, maxResults) {
        if (!document.getElementById('ca-style')) {
            const style = element('style', '', CSS);
            style.id = 'ca-style';
            document.head.append(style);
        }

        const box = element('div', 'ca-box');
        const toggle = element('button', `${select.className} ca-toggle`);
        const current = element('span', '');
        const panel = element('div', 'ca-panel');
        const bar = element('div', 'ca-bar');
        const input = element('input', 'ca-input');
        const button = element('button', 'ca-search', text.search);
        const list = element('div', 'ca-list');
        const more = element('div', 'ca-more');
        const clear = element('button', 'ca-clear', text.clear);

        input.type = 'text';
        input.placeholder = `${text.search}...`;
        input.setAttribute('aria-label', text.search);
        input.autocomplete = 'off';
        list.setAttribute('role', 'listbox');
        panel.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');

        select.before(box);
        toggle.append(current, element('span', '', '▾'));
        bar.append(input, button);
        panel.append(bar, list, more, clear);
        box.append(select, toggle, panel);
        select.classList.add('ca-native');
        select.tabIndex = -1;

        function close() {
            panel.hidden = true;
            toggle.setAttribute('aria-expanded', 'false');
        }

        function choose(value) {
            select.value = value;
            close();
            sync();
            toggle.focus();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        clear.addEventListener('click', () => choose(''));

        function render() {
            const query = normalize(input.value);
            const searchText = option => normalize(option.dataset.search || option.text);
            // names that start with the search text come first
            const rank = option => searchText(option).split('|').some(part => part.startsWith(query)) ? 0 : 1;
            const matches = Array.from(select.options)
                .filter(option => option.value && searchText(option).includes(query))
                .sort((a, b) => rank(a) - rank(b));
            const shown = matches.slice(0, maxResults);

            list.replaceChildren(...shown.map(option => {
                const item = element('button', 'ca-item', option.text);
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.selected));
                item.addEventListener('click', () => choose(option.value));
                return item;
            }));

            if (!matches.length) list.append(element('div', 'ca-empty', text.empty));
            more.textContent = matches.length > shown.length ? text.more(shown.length, matches.length) : '';
            more.hidden = !more.textContent;
            clear.hidden = !select.value || !select.querySelector('option[value=""]');
            if (!panel.hidden) place();
        }

        // floats above the page (never pushes other fields); opens upward when there is no room below
        function place() {
            const rect = toggle.getBoundingClientRect();
            const height = panel.offsetHeight;
            const below = window.innerHeight - rect.bottom;
            const up = below < height + 8 && rect.top > below;

            panel.style.left = rect.left + 'px';
            panel.style.width = rect.width + 'px';
            panel.style.top = (up ? Math.max(4, rect.top - height - 6) : rect.bottom + 6) + 'px';
        }

        function open() {
            document.dispatchEvent(new CustomEvent('ca:open', { detail: box }));
            input.value = '';
            panel.hidden = false;
            toggle.setAttribute('aria-expanded', 'true');
            render();
            place();
            input.focus({ preventScroll: true });
        }

        function sync() {
            const option = select.selectedOptions[0];
            current.textContent = option ? option.text : '';
            // nothing to choose until the level above is selected
            toggle.disabled = !Array.from(select.options).some(o => o.value);
        }

        toggle.addEventListener('click', () => panel.hidden ? open() : close());
        window.addEventListener('scroll', () => { if (!panel.hidden) place(); }, true);
        window.addEventListener('resize', () => { if (!panel.hidden) place(); });
        input.addEventListener('input', render);
        button.addEventListener('click', () => { render(); input.focus(); });

        box.addEventListener('keydown', event => {
            if (panel.hidden) return;

            const items = Array.from(list.querySelectorAll('.ca-item'));
            const index = items.indexOf(document.activeElement);

            if (event.key === 'Escape') {
                close();
                toggle.focus();
            } else if (event.key === 'Enter' && event.target === input) {
                event.preventDefault(); // do not submit the staff form
                if (!event.isComposing) items[0]?.click();
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                items[Math.min(index + 1, items.length - 1)]?.focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                (index > 0 ? items[index - 1] : input).focus();
            }
        });

        document.addEventListener('click', event => {
            if (!event.composedPath().includes(box)) close();
        });
        document.addEventListener('ca:open', event => {
            if (event.detail !== box) close();
        });
        select.labels.forEach(label => label.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            if (!toggle.disabled) open();
        }));

        sync();
        return sync;
    }

    function attach(target, options) {
        const root = typeof target === 'string' ? document.querySelector(target) : target;

        const settings = Object.assign({
            dataUrl: 'cambodia-address.json',
            lang: 'km',          // 'km' or 'en'
            showType: true,      // ស្រុក..., ក្រុង..., សង្កាត់...
            padCode: false,      // false: 1020101   true: "01020101"
            searchable: true,    // list with a search box
            maxResults: 5        // results shown in the list
        }, options);

        const text = TEXT[settings.lang];
        const selects = LEVELS.map(level => root.querySelector(`select[data-level="${level}"]`));

        if (selects.some(select => !select)) {
            throw new Error('CambodiaAddress: all four <select data-level> elements are required.');
        }

        const valueOf = code => settings.padCode ? code : String(Number(code));

        // saved values, kept in the form while the data is loading
        selects.forEach((select, i) => {
            const saved = select.dataset.value || '';
            select.replaceChildren(new Option(saved ? text.loading : text[LEVELS[i]], saved));
        });

        function label([, km, en, typeKm, typeEn]) {
            if (settings.lang === 'en') {
                const name = en || km;
                return settings.showType ? `${name} (${typeEn})` : name;
            }
            // villages are already labelled ភូមិ by the field itself
            return settings.showType && typeKm !== 'ភូមិ' ? typeKm + km : km;
        }

        function fill(data, i, selected) {
            const select = selects[i];
            select.replaceChildren(new Option(text[LEVELS[i]], ''));

            let parentCode = '';

            if (i > 0) {
                const parent = selects[i - 1].selectedOptions[0];
                parentCode = parent ? parent.dataset.code : '';
            }

            if (i === 0 || parentCode) {
                data[i]
                    .filter(row => row[0].startsWith(parentCode))
                    .forEach(row => {
                        const option = new Option(label(row), valueOf(row[0]));
                        option.dataset.code = row[0];
                        option.dataset.search = `${option.text}|${row[1]}|${row[2]}`; // Khmer or English
                        select.add(option);
                    });
            }

            if (selected) {
                // never silently drop a saved value that is not in the data
                if (!Array.from(select.options).some(o => o.value === selected)) {
                    select.add(new Option(`${text.unknown} (${selected})`, selected));
                }
                select.value = selected;
            }
        }

        const syncs = settings.searchable
            ? selects.map(select => makeSearchable(select, text, settings.maxResults))
            : [];
        const refresh = () => syncs.forEach(sync => sync());

        return loadData(settings.dataUrl)
            .then(data => {
                selects.forEach((select, i) => fill(data, i, select.dataset.value || ''));

                selects.forEach((select, i) => {
                    select.addEventListener('change', () => {
                        for (let next = i + 1; next < selects.length; next++) fill(data, next, '');
                        refresh();
                    });
                });

                refresh();
            })
            .catch(error => {
                console.error(error);
                selects.forEach(select => { select.options[0].text = text.failed; });
                refresh();
            });
    }

    // search box for any other <select>
    function searchable(select, options) {
        const settings = Object.assign({ lang: 'km', maxResults: 5 }, options);
        return makeSearchable(select, TEXT[settings.lang], settings.maxResults);
    }

    global.CambodiaAddress = { attach, searchable };
})(window);