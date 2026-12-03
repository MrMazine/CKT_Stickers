import QRCode from 'qrcode';

export const COLOR_THEMES = {
    emerald: { name: 'أخضر ملكي', bg: '#047857', lightBg: '#ecfdf5', border: '#065f46', text: '#064e3b' },
    blue:    { name: 'أزرق رسمي', bg: '#1e40af', lightBg: '#eff6ff', border: '#1e3a8a', text: '#172554' },
    red:     { name: 'أحمر قاني (تقاعد/هام)', bg: '#991b1b', lightBg: '#fef2f2', border: '#7f1d1d', text: '#450a0a' },
    amber:   { name: 'ذهبي مغربي', bg: '#b45309', lightBg: '#fffbeb', border: '#92400e', text: '#78350f' },
    teal:    { name: 'أخضر تركوازي', bg: '#0f766e', lightBg: '#f0fdfa', border: '#115e59', text: '#134e4a' },
    purple:  { name: 'بنفسجي إداري', bg: '#6b21a8', lightBg: '#faf5ff', border: '#581c87', text: '#3b0764' },
    slate:   { name: 'رمادي فحمي', bg: '#334155', lightBg: '#f8fafc', border: '#1e293b', text: '#0f172a' },
    black:   { name: 'أسود كلاسيكي', bg: '#171717', lightBg: '#f5f5f5', border: '#0a0a0a', text: '#0a0a0a' },
};

export const FORMAT_LABELS = {
    'spine-wide': 'كعب عريض (2/A4)',
    'spine-narrow': 'كعب ضيق (3/A4)',
    'cover-a5': 'واجهة A5 (2/A4)',
    'cover-full': 'واجهة A4 (1/A4)',
    'custom': 'قياس مخصص',
};

const DEFAULT_EMBLEM_SVG = `
    <svg viewBox="0 0 64 64" class="w-full h-full" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="32" cy="32" r="29" stroke="currentColor" stroke-width="3" fill="white"/>
        <polygon points="32,11 37.5,27.5 55,27.5 40.8,37.8 46.2,54 32,43.8 17.8,54 23.2,37.8 9,27.5 26.5,27.5" stroke="#b91c1c" stroke-width="3" fill="none"/>
    </svg>
`;

function escapeHtml(str) {
    if (!str && str !== 0) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function buildThemeFromHex(hex) {
    const clean = (hex || '#0f766e').replace('#', '');
    const r = parseInt(clean.substring(0, 2), 16) || 15;
    const g = parseInt(clean.substring(2, 4), 16) || 118;
    const b = parseInt(clean.substring(4, 6), 16) || 110;
    const dr = Math.max(0, Math.floor(r * 0.72));
    const dg = Math.max(0, Math.floor(g * 0.72));
    const db = Math.max(0, Math.floor(b * 0.72));
    return {
        name: `لون مخصص (#${clean.toUpperCase()})`,
        bg: `#${clean}`,
        lightBg: `rgba(${r}, ${g}, ${b}, 0.08)`,
        border: `rgb(${dr}, ${dg}, ${db})`,
        text: `rgb(${dr}, ${dg}, ${db})`,
    };
}

export default function stickerDesigner(config) {
    return {
        departments: config.departments || [],
        templates: config.templates || [],
        routes: config.routes || {},
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',
        colorThemes: COLOR_THEMES,
        formatLabels: FORMAT_LABELS,

        // Active Form State
        form: {
            box_id: null,
            template_id: null,
            department_id: config.defaultDepartmentId || (config.departments?.[0]?.id ?? null),
            header_ar: '',
            header_fr: '',
            department_ar: '',
            department_fr: '',
            department_code: 'RH',
            logo_url: null,
            uploaded_logo_data: null,
            title_ar: 'الكفاءة المهنية برسم سنة 2026',
            title_fr: 'Aptitude Professionnelle - Exercice 2026',
            year: String(new Date().getFullYear()),
            box_label: 'علبة رقم: 01',
            archive_code: '',
            scan_url: '',
            cote_archive: '',
            room: 'مكتب المصلحة',
            cabinet: 'خزانة 01',
            shelf: 'رف 02',
            retention_years: 10,
            final_disposition: 'conservation',
            details: '',
            details_cols: 'auto',
            entries: [],
            language_mode: 'ar',
            color: 'emerald',
            custom_hex: '#0f766e',
            format: 'spine-wide',
            custom_width_mm: 90,
            custom_height_mm: 130,
            show_logo: true,
            logo_size: 'md',
            logo_position: 'top',
            show_department: true,
            show_qr: true,
            style_theme: 'classic',
        },

        // Batch numbering
        batchEnabled: false,
        batchStart: 1,
        batchCount: 5,
        batchPattern: 'box-of',

        // Excel mail merge
        excelOpen: false,
        excelMode: 'boxes',
        excelBusy: false,

        // Save-as-template mini modal
        saveTplOpen: false,
        newTemplateNameAr: '',
        newTemplateNameFr: '',

        // Print Queue & Modal
        queue: [],
        printModalOpen: false,
        printMarginMm: 8,
        showCutGuides: true,
        inkSaver: false,
        batchName: '',
        committing: false,
        lastSavedBatchUrl: null,

        // Live diagnostics & toast
        fitStatus: { status: 'ok', message: 'المساحة مثالية: جاهز للتصميم والطباعة', badge: 'ملاءمة 100%' },
        toast: { show: false, message: '', icon: '✅' },
        toastTimer: null,
        qrCache: {},

        init() {
            this.syncDepartmentDefaults(false);

            if (config.preloadBox) {
                Object.assign(this.form, config.preloadBox);
                this.showToast('تم تحميل بيانات العلبة من الأرشيف للتعديل أو إعادة الطباعة', '📦');
            } else {
                this.fetchNextBoxNumber();
            }

            if (Array.isArray(config.preloadQueue) && config.preloadQueue.length > 0) {
                this.queue = config.preloadQueue.map((item, idx) => ({
                    ...item,
                    _uid: Date.now() + idx,
                }));
                this.showToast(`تم استرجاع دفعة الطباعة (${this.queue.length} ملصقات)`, '🗂️');
            }

            this.renderWorkspacePreview();

            // Keep Ctrl+P cleanly synchronized with modal layout
            window.addEventListener('beforeprint', () => {
                this.renderPrintModalHtml();
            });
        },

        get filteredTemplates() {
            return this.templates.filter(t => Number(t.department_id) === Number(this.form.department_id));
        },

        get activeColorName() {
            if (this.form.color === 'custom') {
                return `لون مخصص (${(this.form.custom_hex || '#0F766E').toUpperCase()})`;
            }
            return COLOR_THEMES[this.form.color]?.name || 'أخضر ملكي';
        },

        get customFitLabel() {
            const fit = this.calculateCustomFit(this.form.custom_width_mm, this.form.custom_height_mm, 8);
            return `يتسع لـ ${fit.perPage} ملصقات في A4 (${fit.cols}×${fit.rows})`;
        },

        get batchSamplePreview() {
            const first = this.formatBatchLabel(0, this.batchCount, this.batchStart, this.batchPattern);
            const last = this.formatBatchLabel(this.batchCount - 1, this.batchCount, this.batchStart, this.batchPattern);
            return `مثال: ${first} ← ${last}`;
        },

        showToast(message, icon = '✅') {
            this.toast = { show: true, message, icon };
            clearTimeout(this.toastTimer);
            this.toastTimer = setTimeout(() => {
                this.toast.show = false;
            }, 3000);
        },

        syncDepartmentDefaults(fetchNumber = true) {
            const dept = this.departments.find(d => Number(d.id) === Number(this.form.department_id));
            if (!dept) return;
            this.form.header_ar = dept.header_ar || '';
            this.form.header_fr = dept.header_fr || '';
            this.form.department_ar = dept.name_ar || '';
            this.form.department_fr = dept.name_fr || '';
            this.form.department_code = dept.code || 'RH';
            this.form.logo_url = dept.logo_url || null;
            if (!this.form.box_id) {
                this.form.color = dept.default_color || 'emerald';
                if (!this.form.room || this.form.room.startsWith('مكتب ')) {
                    this.form.room = `مكتب ${dept.name_ar}`;
                }
            }
            if (fetchNumber) {
                this.fetchNextBoxNumber();
            }
            this.renderWorkspacePreview();
        },

        async fetchNextBoxNumber() {
            if (!this.form.department_id || !this.routes.nextNumber) return;
            try {
                const url = `${this.routes.nextNumber}?department_id=${this.form.department_id}&year=${encodeURIComponent(this.form.year || new Date().getFullYear())}`;
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (!this.form.box_id) {
                    this.form.box_label = data.box_label;
                    this.form.archive_code = data.archive_code;
                    this.batchStart = data.next_box_number || 1;
                    this.renderWorkspacePreview();
                }
            } catch (e) {
                // Silent offline fallback
            }
        },

        applyTemplate(tpl) {
            this.form.template_id = tpl.id;
            this.form.title_ar = tpl.title_ar || '';
            this.form.title_fr = tpl.title_fr || '';
            this.form.details = tpl.default_details || '';
            this.form.entries = [];
            this.form.color = tpl.default_color || 'emerald';
            if (tpl.custom_hex) this.form.custom_hex = tpl.custom_hex;
            this.form.format = tpl.default_format || 'spine-wide';
            if (tpl.custom_width_mm) this.form.custom_width_mm = tpl.custom_width_mm;
            if (tpl.custom_height_mm) this.form.custom_height_mm = tpl.custom_height_mm;
            this.form.language_mode = tpl.language_mode || 'ar';
            this.form.cote_archive = tpl.classification_code
                ? `${tpl.classification_code}/${this.form.year}`
                : '';
            this.form.retention_years = tpl.retention_years || 10;
            this.form.final_disposition = tpl.final_disposition || 'conservation';
            this.renderWorkspacePreview();
            this.showToast(`تم تطبيق نموذج: ${tpl.name_ar}`);
        },

        handleLogoUpload(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            if (!file.type.startsWith('image/')) {
                this.showToast('يرجى اختيار ملف صورة صالح (PNG, JPG, SVG)', '⚠️');
                return;
            }
            const reader = new FileReader();
            reader.onload = (e) => {
                this.form.uploaded_logo_data = e.target.result;
                this.form.show_logo = true;
                this.renderWorkspacePreview();
                this.showToast('تم تحميل الشعار المخصص بنجاح', '🏛️');
            };
            reader.readAsDataURL(file);
        },

        clearUploadedLogo() {
            this.form.uploaded_logo_data = null;
            this.renderWorkspacePreview();
            this.showToast('تمت العودة إلى الشعار الافتراضي للمصلحة');
        },

        selectColor(key) {
            this.form.color = key;
            this.renderWorkspacePreview();
        },

        selectCustomColor(hex) {
            this.form.custom_hex = hex;
            this.form.color = 'custom';
            this.renderWorkspacePreview();
        },

        snapshotForm() {
            return JSON.parse(JSON.stringify({
                ...this.form,
                _uid: Date.now() + Math.floor(Math.random() * 10000),
            }));
        },

        addToQueue() {
            if (!this.form.title_ar.trim()) {
                this.showToast('يرجى إدخال العنوان الرئيسي أولاً', '⚠️');
                return;
            }
            this.queue.push(this.snapshotForm());
            this.renderWorkspacePreview();
            this.showToast('تمت إضافة الملصق إلى قائمة الطباعة المجمعة');
        },

        formatBatchLabel(idx, count, startNum, pattern) {
            const cur = Number(startNum) + idx;
            const end = Number(startNum) + Number(count) - 1;
            const pad = Math.max(2, String(end).length);
            const curStr = String(cur).padStart(pad, '0');
            const totStr = String(end).padStart(pad, '0');
            if (pattern === 'box-simple') return `علبة رقم: ${curStr}`;
            if (pattern === 'file-of') return `ملف ${curStr} / ${totStr}`;
            return `علبة رقم ${curStr}/${totStr}`;
        },

        generateBatchToQueue() {
            const count = Math.min(100, Math.max(2, parseInt(this.batchCount, 10) || 5));
            const start = Math.max(1, parseInt(this.batchStart, 10) || 1);
            for (let i = 0; i < count; i++) {
                const snap = this.snapshotForm();
                snap.box_id = null;
                snap.box_label = this.formatBatchLabel(i, count, start, this.batchPattern);
                snap.archive_code = `CKT-${snap.department_code}-${snap.year}-${String(start + i).padStart(4, '0')}`;
                this.queue.push(snap);
            }
            this.renderWorkspacePreview();
            this.showToast(`تم توليد وإضافة ${count} ملصقات مرقمة تلقائياً`, '🔢');
        },

        editQueueItem(idx) {
            const item = this.queue[idx];
            if (!item) return;
            this.form = JSON.parse(JSON.stringify(item));
            this.queue.splice(idx, 1);
            this.renderWorkspacePreview();
            this.showToast('تم تحميل الملصق للتعديل', '✏️');
        },

        duplicateQueueItem(idx) {
            const item = this.queue[idx];
            if (!item) return;
            const copy = JSON.parse(JSON.stringify(item));
            copy._uid = Date.now() + Math.floor(Math.random() * 10000);
            copy.box_id = null;
            this.queue.splice(idx + 1, 0, copy);
            this.renderWorkspacePreview();
            this.showToast('تم تكرار الملصق في القائمة', '📄');
        },

        moveQueueItem(idx, delta) {
            const target = idx + delta;
            if (target < 0 || target >= this.queue.length) return;
            const [moved] = this.queue.splice(idx, 1);
            this.queue.splice(target, 0, moved);
            this.renderWorkspacePreview();
        },

        removeFromQueue(idx) {
            this.queue.splice(idx, 1);
            this.renderWorkspacePreview();
            this.showToast('تم حذف الملصق من القائمة', '🗑️');
        },

        clearQueue() {
            this.queue = [];
            this.renderWorkspacePreview();
            this.showToast('تم تفريغ قائمة الطباعة', '🧹');
        },

        resetForm() {
            this.form.box_id = null;
            this.form.title_ar = '';
            this.form.title_fr = '';
            this.form.details = '';
            this.form.entries = [];
            this.fetchNextBoxNumber();
            this.renderWorkspacePreview();
            this.showToast('تم تفريغ الحقول');
        },

        async handleExcelUpload(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.excelBusy = true;

            try {
                const fd = new FormData();
                fd.append('file', file);
                fd.append('mode', this.excelMode);
                fd.append('department_id', this.form.department_id || '');

                const res = await fetch(this.routes.importExcel, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json' },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(data.message || 'تعذر قراءة ملف Excel', '⚠️');
                    return;
                }

                if (data.mode === 'entries') {
                    this.form.details = data.formatted_details;
                    this.form.entries = data.entries || [];
                    this.renderWorkspacePreview();
                    this.showToast(`تم استيراد ${data.count} اسم(أسماء) إلى الملصق وفهرستها للبحث!`, '📊');
                } else if (data.mode === 'boxes' && Array.isArray(data.boxes)) {
                    data.boxes.forEach((row, i) => {
                        const snap = this.snapshotForm();
                        snap.box_id = null;
                        snap.title_ar = row.title_ar || snap.title_ar;
                        snap.title_fr = row.title_fr || '';
                        snap.year = row.year || snap.year;
                        snap.box_label = row.box_label || snap.box_label;
                        snap.details = row.details || '';
                        snap.cote_archive = row.cote_archive || '';
                        snap.room = row.room || snap.room;
                        snap.cabinet = row.cabinet || snap.cabinet;
                        snap.shelf = row.shelf || snap.shelf;
                        snap.retention_years = row.retention_years || 10;
                        snap.final_disposition = row.final_disposition || 'conservation';
                        snap.format = row.format || snap.format;
                        snap.color = row.color || snap.color;
                        snap._uid = Date.now() + i;
                        this.queue.push(snap);
                    });
                    this.renderWorkspacePreview();
                    this.showToast(`تم استيراد ${data.count} علبة أرشيف إلى قائمة الطباعة!`, '📊');
                }
            } catch (e) {
                this.showToast('حدث خطأ أثناء معالجة ملف Excel', '⚠️');
            } finally {
                this.excelBusy = false;
                event.target.value = '';
            }
        },

        async saveCurrentAsTemplate() {
            if (!this.newTemplateNameAr.trim()) {
                this.showToast('يرجى إدخال اسم النموذج', '⚠️');
                return;
            }
            try {
                const res = await fetch(this.routes.storeTemplate, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        department_id: this.form.department_id,
                        name_ar: this.newTemplateNameAr.trim(),
                        name_fr: this.newTemplateNameFr.trim() || null,
                        title_ar: this.form.title_ar || this.newTemplateNameAr.trim(),
                        title_fr: this.form.title_fr || null,
                        default_details: this.form.details || null,
                        default_color: this.form.color,
                        custom_hex: this.form.custom_hex,
                        default_format: this.form.format,
                        custom_width_mm: this.form.custom_width_mm,
                        custom_height_mm: this.form.custom_height_mm,
                        language_mode: this.form.language_mode,
                        classification_code: (this.form.cote_archive || '').split('/')[0] || null,
                        retention_years: this.form.retention_years,
                        final_disposition: this.form.final_disposition,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(data.message || 'تعذر حفظ النموذج', '⚠️');
                    return;
                }
                this.templates.push(data.template);
                this.saveTplOpen = false;
                this.newTemplateNameAr = '';
                this.newTemplateNameFr = '';
                this.showToast('تم حفظ النموذج الجديد في قاعدة البيانات!', '📑');
            } catch (e) {
                this.showToast('خطأ في الاتصال بالخادم', '⚠️');
            }
        },

        // Resolve theme (respects B&W Ink-Saver)
        resolveTheme(item, forceInkSaver = false) {
            if (forceInkSaver || item.style_theme === 'bw') {
                return {
                    bg: '#ffffff',
                    bgText: '#000000',
                    lightBg: '#ffffff',
                    border: '#000000',
                    text: '#000000',
                    badgeBg: '#ffffff',
                    badgeText: '#000000',
                };
            }
            const base = item.color === 'custom'
                ? buildThemeFromHex(item.custom_hex)
                : (COLOR_THEMES[item.color] || COLOR_THEMES.emerald);
            return {
                ...base,
                bgText: '#ffffff',
                badgeBg: '#0f172a',
                badgeText: '#ffffff',
            };
        },

        calculateCustomFit(wMm, hMm, marginMm = 8) {
            const w = Math.min(200, Math.max(25, parseInt(wMm, 10) || 90));
            const h = Math.min(285, Math.max(25, parseInt(hMm, 10) || 130));
            const printableW = Math.max(40, 210 - marginMm * 2);
            const printableH = Math.max(40, 297 - marginMm * 2);
            const cols = Math.max(1, Math.floor((printableW + 4) / (w + 4)));
            const rows = Math.max(1, Math.floor((printableH + 4) / (h + 4)));
            return { cols, rows, perPage: cols * rows };
        },

        paginateByFormat(items, marginMm = 8) {
            const groups = [];
            const map = new Map();
            items.forEach(item => {
                const key = item.format === 'custom'
                    ? `custom:${item.custom_width_mm || 90}x${item.custom_height_mm || 130}`
                    : (item.format || 'spine-wide');
                if (!map.has(key)) {
                    const g = { key, sample: item, items: [] };
                    map.set(key, g);
                    groups.push(g);
                }
                map.get(key).items.push(item);
            });

            const pages = [];
            groups.forEach(g => {
                const fmt = g.sample.format || 'spine-wide';
                let perPage = 2;
                let gridClass = 'grid gap-3 grid-cols-2';
                let label = FORMAT_LABELS[fmt] || fmt;
                if (fmt === 'spine-narrow') {
                    perPage = 3;
                    gridClass = 'grid gap-3 grid-cols-3';
                } else if (fmt === 'cover-a5') {
                    perPage = 2;
                    gridClass = 'grid gap-3 grid-cols-1';
                } else if (fmt === 'cover-full') {
                    perPage = 1;
                    gridClass = 'grid gap-3 grid-cols-1';
                } else if (fmt === 'custom') {
                    perPage = this.calculateCustomFit(g.sample.custom_width_mm, g.sample.custom_height_mm, marginMm).perPage;
                    gridClass = 'flex flex-wrap justify-center items-start gap-3';
                    label = `${g.sample.custom_width_mm}×${g.sample.custom_height_mm}mm`;
                }
                for (let i = 0; i < g.items.length; i += perPage) {
                    pages.push({
                        items: g.items.slice(i, i + perPage),
                        gridClass,
                        formatLabel: label,
                    });
                }
            });
            return pages;
        },

        getMetrics(item) {
            const fmt = item.format || 'spine-wide';
            let widthMm = 95, heightMm = 275;
            if (fmt === 'spine-narrow') { widthMm = 65; heightMm = 275; }
            else if (fmt === 'cover-a5') { widthMm = 190; heightMm = 135; }
            else if (fmt === 'cover-full') { widthMm = 190; heightMm = 275; }
            else if (fmt === 'custom') {
                widthMm = Math.min(200, Math.max(25, parseInt(item.custom_width_mm, 10) || 90));
                heightMm = Math.min(285, Math.max(25, parseInt(item.custom_height_mm, 10) || 130));
            }
            const isVeryNarrow = widthMm <= 52;
            const isNarrow = widthMm <= 75;
            const isShort = heightMm <= 95;
            const mult = item.logo_size === 'sm' ? 0.8 : (item.logo_size === 'lg' ? 1.25 : 1.0);
            const logoPx = Math.round(Math.min(68, Math.max(20, Math.min(widthMm * 0.45, heightMm * 0.22) * 1.1 * mult)));

            return {
                widthMm, heightMm, isVeryNarrow, isNarrow, isShort, logoPx,
                headerFontPx: isVeryNarrow ? 9 : (isNarrow ? 10.5 : (widthMm <= 120 ? 12.5 : 14)),
                deptFontPx: isVeryNarrow ? 8.5 : (isNarrow ? 9.5 : 11),
                titleFontPx: isVeryNarrow ? 13 : (isNarrow ? 15.5 : (widthMm <= 120 ? 20 : 24)),
                detailsFontPx: isVeryNarrow ? 9 : (isNarrow ? 10 : 12),
                paddingPx: isVeryNarrow ? 6 : (isNarrow || isShort ? 10 : 15),
            };
        },

        evaluateFit(item, metrics) {
            const raw = (item.details || '').trim();
            if (!raw) {
                return { useTwoCols: false, fontPx: metrics.detailsFontPx, lineHeight: 1.4, status: 'ok', message: 'المساحة مثالية: جاهز لإضافة المحتويات أو لائحة الأسماء', badge: 'ملاءمة 100%' };
            }
            const lines = raw.split('\n').filter(l => l.trim().length > 0);
            const canTwoCols = !metrics.isVeryNarrow && metrics.widthMm >= 85;
            const colSetting = item.details_cols || 'auto';
            const useTwoCols = (colSetting === '2' && !metrics.isVeryNarrow)
                || (colSetting === 'auto' && canTwoCols && (lines.length >= 6 || raw.length > 240));
            const effLines = useTwoCols ? Math.ceil(lines.length / 2) : lines.length;
            const availMm = Math.max(28, metrics.heightMm * 0.36);
            const estMm = effLines * (metrics.detailsFontPx * 0.48) + (raw.length / (useTwoCols ? 55 : 35)) * 2.0;
            const ratio = estMm / availMm;

            if (ratio > 1.35) {
                return { useTwoCols, fontPx: Math.max(7.5, Math.round(metrics.detailsFontPx * 0.76 * 10) / 10), lineHeight: 1.25, status: 'overflow', message: `تنبيه سعة النص (${lines.length} أسطر): يُنصح بتكبير الملصق`, badge: 'تجاوز السعة ⚠️' };
            }
            if (ratio > 0.85 || useTwoCols) {
                return { useTwoCols, fontPx: Math.max(8.5, Math.round(metrics.detailsFontPx * 0.88 * 10) / 10), lineHeight: 1.32, status: 'adjusted', message: useTwoCols ? `تقسيم تلقائي إلى عمودين (${lines.length} أسطر)` : `ضبط تلقائي لحجم الخط (${lines.length} أسطر)`, badge: useTwoCols ? 'عمودان' : 'ضبط تلقائي' };
            }
            return { useTwoCols: false, fontPx: metrics.detailsFontPx, lineHeight: 1.4, status: 'ok', message: 'المساحة مثالية: النص يتناسب بوضوح مع الملصق', badge: 'ملاءمة 100%' };
        },

        async ensureQrForItems(items) {
            let updated = false;
            for (const item of items) {
                if (!item.show_qr) continue;
                const payload = item.scan_url || item.archive_code || `CKT-${item.department_code}-${item.year}`;
                if (!this.qrCache[payload]) {
                    try {
                        this.qrCache[payload] = await QRCode.toString(payload, {
                            type: 'svg',
                            margin: 0,
                            width: 72,
                            color: { dark: '#0f172a', light: '#ffffff' },
                        });
                        updated = true;
                    } catch (e) {
                        // ignore
                    }
                }
            }
            return updated;
        },

        buildHeaderHtml(item, theme, metrics) {
            const lang = item.language_mode || 'ar';
            const headerAr = escapeHtml(item.header_ar || '').replace(/\n/g, '<br>');
            const headerFr = escapeHtml(item.header_fr || '').replace(/\n/g, '<br>');

            let logoHtml = '';
            if (item.show_logo) {
                const imgSrc = item.uploaded_logo_data || item.logo_url;
                if (imgSrc) {
                    logoHtml = `<img src="${imgSrc}" alt="Logo" style="height:${metrics.logoPx}px; width:auto; max-width:${Math.round(metrics.logoPx * 1.65)}px; object-fit:contain;" class="block mx-auto">`;
                } else {
                    logoHtml = `<div style="width:${metrics.logoPx}px; height:${metrics.logoPx}px; color:${theme.border};" class="inline-block shrink-0">${DEFAULT_EMBLEM_SVG}</div>`;
                }
            }

            const deptAr = escapeHtml(item.department_ar || '');
            const deptFr = escapeHtml(item.department_fr || '');
            const deptText = lang === 'fr' ? (deptFr || deptAr) : (lang === 'bi' && deptFr ? `${deptAr}<div class="text-[9px] font-semibold" dir="ltr">${deptFr}</div>` : deptAr);
            const deptBadge = item.show_department && deptText
                ? `<div class="mt-1 inline-block px-1.5 py-0.5 rounded font-bold leading-tight max-w-full break-words sticker-light-bg" style="font-size:${metrics.deptFontPx}px; background-color:${theme.lightBg}; color:${theme.text}; border:1px solid ${theme.border};">${deptText}</div>`
                : '';

            const textBlock = `
                ${lang !== 'fr' ? `<p class="admin-header-font font-bold text-slate-900 break-words" style="font-size:${metrics.headerFontPx}px; line-height:1.25;">${headerAr}</p>` : ''}
                ${(lang === 'fr' || lang === 'bi') && headerFr ? `<p class="font-bold text-slate-700 break-words mt-0.5" dir="ltr" style="font-size:${Math.max(8, metrics.headerFontPx - 3)}px; line-height:1.2;">${headerFr}</p>` : ''}
            `;

            if (!logoHtml) {
                return `<div class="text-center w-full">${textBlock}${deptBadge}</div>`;
            }
            if (item.logo_position === 'side' && !metrics.isNarrow) {
                return `<div class="flex items-center justify-between gap-2 text-right w-full"><div class="flex-1 min-w-0">${textBlock}${deptBadge}</div><div class="shrink-0">${logoHtml}</div></div>`;
            }
            return `<div class="flex flex-col items-center text-center w-full"><div class="mb-1">${logoHtml}</div>${textBlock}${deptBadge}</div>`;
        },

        buildQrBlock(item, sizePx = 56) {
            if (!item.show_qr) return '';
            const payload = item.scan_url || item.archive_code || `CKT-${item.department_code}-${item.year}`;
            const svg = this.qrCache[payload] || '<div class="w-full h-full bg-slate-100 rounded flex items-center justify-center text-[8px]">QR</div>';
            return `
                <div class="inline-flex flex-col items-center shrink-0">
                    <div class="bg-white p-0.5 border border-slate-300 rounded" style="width:${sizePx}px; height:${sizePx}px;">${svg}</div>
                    ${item.archive_code ? `<span class="text-[8px] font-mono font-bold text-slate-700 mt-0.5" dir="ltr">${escapeHtml(item.archive_code)}</span>` : ''}
                </div>
            `;
        },

        buildMetaLine(item) {
            const loc = [item.room, item.cabinet, item.shelf].filter(Boolean).join(' ← ');
            const dispMap = { conservation: 'حفظ دائم', elimination: 'إتلاف قانوني', tri: 'فرز' };
            const parts = [];
            if (loc) parts.push(`📍 ${escapeHtml(loc)}`);
            if (item.retention_years) parts.push(`DUA: ${item.retention_years}س (${dispMap[item.final_disposition] || 'حفظ دائم'})`);
            return parts.join(' • ');
        },

        buildLabelHtml(item, forceInkSaver = false) {
            const fmt = item.format || 'spine-wide';
            const theme = this.resolveTheme(item, forceInkSaver);
            const metrics = this.getMetrics(item);
            const fit = this.evaluateFit(item, metrics);
            const headerHtml = this.buildHeaderHtml(item, theme, metrics);
            const lang = item.language_mode || 'ar';
            const frameClass = item.style_theme === 'modern' ? 'modern-frame' : 'moroccan-frame';
            const detailsLines = escapeHtml(item.details || '').replace(/\n/g, '<br>');
            const colsClass = fit.useTwoCols ? 'columns-2 gap-3' : '';
            const metaLine = this.buildMetaLine(item);
            const fullH = 'height: calc(297mm - (2 * var(--print-margin, 8mm)) - 6mm);';
            const halfH = 'height: calc((297mm - (2 * var(--print-margin, 8mm)) - 14mm) / 2);';

            const titleBlock = (arClass, frClass) => `
                ${lang !== 'fr' ? `<h3 class="${arClass}">${escapeHtml(item.title_ar || 'عنوان الملف')}</h3>` : ''}
                ${(lang === 'fr' || lang === 'bi') && item.title_fr ? `<p class="${frClass}" dir="ltr">${escapeHtml(item.title_fr)}</p>` : ''}
            `;

            // Custom mm
            if (fmt === 'custom') {
                const w = metrics.widthMm, h = metrics.heightMm;
                return `
                    <div class="cut-guide p-0.5 bg-white shrink-0 relative" style="width:${w}mm; height:${h}mm;">
                        <div class="no-print absolute -top-5 right-0 bg-amber-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-t">${w}×${h}mm</div>
                        <div class="${frameClass} w-full h-full flex flex-col justify-between text-center bg-white overflow-hidden" style="padding:${metrics.paddingPx}px; border-color:${theme.border};">
                            <div class="border-b pb-1" style="border-color:${theme.border};">${headerHtml}</div>
                            <div class="flex-1 flex flex-col justify-center items-center py-1 overflow-hidden min-h-0">
                                ${titleBlock('font-extrabold leading-snug text-slate-950 break-words w-full', 'text-[10px] font-bold text-slate-700 mt-0.5')}
                                ${item.details ? `<div data-details-box="true" class="mt-1 pt-1 border-t border-dashed border-slate-300 text-slate-800 text-right w-full overflow-hidden flex-1 min-h-0 ${colsClass}" style="font-size:${fit.fontPx}px; line-height:${fit.lineHeight};">${detailsLines}</div>` : ''}
                            </div>
                            ${item.show_qr && !metrics.isShort ? `<div class="my-1 flex justify-center">${this.buildQrBlock(item, 42)}</div>` : ''}
                            <div class="mt-auto pt-1 border-t flex items-center justify-between gap-1 shrink-0" style="border-color:${theme.border};">
                                <div class="flex-1 py-0.5 px-1 rounded font-extrabold text-xs sticker-light-bg" style="background:${theme.lightBg}; color:${theme.text}; border:1px solid ${theme.border};">${escapeHtml(item.year)}</div>
                                <div class="flex-1 font-bold py-0.5 px-1 rounded-sm text-[11px] truncate sticker-dark-badge" style="background:${theme.badgeBg}; color:${theme.badgeText}; border:1px solid ${theme.border};">${escapeHtml(item.box_label)}</div>
                            </div>
                        </div>
                    </div>
                `;
            }

            // Narrow Spine (3 / A4)
            if (fmt === 'spine-narrow') {
                return `
                    <div class="cut-guide p-1 flex flex-col bg-white">
                        <div class="${frameClass} flex flex-col justify-between p-3 text-center bg-white overflow-hidden" style="${fullH} border-color:${theme.border};">
                            <div class="border-b-2 pb-2 shrink-0" style="border-color:${theme.border};">${headerHtml}</div>
                            <div class="my-1.5 py-1 px-1.5 font-bold text-[10px] rounded-sm truncate shrink-0 sticker-colored-bg" style="background:${theme.bg}; color:${theme.bgText}; border:1px solid ${theme.border};">
                                ${escapeHtml(item.cote_archive || item.department_ar || 'أرشيف إداري')}
                            </div>
                            <div class="flex-1 flex flex-col justify-center items-center py-1.5 px-0.5 overflow-hidden min-h-0">
                                ${titleBlock('text-sm font-extrabold leading-relaxed text-slate-950 break-words w-full shrink-0', 'text-[11px] font-bold text-slate-700 mt-0.5 shrink-0')}
                                ${item.details ? `<div data-details-box="true" class="mt-2 pt-1.5 border-t border-dashed border-slate-300 text-slate-800 text-right w-full overflow-hidden flex-1 min-h-0" style="font-size:${fit.fontPx}px; line-height:${fit.lineHeight};">${detailsLines}</div>` : ''}
                            </div>
                            <div class="shrink-0 py-1.5 border-t border-dashed border-slate-300 space-y-1">
                                ${metaLine ? `<div class="text-[9px] font-bold text-slate-600 leading-tight">${metaLine}</div>` : ''}
                                ${this.buildQrBlock(item, 52)}
                            </div>
                            <div class="mt-auto pt-1.5 border-t-2 space-y-1 shrink-0" style="border-color:${theme.border};">
                                <div class="py-1 px-2 rounded font-extrabold text-base sticker-light-bg" style="background:${theme.lightBg}; color:${theme.text}; border:1px solid ${theme.border};">${escapeHtml(item.year)}</div>
                                <div class="text-xs font-bold py-1 px-2 rounded-sm sticker-dark-badge" style="background:${theme.badgeBg}; color:${theme.badgeText}; border:1px solid ${theme.border};">${escapeHtml(item.box_label)}</div>
                            </div>
                        </div>
                    </div>
                `;
            }

            // Wide Spine (2 / A4)
            if (fmt === 'spine-wide') {
                return `
                    <div class="cut-guide p-1 flex flex-col bg-white">
                        <div class="${frameClass} flex flex-col justify-between p-4 text-center bg-white overflow-hidden" style="${fullH} border-color:${theme.border};">
                            <div class="border-b-2 pb-2.5 shrink-0" style="border-color:${theme.border};">${headerHtml}</div>
                            <div class="my-2 py-1.5 px-3 font-bold text-xs tracking-wide shrink-0 sticker-colored-bg" style="background:${theme.bg}; color:${theme.bgText}; border:1px solid ${theme.border};">
                                ${lang === 'fr' ? 'ARCHIVES ADMINISTRATIVES' : 'سجل الأرشيف الإداري'} ${item.cote_archive ? `• ${escapeHtml(item.cote_archive)}` : ''}
                            </div>
                            <div class="flex-1 flex flex-col justify-center items-center py-2 px-1 overflow-hidden min-h-0">
                                ${titleBlock('text-xl font-extrabold leading-snug text-slate-950 mb-1 shrink-0', 'text-xs font-bold text-slate-700 mb-2 shrink-0')}
                                ${item.details ? `
                                    <div data-details-box="true" class="w-full p-2.5 rounded-lg text-slate-800 text-right border overflow-hidden min-h-0 sticker-light-bg" style="background:${theme.lightBg}; border-color:${theme.border}; font-size:${fit.fontPx}px; line-height:${fit.lineHeight};">
                                        <div class="font-bold mb-1 underline text-[11px]" style="color:${theme.text};">${lang === 'fr' ? 'Contenu du dossier :' : 'محتويات الملف / التفاصيل:'}</div>
                                        <div class="${colsClass}">${detailsLines}</div>
                                    </div>
                                ` : ''}
                            </div>
                            <div class="shrink-0 py-1.5 border-t border-dashed border-slate-300 flex items-center justify-between gap-2 text-right">
                                <div class="text-[10px] font-bold text-slate-700 leading-relaxed flex-1">
                                    ${metaLine ? `<div>${metaLine}</div>` : ''}
                                    ${item.archive_code ? `<div class="font-mono text-slate-900" dir="ltr">${escapeHtml(item.archive_code)}</div>` : ''}
                                </div>
                                ${this.buildQrBlock(item, 56)}
                            </div>
                            <div class="mt-auto pt-2.5 border-t-2 grid grid-cols-2 gap-2.5 items-center shrink-0" style="border-color:${theme.border};">
                                <div class="py-1.5 px-2 rounded font-extrabold text-lg sticker-light-bg" style="background:${theme.lightBg}; color:${theme.text}; border:1.5px solid ${theme.border};">سنة: ${escapeHtml(item.year || '----')}</div>
                                <div class="font-bold text-sm py-2 px-2 rounded sticker-dark-badge" style="background:${theme.badgeBg}; color:${theme.badgeText}; border:1.5px solid ${theme.border};">${escapeHtml(item.box_label || 'ملف إداري')}</div>
                            </div>
                        </div>
                    </div>
                `;
            }

            // Cover A5 (2 / A4)
            if (fmt === 'cover-a5') {
                return `
                    <div class="cut-guide p-1.5 bg-white">
                        <div class="${frameClass} flex flex-col justify-between p-4 bg-white overflow-hidden" style="${halfH} border-color:${theme.border};">
                            <div class="flex items-start justify-between gap-3 border-b-2 pb-2 shrink-0" style="border-color:${theme.border};">
                                <div class="flex-1">${headerHtml}</div>
                                <div class="text-left shrink-0 space-y-1">
                                    <div class="text-xs font-bold px-3 py-1 rounded sticker-dark-badge" style="background:${theme.badgeBg}; color:${theme.badgeText}; border:1px solid ${theme.border};">${escapeHtml(item.box_label)}</div>
                                    <div class="text-xs font-extrabold px-3 py-1 rounded text-center sticker-light-bg" style="background:${theme.lightBg}; color:${theme.text}; border:1px solid ${theme.border};">برسم سنة ${escapeHtml(item.year)}</div>
                                    ${item.cote_archive ? `<div class="text-[10px] font-bold text-slate-600 text-center">${escapeHtml(item.cote_archive)}</div>` : ''}
                                </div>
                            </div>
                            <div class="my-1.5 py-1.5 px-3 text-center rounded shrink-0 sticker-colored-bg" style="background:${theme.bg}; color:${theme.bgText}; border:1px solid ${theme.border};">
                                ${titleBlock('text-lg font-extrabold leading-snug', 'text-xs font-bold opacity-95 mt-0.5')}
                            </div>
                            <div class="flex-1 py-1 overflow-hidden min-h-0 flex">
                                ${item.details ? `<div data-details-box="true" class="w-full h-full p-2.5 rounded-lg border text-slate-900 text-right font-semibold overflow-hidden sticker-light-bg ${colsClass}" style="background:${theme.lightBg}; border-color:${theme.border}; font-size:${fit.fontPx}px; line-height:${fit.lineHeight};">${detailsLines}</div>` : `<div class="w-full h-full border border-dashed border-slate-300 rounded flex items-center justify-center text-xs text-slate-400">مساحة مخصصة لمحتويات الملف أو لائحة الأسماء</div>`}
                            </div>
                            <div class="mt-1.5 pt-1.5 border-t border-slate-300 flex items-center justify-between gap-2 text-[10px] text-slate-700 font-bold shrink-0">
                                <div class="space-y-0.5">
                                    <div>${escapeHtml(item.department_ar)} • ${escapeHtml(item.archive_code || item.cote_archive || '')}</div>
                                    ${metaLine ? `<div class="text-slate-500">${metaLine}</div>` : ''}
                                </div>
                                ${this.buildQrBlock(item, 44)}
                            </div>
                        </div>
                    </div>
                `;
            }

            // Full A4 Cover (1 / A4)
            return `
                <div class="cut-guide p-1.5 bg-white">
                    <div class="${frameClass} flex flex-col justify-between p-7 bg-white overflow-hidden" style="${fullH} border-color:${theme.border};">
                        <div class="flex items-start justify-between gap-4 border-b-2 pb-4 shrink-0" style="border-color:${theme.border};">
                            <div class="flex-1">${headerHtml}</div>
                            <div class="text-center shrink-0 space-y-1.5">
                                <div class="px-4 py-1.5 rounded font-bold text-sm sticker-colored-bg" style="background:${theme.bg}; color:${theme.bgText}; border:1px solid ${theme.border};">${escapeHtml(item.department_ar)}</div>
                                <div class="text-sm font-bold px-4 py-1 rounded sticker-dark-badge" style="background:${theme.badgeBg}; color:${theme.badgeText}; border:1px solid ${theme.border};">${escapeHtml(item.box_label)}</div>
                                ${item.cote_archive ? `<div class="text-xs font-bold text-slate-600">Cote: ${escapeHtml(item.cote_archive)}</div>` : ''}
                            </div>
                        </div>
                        <div class="my-5 text-center py-5 px-4 rounded-xl border-2 shrink-0 sticker-light-bg" style="background:${theme.lightBg}; border-color:${theme.border};">
                            <span class="inline-block text-xs font-bold px-3 py-1 rounded-full mb-2 sticker-colored-bg" style="background:${theme.bg}; color:${theme.bgText};">ملف إداري رسمي</span>
                            ${titleBlock('text-3xl font-extrabold text-slate-950 leading-normal', 'text-base font-bold text-slate-700 mt-1')}
                            <p class="text-lg font-extrabold mt-2" style="color:${theme.text};">برسم سنة: ${escapeHtml(item.year)}</p>
                        </div>
                        <div class="flex-1 flex flex-col overflow-hidden min-h-0">
                            ${item.details ? `<div data-details-box="true" class="flex-1 p-5 rounded-xl border border-slate-300 bg-slate-50/60 text-slate-900 text-right font-semibold overflow-hidden" style="font-size:${Math.max(13, fit.fontPx + 1.5)}px; line-height:${fit.lineHeight};"><div class="text-sm font-extrabold mb-3 pb-1.5 border-b border-slate-300" style="color:${theme.text};">اللائحة الاسمية / محتويات الملف:</div><div class="${colsClass}">${detailsLines}</div></div>` : ''}
                        </div>
                        <div class="mt-4 pt-3 border-t-2 flex items-center justify-between text-xs font-bold text-slate-700 shrink-0" style="border-color:${theme.border};">
                            <div class="space-y-1">
                                <div>الجماعات الترابية • ${escapeHtml(item.department_ar)}</div>
                                ${metaLine ? `<div class="text-[11px] text-slate-500">${metaLine}</div>` : ''}
                            </div>
                            ${this.buildQrBlock(item, 68)}
                        </div>
                    </div>
                </div>
            `;
        },

        async renderWorkspacePreview() {
            const container = this.$refs.workspaceCanvas;
            if (!container) return;

            const activeItems = this.queue.length > 0 ? this.queue : [this.form];
            await this.ensureQrForItems(activeItems);

            const currentMetrics = this.getMetrics(this.form);
            const fallbackFit = this.evaluateFit(this.form, currentMetrics);
            this.fitStatus = fallbackFit;

            const pages = this.paginateByFormat(activeItems, 8);
            if (pages.length === 1) {
                container.className = pages[0].gridClass;
                container.innerHTML = pages[0].items.map(i => this.buildLabelHtml(i, this.inkSaver)).join('');
            } else {
                container.className = 'space-y-6';
                container.innerHTML = pages.map((p, idx) => `
                    <div>
                        <div class="text-[11px] font-bold text-slate-400 mb-2 border-b border-slate-200 pb-1">
                            ورقة ${idx + 1} من ${pages.length} • ${escapeHtml(p.formatLabel)}
                        </div>
                        <div class="${p.gridClass}">
                            ${p.items.map(i => this.buildLabelHtml(i, this.inkSaver)).join('')}
                        </div>
                    </div>
                `).join('');
            }

            // Real DOM overflow measurement on live single preview
            if (this.queue.length === 0) {
                this.$nextTick(() => {
                    const box = container.querySelector('[data-details-box="true"]');
                    if (!box) return;
                    let px = parseFloat(box.style.fontSize) || fallbackFit.fontPx;
                    let shrunk = false;
                    while (box.scrollHeight > box.clientHeight + 2 && px > 7.5) {
                        px = Math.round((px - 0.5) * 10) / 10;
                        box.style.fontSize = `${px}px`;
                        box.style.lineHeight = '1.25';
                        shrunk = true;
                    }
                    if (box.scrollHeight > box.clientHeight + 2) {
                        this.fitStatus = { status: 'overflow', message: 'تنبيه فعلي: النص يتجاوز حدود الملصق — يرجى تكبير القياس أو تقسيم اللائحة', badge: 'تجاوز فعلي ⚠️' };
                    } else if (shrunk && fallbackFit.status === 'ok') {
                        this.fitStatus = { status: 'adjusted', message: `تم تقليص الخط فعلياً إلى ${px}px لتفادي قص النص`, badge: 'ضبط فعلي' };
                    }
                });
            }
        },

        async openPrintModal() {
            this.printModalOpen = true;
            document.body.classList.add('overflow-hidden');
            await this.renderPrintModalHtml();
        },

        closePrintModal() {
            this.printModalOpen = false;
            document.body.classList.remove('overflow-hidden');
        },

        async renderPrintModalHtml() {
            const container = this.$refs.printModalPages;
            if (!container) return;

            const activeItems = this.queue.length > 0 ? this.queue : [this.form];
            await this.ensureQrForItems(activeItems);

            const marginVal = `${this.printMarginMm}mm`;
            document.documentElement.style.setProperty('--print-margin', marginVal);

            const pages = this.paginateByFormat(activeItems, this.printMarginMm);
            const guidesCls = this.showCutGuides ? 'show-cut-guides' : 'hide-cut-guides';
            const inkCls = this.inkSaver ? 'ink-saver-mode' : '';

            if (this.$refs.printSummaryText) {
                this.$refs.printSummaryText.textContent = `عدد الملصقات: ${activeItems.length} • عدد أوراق الطباعة (A4): ${pages.length}`;
            }

            container.innerHTML = pages.map((page, idx) => `
                <div class="a4-page-wrapper w-full flex flex-col items-center">
                    <div class="no-print text-xs font-bold text-slate-300 mb-1.5">
                        صفحة ${idx + 1} من ${pages.length} (A4 • ${escapeHtml(page.formatLabel)})
                    </div>
                    <div class="a4-preview-page ${guidesCls} ${inkCls} bg-white shadow-2xl border border-slate-400 w-[210mm] h-[297mm] box-border overflow-hidden" style="--print-margin:${marginVal}; padding:${marginVal};">
                        <div class="${page.gridClass} w-full h-full content-start">
                            ${page.items.map(i => this.buildLabelHtml(i, this.inkSaver)).join('')}
                        </div>
                    </div>
                </div>
            `).join('');
        },

        async commitAndAction(action = 'print') {
            this.committing = true;
            try {
                const rawItems = this.queue.length > 0 ? this.queue : [this.form];
                const res = await fetch(this.routes.commit, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                        Accept: 'application/json',
                    },
                    body: JSON.stringify({
                        items: rawItems,
                        batch_name: this.batchName || null,
                        output_type: action === 'pdf' ? 'pdf' : 'print',
                        margin_mm: this.printMarginMm,
                        ink_saver: this.inkSaver,
                        show_cut_guides: this.showCutGuides,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    this.showToast(data.message || 'تعذر حفظ الملصقات في الأرشيف', '⚠️');
                    return;
                }

                // Inject real MySQL archive codes + live QR scan URLs back into active items!
                if (this.queue.length > 0) {
                    this.queue = data.items.map((it, idx) => ({ ...it, _uid: Date.now() + idx }));
                } else if (data.items[0]) {
                    Object.assign(this.form, data.items[0]);
                }

                this.lastSavedBatchUrl = data.pdf_url;
                await this.renderWorkspacePreview();
                await this.renderPrintModalHtml();
                this.showToast(data.message, '💾');

                if (action === 'pdf' && data.pdf_url) {
                    window.open(`${data.pdf_url}?margin_mm=${this.printMarginMm}&ink_saver=${this.inkSaver ? 1 : 0}&show_cut_guides=${this.showCutGuides ? 1 : 0}`, '_blank');
                } else if (action === 'print') {
                    setTimeout(() => window.print(), 250);
                }
            } catch (e) {
                this.showToast('تعذر الاتصال بقاعدة البيانات', '⚠️');
            } finally {
                this.committing = false;
            }
        },

        quickPrintWithoutSaving() {
            this.renderPrintModalHtml().then(() => {
                setTimeout(() => window.print(), 150);
            });
        },

        exportTempPdf() {
            const activeItems = this.queue.length > 0 ? this.queue : [this.form];
            const form = this.$refs.tempPdfForm;
            form.querySelector('input[name="items_json"]').value = JSON.stringify(activeItems);
            form.querySelector('input[name="margin_mm"]').value = this.printMarginMm;
            form.querySelector('input[name="ink_saver"]').value = this.inkSaver ? '1' : '0';
            form.querySelector('input[name="show_cut_guides"]').value = this.showCutGuides ? '1' : '0';
            form.submit();
        },
    };
}
