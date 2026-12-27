import { tachNoiDung, ghepNoiDung, cachDich, khoaBang } from './ngon-ngu-noi-dung';

// Anh dai dien Filament co alt chua ten nguoi nen bo qua ca phan tu.
const SKIP = 'script,style,noscript,template,svg,canvas,code,pre,textarea,input,[contenteditable]:not([contenteditable="false"]),[translate="no"],.notranslate,[data-ngon-ngu],.tiptap,.ProseMirror,.fi-fo-rich-editor,.fi-fo-code-editor,.fi-fo-markdown-editor,.logo,[data-dinh-danh],.fi-avatar,#phpdebugbar,.phpdebugbar';
const ATTRIBUTES = ['placeholder', 'title', 'aria-label', 'alt'];
const STORAGE = 'khoinghiep_ngon_ngu';
const COPY = {
    vi: ['Chọn ngôn ngữ', 'Đang dịch…', 'Bản dịch tự động', 'Chưa dịch hết nội dung', 'Thử lại', 'Chưa thể dịch lúc này'],
    en: ['Choose language', 'Translating…', 'Automatic translation', 'Some content could not be translated', 'Try again', 'Translation is unavailable'],
    fr: ['Choisir la langue', 'Traduction…', 'Traduction automatique', 'Traduction incomplète', 'Réessayer', 'Traduction indisponible'],
    id: ['Pilih bahasa', 'Menerjemahkan…', 'Terjemahan otomatis', 'Sebagian belum diterjemahkan', 'Coba lagi', 'Terjemahan tidak tersedia'],
    cs: ['Vybrat jazyk', 'Překládání…', 'Automatický překlad', 'Neúplný překlad', 'Zkusit znovu', 'Překlad není dostupný'],
    de: ['Sprache wählen', 'Übersetzung…', 'Automatische Übersetzung', 'Übersetzung unvollständig', 'Erneut versuchen', 'Übersetzung nicht verfügbar'],
    es: ['Elegir idioma', 'Traduciendo…', 'Traducción automática', 'Traducción incompleta', 'Reintentar', 'Traducción no disponible'],
    it: ['Scegli lingua', 'Traduzione…', 'Traduzione automatica', 'Traduzione incompleta', 'Riprova', 'Traduzione non disponibile'],
    nl: ['Taal kiezen', 'Vertalen…', 'Automatische vertaling', 'Onvolledige vertaling', 'Opnieuw proberen', 'Vertaling niet beschikbaar'],
    pt: ['Escolher idioma', 'Traduzindo…', 'Tradução automática', 'Tradução incompleta', 'Tentar novamente', 'Tradução indisponível'],
    th: ['เลือกภาษา', 'กำลังแปล…', 'คำแปลอัตโนมัติ', 'แปลเนื้อหายังไม่ครบ', 'ลองอีกครั้ง', 'ไม่สามารถแปลได้ในขณะนี้'],
    ja: ['言語を選択', '翻訳中…', '自動翻訳', '一部を翻訳できませんでした', '再試行', '翻訳を利用できません'],
    ko: ['언어 선택', '번역 중…', '자동 번역', '일부 내용을 번역하지 못했습니다', '다시 시도', '번역을 사용할 수 없습니다'],
    zh: ['选择语言', '正在翻译…', '自动翻译', '部分内容未能翻译', '重试', '暂时无法翻译'],
    'zh-Hant': ['選擇語言', '正在翻譯…', '自動翻譯', '部分內容未能翻譯', '重試', '暫時無法翻譯'],
};

class NgonNgu {
    constructor() {
        this.records = new Map();
        this.translations = new Map();
        // Bang dich la noi dung chung, giu qua cac lan dieu huong.
        this.tables = new Map();
        this.tableLoading = new Map();
        this.tableErrors = new Set();
        this.failed = new Set();
        this.languageAttrs = new Map();
        this.generation = 0;
        this.selected = 'vi';
        this.available = new Set(['vi']);
        this.status = 'goc';
        this.observer = new MutationObserver(records => {
            const changed = records.some(record => {
                const el = record.target.nodeType === Node.TEXT_NODE ? record.target.parentElement : record.target;
                if (!el || el.closest?.(SKIP)) return false;
                const entry = this.records.get(record.target)?.get(record.type === 'characterData' ? '' : record.attributeName);
                return !entry || this.read(entry) !== entry.last;
            });
            if (changed) this.schedule();
        });
        document.addEventListener('click', e => this.click(e));
        document.addEventListener('keydown', e => this.keydown(e));
        document.addEventListener('focusin', e => {
            document.querySelectorAll('[data-ngon-ngu]').forEach(root => { if (!root.contains(e.target)) this.close(root); });
        });
        window.addEventListener('resize', () => this.position());
        window.addEventListener('scroll', () => { this.position(); this.schedule(); }, { passive: true });
        document.addEventListener('livewire:navigating', () => this.cleanup());
        document.addEventListener('livewire:navigated', () => this.start());
        const hooks = () => {
            if (this.hooksInstalled) return;
            this.hooksInstalled = true;
            // Khoi phuc ban goc ca thanh phan truoc khi so sanh, de Livewire khong thay chu da dich la khac.
            window.Livewire.hook('morph', ({ el }) => this.restore(el));
            window.Livewire.hook('island.morph', ({ startNode }) => this.restore(startNode.parentElement));
            // Ap ngay ban dich da co de chu khong chop ve tieng Viet, roi moi dich phan moi.
            const after = () => { this.applyCached(); this.schedule(); };
            window.Livewire.hook('morphed', after);
            window.Livewire.hook('island.morphed', after);
        };
        document.addEventListener('livewire:init', hooks);
        if (window.Livewire) hooks();
        this.start();
    }

    start() {
        this.cleanup();
        const meta = document.querySelector('meta[name="ngon-ngu"]');
        if (!meta) { this.config = null; return; }
        this.config = JSON.parse(meta.content);
        this.source = this.config.nguon || 'vi';
        this.selected = 'vi';
        try {
            const saved = localStorage.getItem(STORAGE);
            if (this.config.ngonNgu[saved]) this.selected = saved;
        } catch { /* Trinh duyet co the chan luu lua chon. */ }
        this.available = new Set(['vi']);
        this.languagesLoaded = false;
        this.status = this.selected === 'vi' ? 'goc' : 'cho';
        this.observe();
        this.ui();
        if (this.selected !== 'vi') this.loadLanguages().then(() => this.schedule());
    }

    cleanup() {
        this.generation++;
        this.abort?.abort();
        this.listAbort?.abort();
        this.busy = false;
        this.observer.disconnect();
        clearTimeout(this.timer);
        this.restore(document.body);
        this.records.clear();
        this.translations.clear();
        this.failed.clear();
        if (this.source) document.documentElement.lang = this.source;
    }

    observe() {
        this.observer.observe(document.body, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: [...ATTRIBUTES, 'hidden', 'class', 'style'] });
    }

    async loadLanguages(force = false) {
        if (!this.config || (this.languagesLoaded && !force)) return;
        this.listAbort?.abort();
        const abort = this.listAbort = new AbortController();
        const generation = this.generation;
        try {
            const response = await fetch(this.config.danhSach, { headers: { Accept: 'application/json' }, signal: abort.signal });
            if (!response.ok) throw new Error('danh-sach');
            const body = await response.json();
            if (generation !== this.generation) return;
            this.available = new Set(body.ngon_ngu.map(item => item.ma));
            this.machine = new Set(body.ngon_ngu.filter(item => item.dich_may).map(item => item.ma));
            this.languagesLoaded = true;
            if (!body.san_sang) this.status = 'loi';
            else if (!this.available.has(this.selected)) this.select('vi');
            else if (this.selected !== 'vi') this.status = 'cho';
        } catch (error) {
            if (error.name !== 'AbortError' && generation === this.generation) this.status = 'loi';
        }
        this.ui();
    }

    select(language) {
        if (!this.config.ngonNgu[language]) return;
        this.generation++;
        this.abort?.abort();
        this.busy = false;
        this.restore(document.body);
        this.failed.clear();
        this.tableErrors.forEach(ma => this.tables.delete(ma));
        this.tableErrors.clear();
        this.selected = language;
        this.retryAt = 0;
        this.status = language === 'vi' ? 'goc' : 'cho';
        document.documentElement.lang = this.source;
        try { localStorage.setItem(STORAGE, language); } catch {}
        this.ui();
        this.schedule();
    }

    ui() {
        if (!this.config) return;
        const copy = COPY[this.selected] || COPY.vi;
        const language = this.config.ngonNgu[this.selected];
        const message = ({ goc: 'Tiếng Việt', cho: copy[1], xong: copy[2], mot_phan: copy[3], loi: copy[5] })[this.status];
        document.querySelectorAll('[data-ngon-ngu]').forEach(root => {
            root.lang = this.selected;
            root.querySelector('[data-nn-ma]').textContent = language.nhan;
            root.querySelector('[data-nn-mo]').setAttribute('aria-label', `${copy[0]}: ${language.ten}`);
            root.querySelectorAll('[data-nn-chon]').forEach(button => {
                button.disabled = !this.available.has(button.dataset.nnChon);
                button.setAttribute('aria-checked', String(button.dataset.nnChon === this.selected));
            });
            root.querySelector('[data-nn-trang-thai]').textContent = message;
            const retry = root.querySelector('[data-nn-thu-lai]');
            retry.textContent = copy[4];
            retry.hidden = !['loi', 'mot_phan'].includes(this.status);
            root.querySelector('[data-nn-goc]').hidden = this.selected === 'vi';
            const hint = root.querySelector('[data-nn-tinh-trang]');
            hint.hidden = !['cho', 'loi', 'mot_phan'].includes(this.status);
            hint.textContent = message;
        });
    }

    open(root) {
        const panel = root.querySelector('[data-nn-bang]');
        panel.hidden = false;
        root.querySelector('[data-nn-mo]').setAttribute('aria-expanded', 'true');
        this.position();
        const selected = root.querySelector('[aria-checked="true"]:not(:disabled)') || root.querySelector('[data-nn-chon]:not(:disabled)');
        selected?.focus();
        this.loadLanguages();
    }

    close(root, focus = false) {
        root.querySelector('[data-nn-bang]').hidden = true;
        root.querySelector('[data-nn-mo]').setAttribute('aria-expanded', 'false');
        if (focus) root.querySelector('[data-nn-mo]').focus();
    }

    position() {
        document.querySelectorAll('[data-ngon-ngu]').forEach(root => {
            const panel = root.querySelector('[data-nn-bang]');
            if (panel.hidden) return;
            const rect = root.getBoundingClientRect();
            panel.style.left = `${Math.max(12, Math.min(innerWidth - panel.offsetWidth - 12, rect.right - panel.offsetWidth))}px`;
            panel.style.top = `${Math.max(12, Math.min(rect.bottom + 8, innerHeight - panel.offsetHeight - 12))}px`;
        });
    }

    click(event) {
        if (!this.config) return;
        const root = event.target.closest('[data-ngon-ngu]');
        document.querySelectorAll('[data-ngon-ngu]').forEach(item => { if (item !== root) this.close(item); });
        if (!root) return;
        const button = event.target.closest('button');
        if (!button || button.disabled) return;
        if (button.hasAttribute('data-nn-mo')) {
            root.querySelector('[data-nn-bang]').hidden ? this.open(root) : this.close(root);
        } else if (button.hasAttribute('data-nn-chon') || button.hasAttribute('data-nn-goc')) {
            this.select(button.dataset.nnChon || 'vi');
            this.close(root, true);
        } else if (button.hasAttribute('data-nn-thu-lai')) {
            if (Date.now() < (this.retryAt || 0)) return;
            this.failed.clear();
            this.status = 'cho';
            this.ui();
            this.loadLanguages(true).then(() => this.schedule());
        }
    }

    keydown(event) {
        const root = event.target.closest('[data-ngon-ngu]');
        if (!root) return;
        if (event.key === 'Escape') { this.close(root, true); event.preventDefault(); return; }
        if (event.key === 'Tab') { this.close(root); return; }
        if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        if (root.querySelector('[data-nn-bang]').hidden) { this.open(root); return; }
        const buttons = [...root.querySelectorAll('[data-nn-chon]:not(:disabled)')];
        const current = buttons.indexOf(document.activeElement);
        const next = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length - 1 : (current + (event.key === 'ArrowUp' ? -1 : 1) + buttons.length) % buttons.length;
        buttons[next]?.focus();
    }

    read(entry) { return entry.attr ? entry.node.getAttribute(entry.attr) : entry.node.nodeValue; }
    write(entry, text) {
        if (entry.attr) entry.node.setAttribute(entry.attr, text);
        else entry.node.nodeValue = text;
        entry.last = text;
    }

    restore(root) {
        if (!root) return;
        for (const [node, attributes] of this.records) {
            if (!node.isConnected) { this.records.delete(node); continue; }
            if (node !== root && !root.contains(node)) continue;
            for (const entry of attributes.values()) {
                if (this.read(entry) === entry.last && entry.last !== entry.original) this.write(entry, entry.original);
            }
        }
        for (const [el, lang] of this.languageAttrs) {
            if (el === root || root.contains(el)) {
                lang === null ? el.removeAttribute('lang') : el.setAttribute('lang', lang);
                this.languageAttrs.delete(el);
            }
        }
    }

    sourceFor(el) {
        for (let parent = el; parent && parent !== document.documentElement; parent = parent.parentElement) {
            const original = this.languageAttrs.has(parent) ? this.languageAttrs.get(parent) : parent.getAttribute('lang');
            if (original) return original;
        }
        return this.source;
    }

    record(node, attr = '') {
        const original = attr ? node.getAttribute(attr) : node.nodeValue;
        if (!original || !/\p{L}/u.test(original)) return;
        const el = attr ? node : node.parentElement;
        const source = this.sourceFor(el);
        if (!this.config.ngonNgu[source] || source === this.selected) return;
        let attributes = this.records.get(node);
        if (!attributes) { attributes = new Map(); this.records.set(node, attributes); }
        let entry = attributes.get(attr);
        if (!entry || original !== entry.last) {
            entry = { node, attr, original, last: original, source, parts: tachNoiDung(original) };
            attributes.set(attr, entry);
        }
        return entry;
    }

    visible(el) {
        if (el.closest('[hidden],[aria-hidden="true"]')) return false;
        const rect = el.getBoundingClientRect();
        return !!el.getClientRects().length && rect.bottom >= -100 && rect.top < innerHeight + 500;
    }

    collect() {
        const entries = [];
        const walk = document.createTreeWalker(document.body, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, {
            acceptNode: node => {
                if (node.nodeType === Node.ELEMENT_NODE) {
                    if (node.matches(SKIP)) return NodeFilter.FILTER_REJECT;
                    if (node.matches('option') && !node.hasAttribute('value')) return NodeFilter.FILTER_REJECT;
                    return NodeFilter.FILTER_ACCEPT;
                }
                return NodeFilter.FILTER_ACCEPT;
            },
        });
        while (walk.nextNode()) {
            const node = walk.currentNode;
            const el = node.nodeType === Node.TEXT_NODE ? node.parentElement : node;
            if (!this.visible(el)) continue;
            if (node.nodeType === Node.TEXT_NODE) {
                const entry = this.record(node);
                if (entry) entries.push(entry);
            } else {
                for (const attr of ATTRIBUTES) {
                    if (node.hasAttribute(attr)) { const entry = this.record(node, attr); if (entry) entries.push(entry); }
                }
            }
        }
        // Chi dich chu goi y cua o nhap, khong doc hoac sua gia tri nhap.
        document.querySelectorAll('input[placeholder],textarea[placeholder]').forEach(node => {
            if (!node.closest('[translate="no"],[data-ngon-ngu]') && this.visible(node)) {
                const entry = this.record(node, 'placeholder'); if (entry) entries.push(entry);
            }
        });
        return entries;
    }

    cacheKey(source, text) { return JSON.stringify([source, this.selected, text]); }

    async loadTable(language) {
        if (this.tables.has(language)) return;
        if (!this.tableLoading.has(language)) {
            this.tableLoading.set(language, fetch(`${this.config.bang}/${encodeURIComponent(language)}`, { headers: { Accept: 'application/json' } })
                .then(async response => {
                    if (response.status === 404) return {};
                    if (!response.ok) throw new Error('bang');
                    const body = await response.json();
                    return body.bang && typeof body.bang === 'object' && !Array.isArray(body.bang) ? body.bang : {};
                })
                .then(bang => this.tables.set(language, bang))
                // Loi mang: dung bang rong tam thoi, lan chon ngon ngu sau tai lai.
                .catch(() => { this.tables.set(language, {}); this.tableErrors.add(language); })
                .finally(() => this.tableLoading.delete(language)));
        }
        await this.tableLoading.get(language);
    }

    // Cong cu cho nguoi soan bang: goi tu bang dieu khien trinh duyet,
    // await __khoiNghiepNgonNgu.thieuBang('en'). Duyet ca chu dang an, khong gui gi len may chu.
    async thieuBang(language = this.selected === 'vi' ? 'en' : this.selected) {
        if (!this.config) return [];
        await this.loadTable(language);
        const bang = this.tables.get(language) || {};
        const out = new Set();
        // Doc ban goc da ghi nhan, khong doc chu da dich tren trang.
        const original = (node, attr = '') => {
            const entry = this.records.get(node)?.get(attr);
            return entry && this.read(entry) === entry.last ? entry.original : (attr ? node.getAttribute(attr) : node.nodeValue);
        };
        const add = (text, el, check = el) => {
            if (!text || !check || check.closest(SKIP) || this.sourceFor(el) !== 'vi') return;
            for (const part of tachNoiDung(text)) {
                if (!part.keep && cachDich(part.text, bang).cach === 'giu') out.add(khoaBang(part.text));
            }
        };
        const walk = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        while (walk.nextNode()) add(original(walk.currentNode), walk.currentNode.parentElement);
        document.body.querySelectorAll(ATTRIBUTES.map(attr => `[${attr}]`).join(',')).forEach(el => {
            // O nhap nam trong SKIP nhung chu goi y cua no van duoc dich.
            const check = el.matches('input,textarea') ? el.parentElement : el;
            ATTRIBUTES.forEach(attr => add(original(el, attr), el, check));
        });
        return [...out].sort((a, b) => a.localeCompare(b, 'vi'));
    }

    // Bang chi co khoa tieng Viet nen chi dung cho doan nguon la tieng Viet.
    lookup(source, text) {
        const key = this.cacheKey(source, text);
        if (this.translations.has(key)) return { cach: 'may', dich: this.translations.get(key) };
        return cachDich(text, source === 'vi' ? this.tables.get(this.selected) : null);
    }

    apply(entries) {
        for (const entry of entries) {
            if (!entry.node.isConnected || this.read(entry) !== entry.last) continue;
            const translated = text => this.lookup(entry.source, text).dich;
            const value = ghepNoiDung(entry.parts, translated);
            if (value !== entry.last) this.write(entry, value);
            const el = entry.attr ? null : entry.node.parentElement;
            if (el && !el.children.length && entry.parts.every(part => part.keep || translated(part.text) !== undefined)) {
                if (!this.languageAttrs.has(el)) this.languageAttrs.set(el, el.getAttribute('lang'));
                el.lang = this.selected;
            }
        }
    }

    applyCached() {
        if (this.config && this.selected !== 'vi' && this.available.has(this.selected)) this.apply(this.collect());
    }

    schedule() {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => this.translate(), 180);
    }

    async translate() {
        if (!this.config || this.selected === 'vi' || this.busy || !this.available.has(this.selected)) return;
        const generation = this.generation;
        if (!this.tables.has(this.selected)) {
            this.busy = true;
            await this.loadTable(this.selected);
            if (generation !== this.generation) return;
            this.busy = false;
        }
        const entries = this.collect();
        this.apply(entries);
        const pending = new Map();
        let source;
        let size = 0;
        for (const entry of entries) {
            for (const part of entry.parts) {
                const key = this.cacheKey(entry.source, part.text);
                if (part.keep || this.failed.has(key) || pending.has(key)) continue;
                // Da co ban dich (bang hoac may) hoac chu ngan thieu bang: khong gui di.
                const cach = this.lookup(entry.source, part.text);
                if (cach.dich !== undefined || cach.cach === 'giu') continue;
                // Khong co dich may cho ngon ngu nay: doan dai giu tieng Viet, bao chua dich het.
                if (!this.machine?.has(this.selected)) { this.failed.add(key); continue; }
                if (source && source !== entry.source) continue;
                const length = Array.from(part.text).length;
                if (pending.size >= 30 || size + length > 4000) continue;
                source = entry.source;
                pending.set(key, part.text);
                size += length;
            }
        }
        if (!pending.size) {
            this.status = this.failed.size ? 'mot_phan' : 'xong';
            this.ui();
            return;
        }
        this.busy = true;
        this.status = 'cho';
        this.ui();
        const abort = this.abort = new AbortController();
        const timeout = setTimeout(() => abort.abort(), 20000);
        const snippets = [...pending.values()].map((text, index) => ({ ma: `d${index}`, noi_dung: text }));
        let succeeded = false;
        try {
            const response = await fetch(this.config.dich, {
                method: 'POST', signal: abort.signal,
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                body: JSON.stringify({ ngon_ngu_nguon: source, ngon_ngu: this.selected, doan: snippets }),
            });
            if (!response.ok) {
                this.retryAt = Date.now() + Math.min(120, Number(response.headers.get('Retry-After')) || 5) * 1000;
                throw new Error('dich');
            }
            const body = await response.json();
            if (generation !== this.generation) return;
            if (body.ngon_ngu !== this.selected || !Array.isArray(body.ban_dich) || body.ban_dich.length !== snippets.length) throw new Error('phan-hoi');
            const keys = [...pending.keys()];
            body.ban_dich.forEach((item, index) => {
                if (item.ma !== snippets[index].ma || typeof item.noi_dung !== 'string') throw new Error('phan-hoi');
            });
            body.ban_dich.forEach((item, index) => this.translations.set(keys[index], item.noi_dung));
            this.apply(entries);
            succeeded = true;
        } catch {
            if (generation === this.generation) {
                pending.forEach((_, key) => this.failed.add(key));
                this.status = 'mot_phan';
                this.ui();
            }
        } finally {
            clearTimeout(timeout);
            if (generation === this.generation) {
                this.busy = false;
                if (succeeded) this.schedule();
            }
        }
    }
}

if (!window.__khoiNghiepNgonNgu) window.__khoiNghiepNgonNgu = new NgonNgu();
