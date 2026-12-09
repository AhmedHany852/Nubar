<div x-data x-show="$store.viewer.open" x-cloak
     @keydown.escape.window="$store.viewer.close()"
     class="fixed inset-0 z-[60] flex items-center justify-center bg-black/75 p-2 md:p-5">

    <div class="flex h-full w-full max-w-7xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">
        <div class="flex flex-wrap items-center gap-2 border-b bg-slate-50 px-4 py-2.5">
            <div class="min-w-0 flex-1 truncate font-semibold text-slate-800" x-text="$store.viewer.name"></div>

            <template x-if="$store.viewer.canSearchInViewer()">
                <div class="flex items-center gap-1 rounded-lg border bg-white px-2 py-1">
                    <input type="text"
                           x-model="$store.viewer.searchQuery"
                           @input.debounce.250ms="$store.viewer.applySearch()"
                           @keydown.enter.prevent="$store.viewer.nextMatch()"
                           placeholder="{{ __('ابحث داخل الملف...') }}"
                           class="w-40 text-xs focus:outline-none sm:w-52">
                    <span class="text-xs text-slate-400" x-show="$store.viewer.matchCount > 0"
                          x-text="($store.viewer.matchIndex + 1) + '/' + $store.viewer.matchCount"></span>
                    <button type="button" @click="$store.viewer.prevMatch()" x-show="$store.viewer.matchCount > 0"
                            class="rounded px-1.5 py-0.5 text-xs hover:bg-slate-100">▲</button>
                    <button type="button" @click="$store.viewer.nextMatch()" x-show="$store.viewer.matchCount > 0"
                            class="rounded px-1.5 py-0.5 text-xs hover:bg-slate-100">▼</button>
                </div>
            </template>

            <a :href="$store.viewer.download" class="rounded-lg border bg-white px-3 py-1.5 text-sm hover:bg-slate-100">⬇️ {{ __('تحميل') }}</a>
            <button @click="$store.viewer.close()" class="rounded-lg px-3 py-1.5 text-lg text-slate-500 hover:bg-slate-200" title="{{ __('إغلاق') }}">✕</button>
        </div>

        <div class="relative flex-1 overflow-auto bg-slate-100" x-ref="viewerBody" id="dms-viewer-scroll">
            <div x-show="$store.viewer.loading" class="absolute inset-0 z-20 flex items-center justify-center bg-white/80 text-slate-500">
                {{ __('جاري التحميل…') }}
            </div>

            <div x-show="$store.viewer.error" x-text="$store.viewer.error" class="p-10 text-center text-slate-500"></div>

            <template x-if="$store.viewer.kind === 'image'">
                <div class="flex h-full items-center justify-center p-4">
                    <img :src="$store.viewer.src" :alt="$store.viewer.name"
                         x-on:error="$store.viewer.error = @js(__('تعذر عرض الصورة. جرب تحميلها.'))"
                         class="max-h-full max-w-full rounded object-contain shadow">
                </div>
            </template>

            <template x-if="$store.viewer.kind === 'pdf'">
                <iframe :src="$store.viewer.src" class="h-full w-full border-0"></iframe>
            </template>

            <template x-if="$store.viewer.kind === 'text'">
                <div class="mx-auto max-w-5xl bg-white p-6 shadow-sm">
                    <pre dir="auto" class="viewer-searchable whitespace-pre-wrap break-words text-sm leading-7" x-html="$store.viewer.highlightedText()"></pre>
                </div>
            </template>

            <template x-if="$store.viewer.kind === 'html'">
                <div dir="auto" class="viewer-html viewer-searchable mx-auto max-w-5xl bg-white p-6 shadow-sm md:p-10" x-html="$store.viewer.html"></div>
            </template>

            <template x-if="$store.viewer.kind === 'sheets'">
                <div class="flex h-full flex-col bg-white">
                    <div class="viewer-searchable flex-1 overflow-auto p-3" id="dms-excel-stage"
                         x-html="$store.viewer.sheets[$store.viewer.sheet]?.html"></div>

                    <div class="flex items-center gap-1 overflow-x-auto border-t bg-slate-100 px-3 pt-1.5">
                        <template x-for="(s, i) in $store.viewer.sheets" :key="i">
                            <button type="button" @click="$store.viewer.switchSheet(i)"
                                    :class="$store.viewer.sheet === i ? 'bg-white text-slate-900 font-semibold border-slate-300 border-b-white' : 'bg-slate-200/70 text-slate-600 border-transparent hover:bg-slate-200'"
                                    class="flex items-center gap-1.5 whitespace-nowrap rounded-t-md border border-b-0 px-4 py-1.5 text-xs transition">
                                <span x-show="s.tabColor" :style="'background:' + s.tabColor" class="inline-block h-2 w-2 rounded-full"></span>
                                <span x-text="s.name"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>

@verbatim
<script>
(() => {
    const LIBS = {
        mammoth: 'https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js',
        exceljs: 'https://cdnjs.cloudflare.com/ajax/libs/exceljs/4.4.0/exceljs.min.js',
        xlsx:    'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js',
        purify:  'https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.1.6/purify.min.js',
    };
    const pending = {};
    const load = (key) => pending[key] ??= new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = LIBS[key];
        s.onload = resolve;
        s.onerror = () => reject(new Error('Failed to load ' + key));
        document.head.appendChild(s);
    });

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const argbToCss = (argb) => {
        if (!argb || typeof argb !== 'string') return '';
        const clean = argb.replace(/^#/, '');
        if (clean.length === 8) return '#' + clean.slice(2);
        if (clean.length === 6) return '#' + clean;
        return '';
    };

    const colLetter = (idx) => {
        let s = '';
        let n = idx;
        while (n > 0) {
            const rem = (n - 1) % 26;
            s = String.fromCharCode(65 + rem) + s;
            n = Math.floor((n - 1) / 26);
        }
        return s;
    };

    const borderCss = (b) => {
        if (!b || !b.style) return '';
        const width = b.style === 'thick' ? '2px' : (b.style === 'medium' ? '1.5px' : '1px');
        const style = b.style === 'dashed' ? 'dashed' : (b.style === 'dotted' ? 'dotted' : 'solid');
        const color = argbToCss(b.color?.argb) || '#94a3b8';
        return `${width} ${style} ${color}`;
    };

    const formatCellValue = (cell) => {
        const v = cell.value;
        if (v === null || v === undefined) return '';
        if (typeof v === 'object') {
            if (v instanceof Date) return v.toISOString().slice(0, 10);
            if (Array.isArray(v.richText)) return v.richText.map((r) => r.text || '').join('');
            if (v.result !== undefined) return String(v.result ?? '');
            if (v.text !== undefined) return String(v.text);
            if (v.formula !== undefined) return '';
            return '';
        }
        return String(v);
    };

    const renderExcelJsSheet = (ws) => {
        const maxRow = Math.min(ws.rowCount || 1, 1000);
        const maxCol = Math.min(ws.columnCount || 1, 60);

        const skip = new Set();
        const mergeSpans = {};

        Object.values(ws._merges || {}).forEach((m) => {
            const model = m.model || m;
            const t = model.top, l = model.left, b = model.bottom, r = model.right;
            if (!t || !l || t > maxRow || l > maxCol) return;
            mergeSpans[`${t}:${l}`] = {
                rowspan: Math.min(b, maxRow) - t + 1,
                colspan: Math.min(r, maxCol) - l + 1,
            };
            for (let rr = t; rr <= Math.min(b, maxRow); rr++) {
                for (let cc = l; cc <= Math.min(r, maxCol); cc++) {
                    if (rr !== t || cc !== l) skip.add(`${rr}:${cc}`);
                }
            }
        });

        let colgroup = '<colgroup><col style="width:44px">';
        for (let c = 1; c <= maxCol; c++) {
            const col = ws.getColumn(c);
            const px = col && col.width ? Math.max(60, Math.min(360, Math.round(col.width * 7.5))) : 110;
            colgroup += `<col style="width:${px}px">`;
        }
        colgroup += '</colgroup>';

        let html = `<table class="excel-grid" style="border-collapse:collapse;table-layout:fixed;background:#fff;font-size:12.5px;">${colgroup}`;
        html += '<thead><tr><th style="background:#f1f5f9;border:1px solid #cbd5e1;color:#64748b;font-weight:600;padding:4px;"></th>';
        for (let c = 1; c <= maxCol; c++) {
            html += `<th style="background:#f1f5f9;border:1px solid #cbd5e1;color:#475569;font-weight:600;padding:4px 6px;text-align:center;">${colLetter(c)}</th>`;
        }
        html += '</tr></thead><tbody>';

        for (let r = 1; r <= maxRow; r++) {
            const row = ws.getRow(r);
            const rowH = row.height ? `height:${Math.round(row.height * 1.33)}px;` : '';
            html += `<tr style="${rowH}">`;
            html += `<th style="background:#f8fafc;border:1px solid #cbd5e1;color:#64748b;font-weight:600;padding:4px;text-align:center;">${r}</th>`;

            for (let c = 1; c <= maxCol; c++) {
                const key = `${r}:${c}`;
                if (skip.has(key)) continue;

                const cell = row.getCell(c);
                const styles = ['border:1px solid #e2e8f0', 'padding:4px 8px', 'vertical-align:middle', 'overflow:hidden'];

                if (cell.fill && cell.fill.type === 'pattern' && cell.fill.fgColor) {
                    const bg = argbToCss(cell.fill.fgColor.argb);
                    if (bg) styles.push(`background-color:${bg}`);
                }
                if (cell.font) {
                    const fc = argbToCss(cell.font.color?.argb);
                    if (fc) styles.push(`color:${fc}`);
                    if (cell.font.bold) styles.push('font-weight:700');
                    if (cell.font.italic) styles.push('font-style:italic');
                    if (cell.font.underline) styles.push('text-decoration:underline');
                    if (cell.font.size) styles.push(`font-size:${Math.min(28, Math.max(10, cell.font.size))}px`);
                }
                if (cell.alignment) {
                    if (cell.alignment.horizontal) styles.push(`text-align:${cell.alignment.horizontal}`);
                    if (cell.alignment.vertical) styles.push(`vertical-align:${cell.alignment.vertical}`);
                    if (cell.alignment.wrapText) styles.push('white-space:pre-wrap');
                }
                if (cell.border) {
                    if (cell.border.top) { const s = borderCss(cell.border.top); if (s) styles.push(`border-top:${s}`); }
                    if (cell.border.bottom) { const s = borderCss(cell.border.bottom); if (s) styles.push(`border-bottom:${s}`); }
                    if (cell.border.left) { const s = borderCss(cell.border.left); if (s) styles.push(`border-left:${s}`); }
                    if (cell.border.right) { const s = borderCss(cell.border.right); if (s) styles.push(`border-right:${s}`); }
                }

                const span = mergeSpans[key];
                const spanAttr = span
                    ? `${span.rowspan > 1 ? ` rowspan="${span.rowspan}"` : ''}${span.colspan > 1 ? ` colspan="${span.colspan}"` : ''}`
                    : '';

                html += `<td${spanAttr} style="${styles.join(';')}">${esc(formatCellValue(cell))}</td>`;
            }
            html += '</tr>';
        }
        html += '</tbody></table>';
        return html;
    };

    const csvToTable = (text) => {
        const first = text.split('\n', 1)[0] || '';
        const delim = [',', ';', '\t'].map((d) => [d, first.split(d).length]).sort((a, b) => b[1] - a[1])[0][0];
        const rows = [];
        let row = [], cell = '', quoted = false;
        for (let i = 0; i < text.length; i++) {
            const c = text[i];
            if (quoted) {
                if (c === '"') { if (text[i + 1] === '"') { cell += '"'; i++; } else { quoted = false; } }
                else { cell += c; }
            } else if (c === '"') { quoted = true; }
            else if (c === delim) { row.push(cell); cell = ''; }
            else if (c === '\n') { row.push(cell); rows.push(row); row = []; cell = ''; if (rows.length >= 1000) break; }
            else if (c !== '\r') { cell += c; }
        }
        if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
        return '<table>' + rows.map((r, i) =>
            '<tr>' + r.map((c) => (i === 0 ? '<th style="background:#f1f5f9;font-weight:700">' : '<td>') + esc(c) + (i === 0 ? '</th>' : '</td>')).join('') + '</tr>'
        ).join('') + '</table>';
    };

    document.addEventListener('alpine:init', () => {
        Alpine.store('viewer', {
            open: false, loading: false, error: '',
            name: '', kind: '', src: '', text: '', html: '', sheets: [], sheet: 0, download: '',
            searchQuery: '', matchCount: 0, matchIndex: 0,

            canSearchInViewer() {
                return ['text', 'html', 'sheets'].includes(this.kind);
            },

            highlightedText() {
                const raw = esc(this.text);
                const q = (this.searchQuery || '').trim();
                if (!q) return raw;
                const safeQ = q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                return raw.replace(new RegExp(safeQ, 'gi'), (m) => `<mark class="viewer-mark">${m}</mark>`);
            },

            switchSheet(index) {
                this.sheet = index;
                setTimeout(() => this.applySearch(), 60);
            },

            applySearch() {
                if (this.kind === 'text') {
                    setTimeout(() => this.refreshMarks(), 40);
                    return;
                }
                const container = document.querySelector('#dms-viewer-scroll .viewer-searchable');
                if (!container) return;

                container.querySelectorAll('mark.viewer-mark').forEach((m) => {
                    m.replaceWith(document.createTextNode(m.textContent));
                });
                container.normalize();

                const q = (this.searchQuery || '').trim();
                if (!q) {
                    this.matchCount = 0;
                    this.matchIndex = 0;
                    return;
                }

                const needle = q.toLowerCase();
                const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT);
                const nodes = [];
                let n;
                while ((n = walker.nextNode())) {
                    if (n.nodeValue && n.nodeValue.toLowerCase().includes(needle)) {
                        nodes.push(n);
                    }
                }

                nodes.forEach((node) => {
                    const text = node.nodeValue;
                    const lower = text.toLowerCase();
                    const frag = document.createDocumentFragment();
                    let last = 0, idx = lower.indexOf(needle, last);
                    while (idx !== -1) {
                        if (idx > last) frag.appendChild(document.createTextNode(text.slice(last, idx)));
                        const mark = document.createElement('mark');
                        mark.className = 'viewer-mark';
                        mark.textContent = text.slice(idx, idx + q.length);
                        frag.appendChild(mark);
                        last = idx + q.length;
                        idx = lower.indexOf(needle, last);
                    }
                    if (last < text.length) frag.appendChild(document.createTextNode(text.slice(last)));
                    node.parentNode.replaceChild(frag, node);
                });

                this.refreshMarks();
            },

            refreshMarks() {
                const marks = Array.from(document.querySelectorAll('#dms-viewer-scroll mark.viewer-mark'));
                this.matchCount = marks.length;
                this.matchIndex = 0;
                this.focusCurrentMark(marks);
            },

            nextMatch() {
                const marks = Array.from(document.querySelectorAll('#dms-viewer-scroll mark.viewer-mark'));
                if (!marks.length) return;
                this.matchIndex = (this.matchIndex + 1) % marks.length;
                this.focusCurrentMark(marks);
            },

            prevMatch() {
                const marks = Array.from(document.querySelectorAll('#dms-viewer-scroll mark.viewer-mark'));
                if (!marks.length) return;
                this.matchIndex = (this.matchIndex - 1 + marks.length) % marks.length;
                this.focusCurrentMark(marks);
            },

            focusCurrentMark(marks) {
                marks.forEach((m) => m.classList.remove('viewer-mark-active'));
                const target = marks[this.matchIndex];
                if (target) {
                    target.classList.add('viewer-mark-active');
                    target.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
                }
            },

            async show(f) {
                Object.assign(this, {
                    open: true, loading: true, error: '', name: f.name, kind: '',
                    src: '', text: '', html: '', sheets: [], sheet: 0, download: f.download,
                    searchQuery: f.search || '', matchCount: 0, matchIndex: 0,
                });
                document.body.classList.add('overflow-hidden');
                try {
                    await this.render(f);
                    if (this.searchQuery && this.canSearchInViewer()) {
                        setTimeout(() => this.applySearch(), 80);
                    }
                } catch (e) {
                    console.error(e);
                    this.error = 'Unable to preview this file. Try downloading it.';
                }
                this.loading = false;
            },

            async render(f) {
                const ext = (f.ext || '').toLowerCase();
                if (['png', 'jpg', 'jpeg', 'webp', 'gif'].includes(ext)) { this.kind = 'image'; this.src = f.preview; return; }
                if (ext === 'pdf') {
                    this.kind = 'pdf';
                    this.src = f.search ? (f.preview + '#search=' + encodeURIComponent(f.search)) : f.preview;
                    return;
                }
                if (f.size > 15 * 1024 * 1024) { this.error = 'File is too large for browser preview.'; return; }

                const res = await fetch(f.raw, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const buf = await res.arrayBuffer();

                if (ext === 'txt' || ext === 'csv') {
                    let t;
                    try { t = new TextDecoder('utf-8', { fatal: true }).decode(buf); }
                    catch { t = new TextDecoder('windows-1256').decode(buf); }
                    t = t.replace(/^\uFEFF/, '').slice(0, 500000);
                    if (ext === 'csv') {
                        await load('purify');
                        this.html = DOMPurify.sanitize(csvToTable(t), { ADD_ATTR: ['style'] });
                        this.kind = 'html';
                    } else {
                        this.text = t;
                        this.kind = 'text';
                    }
                    return;
                }

                await load('purify');

                if (ext === 'docx') {
                    await load('mammoth');
                    const r = await mammoth.convertToHtml({ arrayBuffer: buf });
                    this.html = DOMPurify.sanitize(r.value) || '<p>(Empty document)</p>';
                    this.kind = 'html';
                    return;
                }

                if (ext === 'xlsx') {
                    await load('exceljs');
                    const wb = new ExcelJS.Workbook();
                    await wb.xlsx.load(buf);
                    this.sheets = wb.worksheets.map((ws) => ({
                        name: ws.name,
                        tabColor: argbToCss(ws.properties?.tabColor?.argb),
                        html: DOMPurify.sanitize(renderExcelJsSheet(ws), { ADD_ATTR: ['style', 'rowspan', 'colspan'] }),
                    }));
                    this.kind = 'sheets';
                    return;
                }

                if (ext === 'xls') {
                    await load('xlsx');
                    const wb = XLSX.read(buf, { type: 'array', sheetRows: 1000 });
                    this.sheets = wb.SheetNames.map((n) => ({
                        name: n,
                        tabColor: '',
                        html: DOMPurify.sanitize(XLSX.utils.sheet_to_html(wb.Sheets[n], { header: '', footer: '' })),
                    }));
                    this.kind = 'sheets';
                    return;
                }

                this.error = 'No preview available for this file type.';
            },

            close() {
                this.open = false;
                this.src = '';
                this.html = '';
                this.text = '';
                this.sheets = [];
                this.searchQuery = '';
                this.matchCount = 0;
                document.body.classList.remove('overflow-hidden');
            },
        });
    });
})();
</script>
@endverbatim
