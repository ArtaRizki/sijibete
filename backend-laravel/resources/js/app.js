import Chart from 'chart.js/auto';
import katex from 'katex';
import renderMathInElement from 'katex/contrib/auto-render';
import 'katex/dist/katex.min.css';

window.Chart = Chart;
window.katex = katex;

window.renderCbtMath = (root = document.body) => {
    if (!root) return;
    try {
        renderMathInElement(root, {
            delimiters: [
                { left: '$$', right: '$$', display: true },
                { left: '\\[', right: '\\]', display: true },
                { left: '$', right: '$', display: false },
                { left: '\\(', right: '\\)', display: false },
            ],
            ignoredTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code', 'option'],
            ignoredClasses: ['no-katex', 'cbt-wysiwyg-editor'],
            throwOnError: false,
        });
    } catch (e) {
        // ignore math syntax error in live typing preview
    }
};

window.renderCbtLatexString = (latex, displayMode = false) => {
    const clean = (latex || '').trim();
    if (!clean) return '';
    try {
        return katex.renderToString(clean, {
            displayMode,
            throwOnError: false,
            strict: false,
        });
    } catch (e) {
        return clean.replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
};

const ALLOWED_RICHTEXT_TAGS = new Set([
    'B', 'STRONG', 'I', 'EM', 'U', 'SUP', 'SUB',
    'UL', 'OL', 'LI', 'P', 'BR', 'IMG',
]);

function sanitizeDomNode(node) {
    if (node.nodeType === Node.TEXT_NODE) {
        return document.createTextNode(node.textContent || '');
    }
    if (node.nodeType !== Node.ELEMENT_NODE) {
        return document.createDocumentFragment();
    }

    const tag = node.tagName.toUpperCase();

    // Preserve rendered math chip inside editor
    if (tag === 'SPAN' && node.classList.contains('cbt-math-chip')) {
        return node.cloneNode(true);
    }

    // Drop script/style/meta/word junk completely
    if (['SCRIPT', 'STYLE', 'META', 'LINK', 'TITLE', 'XML', 'O:P'].includes(tag)) {
        return document.createDocumentFragment();
    }

    // Convert DIV to P so newlines stay clean
    if (tag === 'DIV') {
        const p = document.createElement('p');
        Array.from(node.childNodes).forEach((child) => p.appendChild(sanitizeDomNode(child)));
        return p;
    }

    if (ALLOWED_RICHTEXT_TAGS.has(tag)) {
        const cleanEl = document.createElement(tag.toLowerCase());
        if (tag === 'IMG') {
            const src = node.getAttribute('src') || '';
            if (/^(\/storage\/|https?:\/\/)/i.test(src)) {
                cleanEl.setAttribute('src', src);
                cleanEl.setAttribute('alt', node.getAttribute('alt') || 'Gambar Soal');
                cleanEl.setAttribute('class', node.getAttribute('class') || 'mt-2 max-h-72 rounded-xl border');
                const relPath = node.getAttribute('data-relative-path');
                if (relPath) cleanEl.setAttribute('data-relative-path', relPath);
            } else {
                return document.createDocumentFragment();
            }
        }
        Array.from(node.childNodes).forEach((child) => cleanEl.appendChild(sanitizeDomNode(child)));
        return cleanEl;
    }

    // Unwrap disallowed tags (span, font, h1, etc.) but preserve inner text/children
    const frag = document.createDocumentFragment();
    Array.from(node.childNodes).forEach((child) => frag.appendChild(sanitizeDomNode(child)));
    return frag;
}

function createMathChipElement(latex, displayMode = false) {
    const chip = document.createElement('span');
    chip.className = 'cbt-math-chip';
    chip.setAttribute('contenteditable', 'false');
    chip.setAttribute('data-latex', latex.trim());
    chip.setAttribute('data-display', displayMode ? '1' : '0');
    chip.setAttribute('title', 'Klik untuk mengubah rumus');
    chip.innerHTML = window.renderCbtLatexString(latex, false);
    return chip;
}

function hydrateMathChipsInContainer(container) {
    const walker = document.createTreeWalker(container, NodeFilter.SHOW_TEXT, null);
    const textNodes = [];
    let current;
    while ((current = walker.nextNode())) {
        if (current.parentElement && current.parentElement.closest('.cbt-math-chip')) {
            continue;
        }
        if (current.nodeValue && current.nodeValue.includes('$')) {
            textNodes.push(current);
        }
    }

    const pattern = /(\$\$[\s\S]+?\$\$|\$(?:\\.|[^$\n])+?\$)/g;
    textNodes.forEach((textNode) => {
        const text = textNode.nodeValue;
        if (!pattern.test(text)) return;
        pattern.lastIndex = 0;

        const frag = document.createDocumentFragment();
        let lastIdx = 0;
        let match;
        while ((match = pattern.exec(text)) !== null) {
            if (match.index > lastIdx) {
                frag.appendChild(document.createTextNode(text.slice(lastIdx, match.index)));
            }
            const token = match[0];
            const isDisplay = token.startsWith('$$') && token.endsWith('$$');
            const latex = isDisplay ? token.slice(2, -2).trim() : token.slice(1, -1).trim();
            if (latex) {
                frag.appendChild(createMathChipElement(latex, isDisplay));
            } else {
                frag.appendChild(document.createTextNode(token));
            }
            lastIdx = match.index + token.length;
        }
        if (lastIdx < text.length) {
            frag.appendChild(document.createTextNode(text.slice(lastIdx)));
        }
        textNode.parentNode.replaceChild(frag, textNode);
    });
}

window.cbtQuestionEditor = ($wire) => ({
    showSymbols: false,
    showMathModal: false,
    mathTab: 'builder', // 'builder' | 'presets'
    mathLatex: '',
    mathTarget: { type: 'question', wirePath: null, chipEl: null },
    savedRange: null,
    activeFormats: {
        bold: false,
        italic: false,
        underline: false,
        superscript: false,
        subscript: false,
        ul: false,
        ol: false,
    },

    // Pembentuk rumus visual (isi kotak tanpa hafal LaTeX)
    fracNum: '1',
    fracDen: '2',
    powBase: 'x',
    powExp: '2',
    rootDeg: '',
    rootVal: '16',
    logBase: '10',
    logVal: '100',

    symbolGroups: [
        {
            label: 'Matematika Dasar',
            items: ['×', '÷', '±', '≠', '≤', '≥', '≈', '°', '∞', '%'],
        },
        {
            label: 'Pecahan & Pangkat',
            items: ['½', '⅓', '¼', '¾', '²', '³', '√', 'π'],
        },
        {
            label: 'IPA, Kimia & Yunani',
            items: ['α', 'β', 'γ', 'θ', 'Δ', 'Ω', 'μ', '→', '⇌', '↑', '↓'],
        },
    ],

    mathPresets: [
        { label: 'Pecahan', latex: '\\frac{a}{b}' },
        { label: 'Pecahan Campuran', latex: '2\\frac{1}{2}' },
        { label: 'Akar Kuadrat', latex: '\\sqrt{x}' },
        { label: 'Akar Pangkat 3', latex: '\\sqrt[3]{27}' },
        { label: 'Pythagoras', latex: 'a^2 + b^2 = c^2' },
        { label: 'Persamaan Kuadrat', latex: 'ax^2 + bx + c = 0' },
        { label: 'Rumus ABC', latex: 'x = \\frac{-b \\pm \\sqrt{b^2 - 4ac}}{2a}' },
        { label: 'Luas Lingkaran', latex: 'L = \\pi r^2' },
        { label: 'Energi Kinetik', latex: 'E_k = \\frac{1}{2}mv^2' },
        { label: 'Trigonometri', latex: '\\sin 30^\\circ = \\frac{1}{2}' },
        { label: 'Logaritma', latex: '\\log_{10} 100 = 2' },
        { label: 'Notasi Sigma', latex: '\\sum_{i=1}^{n} x_i' },
        { label: 'Integral', latex: '\\int_{a}^{b} f(x)\\,dx' },
        { label: 'Limit', latex: '\\lim_{x \\to 0} \\frac{\\sin x}{x} = 1' },
        { label: 'Matriks 2×2', latex: '\\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix}' },
        { label: 'Vektor Gaya', latex: '\\vec{F} = m\\vec{a}' },
    ],

    quickMathTokens: [
        { label: 'Pecahan', snippet: '\\frac{a}{b}' },
        { label: 'Pangkat', snippet: '^{2}' },
        { label: 'Indeks', snippet: '_{1}' },
        { label: 'Akar', snippet: '\\sqrt{x}' },
        { label: '×', snippet: ' \\times ' },
        { label: '÷', snippet: ' \\div ' },
        { label: '±', snippet: ' \\pm ' },
        { label: '°', snippet: '^\\circ' },
        { label: 'π', snippet: '\\pi' },
        { label: '≤', snippet: ' \\le ' },
        { label: '≥', snippet: ' \\ge ' },
        { label: '≠', snippet: ' \\ne ' },
    ],

    init() {
        this.loadIntoEditor($wire.question_text || '');

        this._syncHandler = (event) => {
            const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
            const html = detail?.html ?? '';
            this.loadIntoEditor(html);
            if (html.trim() !== '') {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        };
        window.addEventListener('question-editor-sync', this._syncHandler);

        this._optionMathHandler = (event) => {
            const detail = event.detail || {};
            this.openMathModalForField(detail.wirePath, detail.currentText || '');
        };
        window.addEventListener('cbt-open-math-for-field', this._optionMathHandler);
    },

    destroy() {
        if (this._syncHandler) window.removeEventListener('question-editor-sync', this._syncHandler);
        if (this._optionMathHandler) window.removeEventListener('cbt-open-math-for-field', this._optionMathHandler);
    },

    loadIntoEditor(rawHtml) {
        const el = this.$refs.editor;
        if (!el) return;
        let normalized = rawHtml || '';
        if (normalized && !/<(p|div|ul|ol|br|img)\b/i.test(normalized) && normalized.includes('\n')) {
            normalized = normalized.replace(/\n/g, '<br>');
        }
        el.innerHTML = normalized;
        hydrateMathChipsInContainer(el);
        if (this.$refs.wireInput) {
            this.$refs.wireInput.value = rawHtml || '';
        }
        this.updateActiveFormats();
    },

    serializeEditor() {
        const el = this.$refs.editor;
        if (!el) return '';
        const clone = el.cloneNode(true);

        // Replace every math chip back into clean $...$ / $$...$$ for DB & Mobile compatibility
        clone.querySelectorAll('.cbt-math-chip').forEach((chip) => {
            const latex = (chip.getAttribute('data-latex') || '').trim();
            const isDisplay = chip.getAttribute('data-display') === '1';
            const wrapped = latex ? (isDisplay ? `$$${latex}$$` : `$${latex}$`) : '';
            chip.replaceWith(document.createTextNode(wrapped));
        });

        // Sanitize tree
        const cleanWrapper = document.createElement('div');
        Array.from(clone.childNodes).forEach((child) => {
            cleanWrapper.appendChild(sanitizeDomNode(child));
        });

        let html = cleanWrapper.innerHTML.trim();
        // Treat empty <br> / <p><br></p> as empty string
        const plainCheck = html
            .replace(/<br\s*\/?>/gi, '')
            .replace(/<\/?p>/gi, '')
            .replace(/&nbsp;/gi, '')
            .trim();
        if (plainCheck === '' && !html.includes('<img')) {
            return '';
        }
        return html;
    },

    syncToWire() {
        const serialized = this.serializeEditor();
        if (this.$refs.wireInput) {
            this.$refs.wireInput.value = serialized;
            this.$refs.wireInput.dispatchEvent(new Event('input', { bubbles: true }));
        } else {
            $wire.set('question_text', serialized, false);
        }
    },

    saveSelection() {
        const el = this.$refs.editor;
        const sel = window.getSelection();
        if (!el || !sel || sel.rangeCount === 0) return;
        const range = sel.getRangeAt(0);
        if (el.contains(range.commonAncestorContainer)) {
            this.savedRange = range.cloneRange();
        }
    },

    restoreSelection() {
        const el = this.$refs.editor;
        if (!el) return;
        el.focus();
        const sel = window.getSelection();
        if (this.savedRange && el.contains(this.savedRange.commonAncestorContainer)) {
            sel.removeAllRanges();
            sel.addRange(this.savedRange);
        } else {
            const range = document.createRange();
            range.selectNodeContents(el);
            range.collapse(false);
            sel.removeAllRanges();
            sel.addRange(range);
        }
    },

    updateActiveFormats() {
        try {
            this.activeFormats.bold = document.queryCommandState('bold');
            this.activeFormats.italic = document.queryCommandState('italic');
            this.activeFormats.underline = document.queryCommandState('underline');
            this.activeFormats.superscript = document.queryCommandState('superscript');
            this.activeFormats.subscript = document.queryCommandState('subscript');
            this.activeFormats.ul = document.queryCommandState('insertUnorderedList');
            this.activeFormats.ol = document.queryCommandState('insertOrderedList');
        } catch (e) {
            // ignore unsupported browser state
        }
    },

    exec(cmd) {
        const el = this.$refs.editor;
        if (!el) return;
        el.focus();
        document.execCommand(cmd, false, null);
        this.saveSelection();
        this.updateActiveFormats();
        this.syncToWire();
    },

    insertSymbol(sym) {
        this.restoreSelection();
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            range.deleteContents();
            const node = document.createTextNode(sym);
            range.insertNode(node);
            range.setStartAfter(node);
            range.collapse(true);
            sel.removeAllRanges();
            sel.addRange(range);
            this.savedRange = range.cloneRange();
        }
        this.showSymbols = false;
        this.syncToWire();
    },

    handleEditorClick(event) {
        this.saveSelection();
        this.updateActiveFormats();
        const chip = event.target.closest('.cbt-math-chip');
        if (chip && this.$refs.editor.contains(chip)) {
            event.preventDefault();
            this.mathTarget = { type: 'question', wirePath: null, chipEl: chip };
            this.mathLatex = chip.getAttribute('data-latex') || '';
            this.mathTab = 'builder';
            this.showMathModal = true;
        }
    },

    handlePaste(event) {
        event.preventDefault();
        const clipboard = event.clipboardData || window.clipboardData;
        const htmlData = clipboard.getData('text/html');
        const textData = clipboard.getData('text/plain');

        const temp = document.createElement('div');
        if (htmlData) {
            temp.innerHTML = htmlData;
            const cleaned = document.createElement('div');
            Array.from(temp.childNodes).forEach((child) => cleaned.appendChild(sanitizeDomNode(child)));
            hydrateMathChipsInContainer(cleaned);
            document.execCommand('insertHTML', false, cleaned.innerHTML);
        } else if (textData) {
            document.execCommand('insertText', false, textData);
            hydrateMathChipsInContainer(this.$refs.editor);
        }
        this.saveSelection();
        this.syncToWire();
    },

    openMathModalForQuestion() {
        this.saveSelection();
        this.mathTarget = { type: 'question', wirePath: null, chipEl: null };
        this.mathLatex = '';
        this.mathTab = 'builder';
        this.showSymbols = false;
        this.showMathModal = true;
    },

    openMathModalForField(wirePath, currentText = '') {
        this.mathTarget = { type: 'field', wirePath, chipEl: null, currentText };
        this.mathLatex = '';
        this.mathTab = 'builder';
        this.showSymbols = false;
        this.showMathModal = true;
    },

    closeMathModal() {
        this.showMathModal = false;
    },

    applyFractionBuilder() {
        const num = (this.fracNum || 'a').trim();
        const den = (this.fracDen || 'b').trim();
        this.appendMathSnippet(`\\frac{${num}}{${den}}`);
    },

    applyPowerBuilder() {
        const base = (this.powBase || 'x').trim();
        const exp = (this.powExp || '2').trim();
        this.appendMathSnippet(`${base}^{${exp}}`);
    },

    applyRootBuilder() {
        const deg = (this.rootDeg || '').trim();
        const val = (this.rootVal || 'x').trim();
        this.appendMathSnippet(deg ? `\\sqrt[${deg}]{${val}}` : `\\sqrt{${val}}`);
    },

    applyLogBuilder() {
        const base = (this.logBase || '10').trim();
        const val = (this.logVal || 'x').trim();
        this.appendMathSnippet(`\\log_{${base}} ${val}`);
    },

    selectPreset(latex) {
        this.mathLatex = latex;
    },

    appendMathSnippet(snippet) {
        const sep = this.mathLatex.trim() ? ' ' : '';
        this.mathLatex = `${this.mathLatex}${sep}${snippet}`;
    },

    get renderedMathPreview() {
        if (!this.mathLatex.trim()) {
            return '<span class="text-slate-400 text-xs italic">Pilih rumus di bawah atau isi kotak Pembentuk Cepat untuk melihat hasilnya di sini...</span>';
        }
        return window.renderCbtLatexString(this.mathLatex, true);
    },

    commitMath() {
        const cleanLatex = (this.mathLatex || '').trim();
        if (!cleanLatex) {
            this.closeMathModal();
            return;
        }

        if (this.mathTarget.type === 'field' && this.mathTarget.wirePath) {
            const existing = ($wire.get(this.mathTarget.wirePath) || '').toString().trim();
            const nextVal = existing ? `${existing} $${cleanLatex}$` : `$${cleanLatex}$`;
            $wire.set(this.mathTarget.wirePath, nextVal, true);
            this.closeMathModal();
            return;
        }

        // Update existing chip in question editor
        if (this.mathTarget.chipEl && this.$refs.editor.contains(this.mathTarget.chipEl)) {
            this.mathTarget.chipEl.setAttribute('data-latex', cleanLatex);
            this.mathTarget.chipEl.innerHTML = window.renderCbtLatexString(cleanLatex, false);
            this.syncToWire();
            this.closeMathModal();
            return;
        }

        // Insert new visual chip at saved cursor position in question editor
        this.restoreSelection();
        const sel = window.getSelection();
        const chip = createMathChipElement(cleanLatex, false);
        const spaceAfter = document.createTextNode('\u00A0');

        if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            range.deleteContents();
            range.insertNode(spaceAfter);
            range.insertNode(chip);
            range.setStartAfter(spaceAfter);
            range.collapse(true);
            sel.removeAllRanges();
            sel.addRange(range);
            this.savedRange = range.cloneRange();
        } else {
            this.$refs.editor.appendChild(chip);
            this.$refs.editor.appendChild(spaceAfter);
        }

        this.syncToWire();
        this.closeMathModal();
    },
});

document.addEventListener('DOMContentLoaded', () => {
    window.renderCbtMath(document.body);
});

const ID_MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

window.cbtDateInput = ($wire, field) => ({
    open: false,
    display: '',
    selectedIso: '',
    viewYear: new Date().getFullYear(),
    viewMonth: new Date().getMonth(),
    monthNames: ID_MONTH_NAMES,

    init() {
        this.syncFromIso($wire.get(field) || '');
        this.$watch(() => $wire[field], (val) => {
            this.syncFromIso(val || '');
        });
    },

    pad(n) {
        return String(n).padStart(2, '0');
    },

    parseIso(iso) {
        const m = String(iso || '').trim().match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return null;
        const y = parseInt(m[1], 10);
        const mo = parseInt(m[2], 10);
        const d = parseInt(m[3], 10);
        const check = new Date(y, mo - 1, d);
        if (check.getFullYear() !== y || check.getMonth() !== mo - 1 || check.getDate() !== d) return null;
        return { y, mo, d };
    },

    syncFromIso(iso) {
        const parsed = this.parseIso(iso);
        if (!parsed) {
            this.selectedIso = '';
            this.display = '';
            return;
        }
        this.selectedIso = `${parsed.y}-${this.pad(parsed.mo)}-${this.pad(parsed.d)}`;
        this.display = `${this.pad(parsed.d)}/${this.pad(parsed.mo)}/${parsed.y}`;
        this.viewYear = parsed.y;
        this.viewMonth = parsed.mo - 1;
    },

    parseDisplay(raw) {
        let s = String(raw || '').trim().replace(/-/g, '/');
        if (/^\d{8}$/.test(s)) {
            s = `${s.slice(0, 2)}/${s.slice(2, 4)}/${s.slice(4, 8)}`;
        }
        const m = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (!m) return null;
        const d = parseInt(m[1], 10);
        const mo = parseInt(m[2], 10);
        const y = parseInt(m[3], 10);
        if (y < 1900 || y > 2100 || mo < 1 || mo > 12 || d < 1 || d > 31) return null;
        const check = new Date(y, mo - 1, d);
        if (check.getFullYear() !== y || check.getMonth() !== mo - 1 || check.getDate() !== d) return null;
        return `${y}-${this.pad(mo)}-${this.pad(d)}`;
    },

    onInput() {
        const iso = this.parseDisplay(this.display);
        if (iso) {
            this.selectedIso = iso;
            $wire.set(field, iso, false);
        }
    },

    commitDisplay() {
        const iso = this.parseDisplay(this.display);
        if (iso) {
            this.syncFromIso(iso);
            $wire.set(field, iso, false);
        } else if (this.selectedIso) {
            this.syncFromIso(this.selectedIso);
        }
    },

    selectDay(day) {
        const iso = `${this.viewYear}-${this.pad(this.viewMonth + 1)}-${this.pad(day)}`;
        this.syncFromIso(iso);
        $wire.set(field, iso, false);
        this.open = false;
    },

    selectToday() {
        const now = new Date();
        const iso = `${now.getFullYear()}-${this.pad(now.getMonth() + 1)}-${this.pad(now.getDate())}`;
        this.syncFromIso(iso);
        $wire.set(field, iso, false);
        this.open = false;
    },

    prevMonth() {
        if (this.viewMonth === 0) {
            this.viewMonth = 11;
            this.viewYear -= 1;
        } else {
            this.viewMonth -= 1;
        }
    },

    nextMonth() {
        if (this.viewMonth === 11) {
            this.viewMonth = 0;
            this.viewYear += 1;
        } else {
            this.viewMonth += 1;
        }
    },

    get calendarCells() {
        const firstDay = new Date(this.viewYear, this.viewMonth, 1).getDay(); // 0=Sun..6=Sat
        const offset = (firstDay + 6) % 7; // Senin=0 .. Minggu=6
        const daysInMonth = new Date(this.viewYear, this.viewMonth + 1, 0).getDate();
        const cells = [];
        for (let i = 0; i < offset; i++) cells.push(null);
        for (let d = 1; d <= daysInMonth; d++) cells.push(d);
        return cells;
    },

    isSelected(day) {
        if (!day || !this.selectedIso) return false;
        const iso = `${this.viewYear}-${this.pad(this.viewMonth + 1)}-${this.pad(day)}`;
        return iso === this.selectedIso;
    },

    isToday(day) {
        if (!day) return false;
        const now = new Date();
        return now.getFullYear() === this.viewYear && now.getMonth() === this.viewMonth && now.getDate() === day;
    },
});

document.addEventListener('livewire:navigated', () => {
    setTimeout(() => window.renderCbtMath(document.body), 50);
});

document.addEventListener('livewire:init', () => {
    if (window.Livewire?.hook) {
        window.Livewire.hook('morph.updated', ({ el }) => {
            setTimeout(() => window.renderCbtMath(el), 30);
        });
    }
});
