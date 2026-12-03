@extends('layouts.app')

@section('title', 'دليل تنظيم أرشيف المكتب • ' . ($activeDepartment?->name_ar ?? 'جماعة قصبة تادلة'))

@section('content')
@php
    $colorHexMap = [
        'emerald' => '#047857',
        'blue' => '#1e40af',
        'red' => '#991b1b',
        'amber' => '#b45309',
        'teal' => '#0f766e',
        'purple' => '#6b21a8',
        'slate' => '#334155',
        'black' => '#171717',
    ];
    $deptHex = $colorHexMap[$activeDepartment?->default_color ?? 'emerald'] ?? '#047857';
    $deptNameAr = $activeDepartment?->name_ar ?? 'مصلحة الموارد البشرية';
    $deptCode = $activeDepartment?->code ?? 'RH';
    $auditKey = 'ckt_office_audit_' . ($activeDepartment?->id ?? 0);
@endphp

<div x-data="{
        activeZone: 'active_cabinet',
        zones: {
            desk: {
                title: '1. طاولة العمل اليومية — نظام الصواني الثلاث (3-Tray Desk)',
                subtitle: 'تجنب تكدس الأوراق فوق المكتب وضمان عدم ضياع أي وثيقة جارية',
                rules: [
                    'الصينية 1 (وارد / للمعالجة): الوثائق الجديدة التي وصلت اليوم ولم تُعالج بعد.',
                    'الصينية 2 (قيد الإنجاز / في انتظار التوقيع): ملفات جارية تنتظر تأشيرة أو وثيقة تكميلية.',
                    'الصينية 3 (جاهز للترتيب بالخزانة): الملفات المكتملة التي تُفرز كل يوم جمعة داخل الكرونو أو العلبة.',
                    'القاعدة الذهبية: لا تُترك أي ورقة مبعثرة فوق المكتب نهاية الأسبوع دون إدراجها في ملفها.'
                ]
            },
            active_cabinet: {
                title: '2. خزانة الملفات النشطة (كرونو السنة الجارية — متناول اليد)',
                subtitle: 'مباشرة خلف أو بجانب مكتب الموظف للوصول إلى أي ملف في أقل من 30 ثانية',
                rules: [
                    'توضع فيها ملفات السنة الجارية (أو الملفات الفردية المتداولة يومياً) في مستوى النظر واليد (الرف 2 و 3).',
                    'يُخصص لون كعب واضح لكل نوع ملف داخل المصلحة (مثلاً: أخضر للكفاءة، أزرق للترقية في الرتبة، أحمر للتقاعد).',
                    'يُرتب كل كرونو أو علبة بترقيم متسلسل من اليمين إلى اليسار مع ملصق QR في الكعب.',
                    'عند أخذ ملف من طرف زميل أو رئيس المصلحة، يُسجّل فوراً في صفحة الإعارات وتُوضع ورقة بديلة (Fantôme) مكانه.'
                ]
            },
            office_archive: {
                title: '3. خزانة أرشيف المكتب (السنوات السابقة 2 إلى 5 سنوات)',
                subtitle: 'ملفات مغلقة لكن لا يزال المكتب يحتاج للرجوع إليها من حين لآخر',
                rules: [
                    'عند بداية كل سنة جديدة، تُنقل ملفات السنة المنتهية من كرونو المكتب إلى علب أرشيف قياسية موحدة.',
                    'يُكتب على كعب العلبة العنوان، السنة، لائحة الأسماء أو المحتويات، والموقع (المكتب ← الخزانة ← الرف).',
                    'تُرتب العلب ثقيلة الوزن في الرفوف السفلية والخفيفة في الرفوف العلوية مع ترك 15% فراغ لسهولة السحب.',
                    'فهرسة الأسماء داخل النظام تجعلك تجد أي ملف سابق خلال ثانية واحدة بالبحث دون فتح العلب.'
                ]
            },
            transfer_box: {
                title: '4. صندوق التحويل السنوي (تخفيف الضغط على المكتب)',
                subtitle: 'لمنع امتلاء خزائن المكتب بالملفات القديمة غير المستعملة يومياً',
                rules: [
                    'مرة واحدة في السنة، تُجمع العلب التي تجاوزت حاجة العمل اليومي داخل المكتب (غالباً أكثر من 3–5 سنوات).',
                    'تُفصل الملفات ذات الحفظ الدائم عن الملفات القابلة للإتلاف القانوني بعد انتهاء مدة DUA.',
                    'يُصدر جدول جرد تلقائي من صفحة (سجل الأرشيف ← تصدير Excel) كمحضر تسليم للأرشيف المركزي للجماعة.',
                    'بهذا يبقى المكتب منظماً ومتسعاً للملفات الجديدة كل سنة دون فوضى.'
                ]
            }
        },
        placard: {
            room: 'مكتب {{ $deptNameAr }}',
            cabinet: 'خزانة 01',
            department: '{{ $deptNameAr }}',
            code: '{{ $deptCode }}',
            years: '{{ date('Y') - 2 }} — {{ date('Y') }}',
            shelves: 'رف 01 ← رف 05',
            color: '{{ $deptHex }}'
        },
        printPlacardMode: false,
        checklist: [
            { id: 'o1', text: 'تخصيص 3 صواني واضحة فوق المكتب (وارد / قيد المعالجة / للترتيب) ومنع تكدس الأوراق.', done: false },
            { id: 'o2', text: 'وضع كرونو وملفات السنة الجارية في الرفوف الوسطى (مستوى النظر واليد) قرب طاولة العمل.', done: false },
            { id: 'o3', text: 'توحيد ألوان الملصقات داخل المكتب حسب نوع الموضوع (لتمييز كل فئة بنظرة واحدة).', done: false },
            { id: 'o4', text: 'ترقيم جميع خزائن وأدراج المكتب (خزانة 01، 02...) ورفوفها (رف 01 ← 05) بلافتات واضحة.', done: false },
            { id: 'o5', text: 'إلصاق ملصق قياسي برمز QR على كعب كل كرونو وعلبة وتسجيل موقعه الدقيق في النظام.', done: false },
            { id: 'o6', text: 'إزالة الدبابيس المعدنية والنسخ المكررة قبل إدراج الملفات داخل علب الأرشيف وترك 15% فراغاً.', done: false },
            { id: 'o7', text: 'تخصيص 15 دقيقة كل يوم جمعة لترتيب الملفات المكتملة في خزانتها وتحديث الفهرس الرقمي.', done: false },
            { id: 'o8', text: 'تسجيل كل ملف مُعار لزميل أو مصلحة أخرى في سجل الإعارات مع وضع بطاقة بديلة (Fantôme) مكانه.', done: false },
            { id: 'o9', text: 'إجراء جرد سنوي وتصدير لائحة Excel لتحويل العلب القديمة خارج المكتب وإفساح المجال للسنة الجديدة.', done: false }
        ],
        init() {
            try {
                const saved = JSON.parse(localStorage.getItem('{{ $auditKey }}') || '{}');
                this.checklist.forEach(item => {
                    if (saved[item.id] !== undefined) item.done = !!saved[item.id];
                });
            } catch (e) {}
        },
        saveChecklist() {
            const state = {};
            this.checklist.forEach(i => state[i.id] = i.done);
            localStorage.setItem('{{ $auditKey }}', JSON.stringify(state));
        },
        get readinessPct() {
            const done = this.checklist.filter(i => i.done).length;
            return Math.round((done / this.checklist.length) * 100);
        },
        printCabinetPlacard() {
            this.printPlacardMode = true;
            this.$nextTick(() => {
                window.print();
                setTimeout(() => { this.printPlacardMode = false; }, 300);
            });
        }
    }"
    class="space-y-6">

    <!-- Executive Office Guide Hero -->
    <div class="no-print relative overflow-hidden rounded-3xl bg-gradient-to-l from-slate-900 via-slate-900 to-emerald-950 text-white p-6 sm:p-7 shadow-elevated border border-slate-800">
        <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 text-[11px] font-bold text-emerald-300 bg-emerald-500/15 border border-emerald-400/25 px-3 py-1 rounded-full mb-2.5">
                    <span>دليل المكلف بالمكتب • {{ $deptNameAr }} ({{ $deptCode }})</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold">دليل تنظيم الأرشيف داخل المكتب — قاعدة الوصول في 30 ثانية</h2>
                <p class="text-xs sm:text-sm text-slate-300 mt-1.5 leading-relaxed">
                    دليل عملي مخصص لموظفي <strong>{{ $deptNameAr }}</strong> لتنظيم الملفات الجارية، الكرونو، وخزائن المكتب بطريقة ذكية وسهلة تتيح استخراج أي وثيقة أو ملف موظف خلال ثوانٍ معدودة دون فوضى أو تكدس.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0 text-xs font-bold">
                @if(!$scopedDeptId && $departments->count() > 1)
                    <form method="GET" action="{{ route('guide.index') }}">
                        <select name="department_id" onchange="this.form.submit()" class="rounded-xl bg-white/10 text-white border border-white/20 px-3 py-2.5 text-xs font-bold outline-none focus:bg-slate-800">
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" class="text-slate-900" @selected($activeDepartment?->id === $d->id)>{{ $d->name_ar }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <a href="#cabinet-placard" class="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2.5 rounded-xl shadow transition">طباعة لافتة خزانة المكتب</a>
                <a href="#office-audit" class="bg-white/10 hover:bg-white/20 text-white border border-white/15 px-4 py-2.5 rounded-xl transition">تقييم تنظيم مكتبك</a>
            </div>
        </div>
    </div>

    <!-- Golden Office Filing Principles Strip -->
    <div class="no-print grid grid-cols-2 lg:grid-cols-4 gap-3.5">
        <div class="pro-card p-4">
            <p class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">القاعدة الذهبية 01</p>
            <p class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">قاعدة الـ 30 ثانية</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">أي ملف داخل مكتبك يجب أن تصل إليه في أقل من 30 ثانية عبر البحث الرقمي + كود الخزانة والرف.</p>
        </div>
        <div class="pro-card p-4">
            <p class="text-[11px] font-bold text-blue-600 dark:text-blue-400">القاعدة الذهبية 02</p>
            <p class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">الأقرب ليدك هو الأحدث</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">كرونو السنة الجارية في مستوى النظر واليد (رف 2 و 3)، والسنوات السابقة في الرفوف السفلية والعليا.</p>
        </div>
        <div class="pro-card p-4">
            <p class="text-[11px] font-bold text-amber-600 dark:text-amber-400">القاعدة الذهبية 03</p>
            <p class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">لون لكل موضوع داخل المكتب</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">لا تعتمد على الذاكرة: اللون على كعب الكرونو والعلبة يكشف فوراً صنف الملف ومكانه الصحيح.</p>
        </div>
        <div class="pro-card p-4">
            <p class="text-[11px] font-bold text-purple-600 dark:text-purple-400">القاعدة الذهبية 04</p>
            <p class="text-sm font-extrabold text-slate-900 dark:text-white mt-1">روتين الجمعة (15 دقيقة)</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">خصص ربع ساعة نهاية كل أسبوع لترتيب الأوراق المكتملة وتحديث الفهرس حتى لا تتراكم أبداً.</p>
        </div>
    </div>

    <!-- 1. Interactive 4-Zone Office Layout Map -->
    <div class="no-print pro-card p-5 space-y-4">
        <div>
            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                <span class="w-1.5 h-5 bg-emerald-600 rounded-full"></span>
                <span>مخطط توزيع الملفات داخل مكتب المصلحة (4 مناطق عملية)</span>
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">انقر على كل منطقة لمعرفة كيف توزع ملفاتك اليومية والسابقة داخل المكتب بشكل مريح ومنظم.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- Visual Office Layout -->
            <div class="lg:col-span-7 bg-slate-100 dark:bg-slate-950 border-2 border-slate-300 dark:border-slate-700 rounded-2xl p-4">
                <div class="text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-3 flex items-center justify-between">
                    <span>تصور عملي لمكتب {{ $deptNameAr }}</span>
                    <span class="bg-slate-900 text-white px-2.5 py-0.5 rounded-md">باب المكتب ↓</span>
                </div>

                <div class="grid grid-cols-12 gap-2.5 text-xs font-extrabold">
                    <!-- Desk Area -->
                    <button type="button" @click="activeZone='desk'"
                        :class="activeZone==='desk' ? 'ring-2 ring-blue-500 bg-blue-600 text-white shadow-md' : 'bg-blue-50 dark:bg-blue-950/50 text-blue-900 dark:text-blue-200 border border-blue-200 dark:border-blue-800 hover:bg-blue-100 dark:hover:bg-blue-900/50'"
                        class="col-span-12 sm:col-span-6 p-4 rounded-xl text-right transition flex flex-col justify-between min-h-[110px]">
                        <span class="text-[10px] opacity-80">المستوى 01 — يومي</span>
                        <span>طاولة العمل (نظام الصواني الثلاث)</span>
                        <div class="flex gap-1 mt-2 text-[9px] font-bold">
                            <span class="flex-1 text-center py-1 rounded bg-black/10">وارد</span>
                            <span class="flex-1 text-center py-1 rounded bg-black/10">قيد العمل</span>
                            <span class="flex-1 text-center py-1 rounded bg-black/10">للترتيب</span>
                        </div>
                    </button>

                    <!-- Active Office Cabinet (Right behind/next to desk) -->
                    <button type="button" @click="activeZone='active_cabinet'"
                        :class="activeZone==='active_cabinet' ? 'ring-2 ring-emerald-500 bg-emerald-600 text-white shadow-md' : 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-900 dark:text-emerald-200 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/50'"
                        class="col-span-12 sm:col-span-6 p-4 rounded-xl text-right transition flex flex-col justify-between min-h-[110px]">
                        <span class="text-[10px] opacity-80">المستوى 02 — متناول اليد ⭐</span>
                        <span>خزانة الملفات النشطة (السنة الجارية)</span>
                        <span class="text-[10px] font-semibold opacity-80 mt-1">كرونو السنة + الملفات المتكررة (وصول &lt; 30 ثانية)</span>
                    </button>

                    <!-- Office Archive Cabinet (2-5 years) -->
                    <button type="button" @click="activeZone='office_archive'"
                        :class="activeZone==='office_archive' ? 'ring-2 ring-amber-500 bg-amber-600 text-white shadow-md' : 'bg-amber-50 dark:bg-amber-950/50 text-amber-900 dark:text-amber-200 border border-amber-200 dark:border-amber-800 hover:bg-amber-100 dark:hover:bg-amber-900/50'"
                        class="col-span-12 sm:col-span-7 p-4 rounded-xl text-right transition flex flex-col justify-between min-h-[110px]">
                        <span class="text-[10px] opacity-80">المستوى 03 — رجوع متوسط</span>
                        <span>خزانة أرشيف المكتب (السنوات السابقة)</span>
                        <span class="text-[10px] font-semibold opacity-80 mt-1">علب أرشيف قياسية ملونة حسب الموضوع ومزودة برمز QR</span>
                    </button>

                    <!-- Annual Transfer Box -->
                    <button type="button" @click="activeZone='transfer_box'"
                        :class="activeZone==='transfer_box' ? 'ring-2 ring-purple-500 bg-purple-700 text-white shadow-md' : 'bg-purple-50 dark:bg-purple-950/50 text-purple-900 dark:text-purple-200 border border-purple-200 dark:border-purple-800 hover:bg-purple-100 dark:hover:bg-purple-900/50'"
                        class="col-span-12 sm:col-span-5 p-4 rounded-xl text-right transition flex flex-col justify-between min-h-[110px]">
                        <span class="text-[10px] opacity-80">المستوى 04 — سنوي</span>
                        <span>ركن التحويل السنوي</span>
                        <span class="text-[10px] font-semibold opacity-80 mt-1">علب قديمة جاهزة للتسليم لتفريغ خزائن المكتب</span>
                    </button>
                </div>
            </div>

            <!-- Active Zone Actionable Instructions -->
            <div class="lg:col-span-5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-2xl p-5 flex flex-col justify-between">
                <div>
                    <span class="inline-block text-[10px] font-extrabold text-emerald-700 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-500/15 px-2.5 py-0.5 rounded-full mb-2">إرشادات التنظيم العملي</span>
                    <h4 class="text-base font-extrabold text-slate-900 dark:text-white" x-text="zones[activeZone].title"></h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1" x-text="zones[activeZone].subtitle"></p>

                    <ul class="mt-4 space-y-2.5 text-xs text-slate-700 dark:text-slate-200">
                        <template x-for="(rule, i) in zones[activeZone].rules" :key="i">
                            <li class="flex items-start gap-2.5">
                                <span class="w-5 h-5 rounded-full bg-emerald-600/15 text-emerald-700 dark:text-emerald-400 font-extrabold text-[10px] flex items-center justify-center shrink-0 mt-0.5" x-text="i + 1"></span>
                                <span class="leading-relaxed" x-text="rule"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="mt-5 pt-3 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between text-[11px] font-bold">
                    <span class="text-slate-500 dark:text-slate-400">كل علبة منظمة تُسجّل في النظام بملصق QR</span>
                    <a href="{{ route('designer.index') }}" class="text-emerald-600 dark:text-emerald-400 hover:underline">افتح المصمم ←</a>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Office Armoire Ergonomics + Printable Cabinet Placard -->
    <div id="cabinet-placard" class="grid grid-cols-1 lg:grid-cols-12 gap-6 print:block">
        <!-- Office Armoire Elevation -->
        <div class="no-print lg:col-span-6 pro-card p-5 space-y-4">
            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                <span class="w-1.5 h-5 bg-blue-600 rounded-full"></span>
                <span>كيف ترتب خزانة مكتبك؟ (نظام العنونة والوصول السريع)</span>
            </h3>

            <!-- Office Addressing Chain -->
            <div class="flex flex-wrap items-center justify-center gap-2 bg-slate-50 dark:bg-slate-800/70 p-3 rounded-2xl border border-slate-200 dark:border-slate-700 text-xs font-extrabold">
                <span class="px-3 py-1.5 rounded-lg bg-slate-900 text-white">مكتب {{ $deptCode }}</span>
                <span class="text-slate-400">←</span>
                <span class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white">خزانة 01</span>
                <span class="text-slate-400">←</span>
                <span class="px-3 py-1.5 rounded-lg bg-blue-600 text-white">رف 02</span>
                <span class="text-slate-400">←</span>
                <span class="px-3 py-1.5 rounded-lg bg-amber-600 text-white">كرونو / علبة 03</span>
            </div>

            <!-- Visual 5-Shelf Office Cabinet -->
            <div class="border-2 border-slate-700 dark:border-slate-600 rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-950 p-3 space-y-2">
                <div class="flex items-center justify-between text-[11px] font-extrabold text-slate-700 dark:text-slate-300 px-1">
                    <span>خزانة مكتبية قياسية (5 رفوف)</span>
                    <span class="text-emerald-700 dark:text-emerald-400">الترتيب: يمين ← يسار • الأحدث أولاً</span>
                </div>

                @foreach([
                    ['num' => 'رف 01 (الأعلى)', 'note' => 'مستلزمات مكتبية أو علب خفيفة نادرة الاستعمال', 'color' => 'bg-slate-500', 'tag' => 'خفيف'],
                    ['num' => 'رف 02 (مستوى النظر ⭐)', 'note' => 'كرونو السنة الجارية (' . date('Y') . ') — الاستعمال اليومي', 'color' => 'bg-emerald-600', 'tag' => 'يومي'],
                    ['num' => 'رف 03 (مستوى اليد ⭐)', 'note' => 'الملفات النشطة المتكررة واللوائح المرجعية', 'color' => 'bg-blue-600', 'tag' => 'نشط'],
                    ['num' => 'رف 04 (الوسط السفلي)', 'note' => 'علب أرشيف السنتين السابقتين (' . (date('Y') - 1) . ' / ' . (date('Y') - 2) . ')', 'color' => 'bg-amber-600', 'tag' => 'وسيط'],
                    ['num' => 'رف 05 (السفلي)', 'note' => 'السجلات الثقيلة + علب جاهزة للتحويل السنوي', 'color' => 'bg-purple-700', 'tag' => 'ثقيل'],
                ] as $shelf)
                    <div class="bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 rounded-xl p-2 flex items-center justify-between gap-2.5">
                        <div class="w-44 shrink-0">
                            <span class="text-[11px] font-extrabold text-slate-900 dark:text-white block">{{ $shelf['num'] }}</span>
                            <span class="text-[9.5px] text-slate-500 dark:text-slate-400 block leading-tight">{{ $shelf['note'] }}</span>
                        </div>
                        <div class="flex-1 grid grid-cols-5 gap-1.5">
                            @for($b = 1; $b <= 4; $b++)
                                <div class="h-8 rounded-md {{ $shelf['color'] }} text-white text-[10px] font-mono font-extrabold flex items-center justify-center shadow-2xs">
                                    0{{ $b }}
                                </div>
                            @endfor
                            <div class="h-8 rounded-md border border-dashed border-slate-300 dark:border-slate-600 text-[9px] font-bold text-slate-400 flex items-center justify-center">
                                {{ $shelf['tag'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Printable Office Cabinet Placard -->
        <div class="lg:col-span-6 pro-card p-5 space-y-4 print:border-0 print:shadow-none print:p-8 print:bg-white">
            <div class="no-print flex items-center justify-between gap-2">
                <div>
                    <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-amber-500 rounded-full"></span>
                        <span>لافتة واجهة خزانة المكتب للطباعة (A4)</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">ألصقها على باب أو جانب كل خزانة داخل مكتبك لمعرفة محتواها دون فتحها.</p>
                </div>
                <button type="button" @click="printCabinetPlacard()" class="pro-btn-primary px-3.5 py-2 text-xs shrink-0">
                    طباعة اللافتة (A4)
                </button>
            </div>

            <div class="no-print grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                <div>
                    <label class="pro-label">اسم المكتب</label>
                    <input type="text" x-model="placard.room" class="pro-input py-1.5">
                </div>
                <div>
                    <label class="pro-label">رقم الخزانة / الدرج</label>
                    <input type="text" x-model="placard.cabinet" class="pro-input py-1.5">
                </div>
                <div>
                    <label class="pro-label">نطاق الرفوف</label>
                    <input type="text" x-model="placard.shelves" class="pro-input py-1.5">
                </div>
                <div>
                    <label class="pro-label">المصلحة</label>
                    <input type="text" x-model="placard.department" class="pro-input py-1.5">
                </div>
                <div>
                    <label class="pro-label">السنوات</label>
                    <input type="text" x-model="placard.years" class="pro-input py-1.5 text-center">
                </div>
                <div>
                    <label class="pro-label">اللون والرمز</label>
                    <div class="flex items-center gap-2">
                        <input type="color" x-model="placard.color" class="w-9 h-8 rounded border border-slate-300 cursor-pointer bg-transparent">
                        <input type="text" x-model="placard.code" class="pro-input py-1.5 text-center font-mono" dir="ltr">
                    </div>
                </div>
            </div>

            <!-- Live White Paper Placard -->
            <div :class="printPlacardMode ? 'print-only-root' : ''">
                <div class="paper-surface moroccan-frame rounded-xl p-6 text-center shadow-md" :style="`border-color: ${placard.color}`">
                    <p class="admin-header-font text-xs font-bold text-slate-700">المملكة المغربية • وزارة الداخلية • عمالة إقليم بني ملال • جماعة قصبة تادلة</p>
                    <div class="mt-3 py-2 px-4 text-white font-extrabold text-sm rounded-lg" :style="`background: ${placard.color}`" x-text="placard.department"></div>

                    <div class="my-5 py-4 border-y-2 border-dashed border-slate-300">
                        <p class="text-xs font-bold text-slate-500" x-text="placard.room"></p>
                        <p class="text-4xl sm:text-5xl font-extrabold text-slate-950 tracking-tight my-1" x-text="placard.cabinet"></p>
                        <p class="text-sm font-extrabold mt-1" :style="`color: ${placard.color}`" x-text="placard.shelves"></p>
                    </div>

                    <div class="flex items-center justify-between text-xs font-extrabold text-slate-800">
                        <span class="bg-slate-900 text-white px-3 py-1 rounded-md font-mono" dir="ltr" x-text="`SERVICE: ${placard.code}`"></span>
                        <span class="px-3 py-1 rounded-md border-2" :style="`border-color:${placard.color}; color:${placard.color}`" x-text="`السنوات: ${placard.years}`"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Live Cabinets & Shelves Map of THIS Department's Office (From MySQL) -->
    <div class="no-print pro-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <span class="w-1.5 h-5 bg-teal-600 rounded-full"></span>
                    <span>خريطة خزائن ورفوف {{ $deptNameAr }} الحالية (مباشرة من قاعدة البيانات)</span>
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">تعرض لك أماكن تخزين ملفات وعلب مصلحتك فقط لتعرف فوراً محتوى كل خزانة.</p>
            </div>
            <a href="{{ route('archives.index', $activeDepartment ? ['department_id' => $activeDepartment->id] : []) }}" class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:underline">عرض كل ملفات المصلحة ←</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($officeMap as $officeName => $info)
                <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="font-extrabold text-slate-900 dark:text-white text-sm">{{ $officeName }}</h4>
                        <span class="text-xs font-extrabold px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300">
                            {{ $info['total'] }} علبة/ملف
                        </span>
                    </div>
                    <div class="space-y-2">
                        @foreach($info['cabinets'] as $cabName => $cab)
                            <a href="{{ route('archives.index', ['cabinet' => $cabName]) }}"
                               class="block bg-white dark:bg-slate-900 hover:border-emerald-400 rounded-xl border border-slate-200 dark:border-slate-700/80 p-3 transition text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-extrabold text-slate-900 dark:text-white">{{ $cabName }}</span>
                                    <span class="font-extrabold text-emerald-700 dark:text-emerald-400">{{ $cab['count'] }} علب</span>
                                </div>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">
                                    الرفوف: {{ $cab['shelves']->implode('، ') ?: 'غير محددة' }}
                                </p>
                                @if($cab['titles']->count() > 0)
                                    <p class="text-[10px] text-slate-600 dark:text-slate-300 mt-1 truncate">
                                        أمثلة: {{ $cab['titles']->implode(' • ') }}
                                    </p>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="col-span-full text-center py-8 bg-slate-50 dark:bg-slate-800/40 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 text-xs text-slate-500">
                    لا توجد علب مسجلة بعد في خزائن {{ $deptNameAr }}.
                    <a href="{{ route('designer.index') }}" class="text-emerald-600 dark:text-emerald-400 font-bold underline mr-1">ابدأ بتسجيل وطباعة أول ملصق الآن</a>
                </div>
            @endforelse
        </div>
    </div>

    <!-- 4. In-Office Subject Color Coding + Self-Audit Checklist -->
    <div id="office-audit" class="no-print grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Color Coding by Subject INSIDE This Department -->
        <div class="lg:col-span-6 pro-card p-5 space-y-3.5">
            <div class="flex items-center justify-between">
                <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <span class="w-1.5 h-5 bg-emerald-600 rounded-full"></span>
                    <span>دليل الألوان والترتيب حسب نوع الملف داخل {{ $deptNameAr }}</span>
                </h3>
                <a href="{{ route('templates.index') }}" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline">تخصيص</a>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">اعتمد هذه الألوان على كعوب الكرونو وعلب الأرشيف داخل مكتبك للتمييز الفوري بين أصناف الملفات:</p>

            <div class="space-y-2 text-xs">
                @forelse($topicColorGuide as $topic)
                    @php
                        $hex = $colorHexMap[$topic['color']] ?? '#047857';
                        $fmtAr = match($topic['format']) {
                            'spine-narrow' => 'كرونو ضيق',
                            'cover-a5' => 'واجهة ملف A5',
                            'cover-full' => 'واجهة A4',
                            default => 'علبة أرشيف عريضة',
                        };
                        $dispAr = match($topic['final_disposition']) {
                            'elimination' => 'إتلاف بعد DUA',
                            'tri' => 'فرز وانتقاء',
                            default => 'حفظ دائم',
                        };
                    @endphp
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-5 h-5 rounded-lg shrink-0 shadow-sm" style="background: {{ $hex }}"></span>
                            <div class="min-w-0">
                                <span class="font-extrabold text-slate-900 dark:text-white block truncate">{{ $topic['name_ar'] }}</span>
                                <span class="text-[10px] text-slate-500 dark:text-slate-400">{{ $fmtAr }} • حفظ {{ $topic['retention_years'] }} سنة ({{ $dispAr }})</span>
                            </div>
                        </div>
                        <span class="font-mono font-bold text-[10px] px-2.5 py-1 rounded-md text-white shrink-0" style="background: {{ $hex }}">{{ $topic['code'] }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-6">لا توجد نماذج مضافة بعد لهذه المصلحة.</p>
                @endforelse
            </div>
        </div>

        <!-- 9-Point Office Readiness Checklist -->
        <div class="lg:col-span-6 pro-card p-5 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-purple-600 rounded-full"></span>
                        <span>قائمة تدقيق تنظيم مكتبك (روتين الوصول السريع)</span>
                    </h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">تُحفظ علاماتك تلقائياً لمساعدتك على تحويل مكتبك إلى مكتب منظم 100%.</p>
                </div>
                <span class="text-xs sm:text-sm font-extrabold px-3 py-1 rounded-full shrink-0"
                      :class="readinessPct >= 80 ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300' : (readinessPct >= 50 ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300')"
                      x-text="`${readinessPct}% منظم`"></span>
            </div>

            <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-l from-emerald-500 to-teal-600 transition-all duration-300" :style="`width: ${readinessPct}%`"></div>
            </div>

            <div class="space-y-2 text-xs">
                <template x-for="item in checklist" :key="item.id">
                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition"
                           :class="item.done ? 'bg-emerald-50/70 dark:bg-emerald-950/35 border-emerald-200 dark:border-emerald-800/70' : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:bg-slate-50 dark:hover:bg-slate-800/50'">
                        <input type="checkbox" x-model="item.done" @change="saveChecklist()" class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500">
                        <span :class="item.done ? 'line-through text-slate-400 dark:text-slate-500' : 'text-slate-700 dark:text-slate-200 font-semibold'" class="leading-relaxed" x-text="item.text"></span>
                    </label>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
