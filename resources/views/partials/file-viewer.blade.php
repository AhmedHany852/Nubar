{{-- عارض الملفات: PDF / صور / txt / csv / docx / xlsx --}}
<style>
    .viewer-html table { border-collapse: collapse; margin: .5rem 0; font-size: .875rem; }
    .viewer-html td, .viewer-html th { border: 1px solid #cbd5e1; padding: 4px 10px; vertical-align: top; }
    .viewer-html th { background: #f1f5f9; font-weight: 600; }
    .viewer-html h1 { font-size: 1.6rem; font-weight: 700; margin: 1rem 0 .5rem; }
    .viewer-html h2 { font-size: 1.35rem; font-weight: 700; margin: 1rem 0 .5rem; }
    .viewer-html h3 { font-size: 1.15rem; font-weight: 600; margin: .8rem 0 .4rem; }
    .viewer-html p  { margin: .5rem 0; line-height: 1.8; }
    .viewer-html ul { list-style: disc; padding-inline-start: 1.5rem; }
    .viewer-html ol { list-style: decimal; padding-inline-start: 1.5rem; }
    .viewer-html img { max-width: 100%; height: auto; }
    .viewer-html a { color: #4f46e5; text-decoration: underline; }
</style>

<div x-data x-show="$store.viewer.open" x-cloak
     @keydown.escape.window="$store.viewer.close()"
     @click.self="$store.viewer.close()"
     class="fixed inset-0 z-[60] flex items-center justify-center bg-black/70 p-2 md:p-6">
    <div class="flex h-full w-full max-w-6xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl">

        <div class="flex items-center gap-3 border-b px-4 py-3">
            <div class="min-w-0 flex-1 truncate font-semibold" x-text="$store.viewer.name"></div>
            <a :href="$store.viewer.download" class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-100">⬇️ تحميل</a>
            <button @click="$store.viewer.close()" class="rounded-lg px-3 py-1.5 text-lg text-slate-500 hover:bg-slate-100" title="إغلاق (Esc)">✕</button>
        </div>

        <div class="relative flex-1 overflow-auto bg-slate-50">
            <div x-show="$store.viewer.loading" class="absolute inset-0 flex items-center justify-center text-slate-400">جاري التحميل…</div>

            <div x-show="$store.viewer.error" x-text="$store.viewer.error" class="p-10 text-center text-slate-500"></div>

            <template x-if="$store.viewer.kind === 'image'">
                <div class="flex h-full items-center justify-center p-4">
                    <img :src="$store.viewer.src" :alt="$store.viewer.name" class="max-h-full max-w-full object-contain">
                </div>
            </template>

            <template x-if="$store.viewer.kind === 'pdf'">
                <iframe :src="$store.viewer.src" class="h-full w-full border-0"></iframe>
            </template>

            <template x-if="$store.viewer.kind === 'text'">
                <pre dir="auto" class="whitespace-pre-wrap break-words p-5 text-sm leading-7" x-text="$store.viewer.text"></pre>
            </template>

            <template x-if="$store.viewer.kind === 'html'">
                <div dir="auto" class="viewer-html mx-auto max-w-4xl bg-white p-6 md:p-10" x-html="$store.viewer.html"></div>
            </template>

            <template x-if="$store.viewer.kind === 'sheets'">
                <div>
                    <div class="sticky top-0 z-10 flex gap-1 overflow-x-auto border-b bg-white px-3 pt-2">
                        <template x-for="(s, i) in $store.viewer.sheets" :key="i">
                            <button @click="$store.viewer.sheet = i" x-text="s.name"
                                    :class="$store.viewer.sheet === i ? 'border-indigo-500 bg-indigo-50 text-indigo-700' : 'border-transparent hover:bg-slate-100'"
                                    class="whitespace-nowrap rounded-t-lg border-b-2 px-4 py-2 text-sm"></button>
                        </template>
                    </div>
                    <div dir="auto" class="viewer-html overflow-auto bg-white p-4"
                         x-html="$store.viewer.sheets[$store.viewer.sheet]?.html"></div>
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
        xlsx:    'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js',
        purify:  'https://cdnjs.cloudflare.com/ajax/libs/dompurify/3.1.6/purify.min.js',
    };
    const pending = {};
    // المكتبات بتتحمل لما نحتاجها بس (أول مرة تفتح docx/xlsx)
    const load = (key) => pending[key] ??= new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = LIBS[key];
        s.onload = resolve;
        s.onerror = () => reject(new Error('تعذر تحميل ' + key));
        document.head.appendChild(s);
    });

    const esc = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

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
            '<tr>' + r.map((c) => (i === 0 ? '<th>' : '<td>') + esc(c) + (i === 0 ? '</th>' : '</td>')).join('') + '</tr>'
        ).join('') + '</table>';
    };

    document.addEventListener('alpine:init', () => {
        Alpine.store('viewer', {
            open: false, loading: false, error: '',
            name: '', kind: '', src: '', text: '', html: '', sheets: [], sheet: 0, download: '',

            async show(f) {
                Object.assign(this, {
                    open: true, loading: true, error: '', name: f.name, kind: '',
                    src: '', text: '', html: '', sheets: [], sheet: 0, download: f.download,
                });
                document.body.classList.add('overflow-hidden');
                try {
                    await this.render(f);
                } catch (e) {
                    console.error(e);
                    this.error = 'تعذر عرض الملف. جرّب التحميل.';
                }
                this.loading = false;
            },

            async render(f) {
                const ext = f.ext;

                if (['png', 'jpg', 'jpeg'].includes(ext)) { this.kind = 'image'; this.src = f.preview; return; }
                if (ext === 'pdf') { this.kind = 'pdf'; this.src = f.preview; return; }

                if (f.size > 15 * 1024 * 1024) { this.error = 'الملف كبير على المعاينة، حمّله.'; return; }

                const res = await fetch(f.raw, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const buf = await res.arrayBuffer();

                if (ext === 'txt' || ext === 'csv') {
                    let t;
                    try { t = new TextDecoder('utf-8', { fatal: true }).decode(buf); }
                    catch { t = new TextDecoder('windows-1256').decode(buf); }   // ملفات عربي قديمة
                    t = t.replace(/^\uFEFF/, '').slice(0, 500000);
                    if (ext === 'csv') {
                        await load('purify');
                        this.html = DOMPurify.sanitize(csvToTable(t));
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
                    this.html = DOMPurify.sanitize(r.value) || '<p>(المستند فاضي)</p>';
                    this.kind = 'html';
                    return;
                }

                if (ext === 'xlsx') {
                    await load('xlsx');
                    const wb = XLSX.read(buf, { type: 'array', sheetRows: 1000 });
                    this.sheets = wb.SheetNames.map((n) => ({
                        name: n,
                        html: DOMPurify.sanitize(XLSX.utils.sheet_to_html(wb.Sheets[n], { header: '', footer: '' })),
                    }));
                    this.kind = 'sheets';
                    return;
                }

                this.error = 'مفيش معاينة للنوع ده. حمّله.';
            },

            close() {
                this.open = false;
                this.src = '';
                this.html = '';
                this.text = '';
                this.sheets = [];
                document.body.classList.remove('overflow-hidden');
            },
        });
    });
})();
</script>
@endverbatim
