<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بطاقة علبة الأرشيف • {{ $archive->archive_code }}</title>
    <script>
        (function () {
            const saved = localStorage.getItem('ckt_theme');
            if (saved === 'dark') document.documentElement.classList.add('dark');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 dark:bg-slate-950 text-slate-800 dark:text-slate-100 min-h-screen py-6 px-4">
    <div class="max-w-xl mx-auto bg-white dark:bg-slate-900 rounded-3xl shadow-elevated border border-slate-200 dark:border-slate-800 overflow-hidden">
        <div class="bg-gradient-to-l from-slate-900 to-emerald-950 text-white p-5 border-b-4 border-emerald-500">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="admin-header-font text-xs text-emerald-300">جماعة قصبة تادلة • بطاقة التحقق عبر QR</p>
                    <h1 class="text-lg font-extrabold mt-0.5">{{ $archive->title_ar }}</h1>
                    @if($archive->title_fr)
                        <p class="text-xs text-slate-300 mt-0.5" dir="ltr">{{ $archive->title_fr }}</p>
                    @endif
                </div>
                <div class="bg-white p-1.5 rounded-xl shrink-0">{!! $qrSvg !!}</div>
            </div>
            <div class="flex flex-wrap items-center gap-2 mt-3 text-[11px]">
                <span class="bg-emerald-600 text-white font-mono font-bold px-2.5 py-0.5 rounded-md">{{ $archive->archive_code }}</span>
                @if($archive->cote_archive)
                    <span class="bg-white/10 text-slate-200 font-bold px-2.5 py-0.5 rounded-md border border-white/15">Cote: {{ $archive->cote_archive }}</span>
                @endif
                <span class="px-2.5 py-0.5 rounded-md font-bold {{ $archive->status === 'lent' ? 'bg-amber-400 text-slate-950' : 'bg-white/15 text-white' }}">
                    {{ $archive->statusLabelAr() }}
                </span>
            </div>
        </div>

        <div class="p-5 space-y-4 text-sm">
            <div class="bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 rounded-2xl p-4">
                <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400 mb-1">الموقع الفعلي بالتخزين</p>
                <p class="text-base font-extrabold text-emerald-950 dark:text-emerald-100">{{ $archive->location_summary }}</p>
                <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-1">{{ $archive->department?->name_ar }} • {{ $archive->box_label }} • برسم سنة {{ $archive->year }}</p>
            </div>

            @if($archive->activeMovement)
                <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 rounded-2xl p-4 text-xs">
                    <p class="font-extrabold text-amber-900 dark:text-amber-300">هذه العلبة معارة حالياً</p>
                    <p class="text-amber-800 dark:text-amber-200 mt-1">المستعير: <strong>{{ $archive->activeMovement->borrower_name }}</strong> ({{ $archive->activeMovement->borrower_service }})</p>
                    <p class="text-amber-700 dark:text-amber-300 mt-0.5">تاريخ الإرجاع المرتقب: {{ $archive->activeMovement->due_at?->format('Y-m-d') ?? 'غير محدد' }}</p>
                </div>
            @endif

            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl p-3">
                    <span class="text-slate-500 dark:text-slate-400 font-bold block">مدة الحفظ (DUA)</span>
                    <span class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $archive->retention_years }} سنة (إلى {{ $archive->retention_until_year }})</span>
                </div>
                <div class="bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 rounded-xl p-3">
                    <span class="text-slate-500 dark:text-slate-400 font-bold block">المآل النهائي (69.99)</span>
                    <span class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $archive->dispositionLabelAr() }}</span>
                </div>
            </div>

            @if($archive->entries->count() > 0)
                <div>
                    <h2 class="text-xs font-extrabold text-slate-700 dark:text-slate-300 mb-2">الفهرس الاسمي / محتويات العلبة ({{ $archive->entries->count() }})</h2>
                    <div class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-2xl overflow-hidden text-xs">
                        @foreach($archive->entries as $idx => $entry)
                            <div class="p-3 bg-white dark:bg-slate-900 flex items-center justify-between gap-2">
                                <div>
                                    <span class="font-bold text-slate-900 dark:text-white">{{ $idx + 1 }}. {{ $entry->full_name }}</span>
                                    @if($entry->grade_or_subject)
                                        <span class="text-slate-500 dark:text-slate-400 block text-[11px]">{{ $entry->grade_or_subject }}</span>
                                    @endif
                                </div>
                                <div class="text-left shrink-0">
                                    @if($entry->reference_no)
                                        <span class="font-mono text-[11px] bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 px-2 py-0.5 rounded font-bold">{{ $entry->reference_no }}</span>
                                    @endif
                                    @if($entry->entry_date)
                                        <span class="block text-[10px] text-slate-400 mt-0.5">{{ $entry->entry_date }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif($archive->details)
                <div class="bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 text-xs leading-relaxed">
                    <p class="font-bold text-slate-700 dark:text-slate-300 mb-1">محتويات الملف:</p>
                    <p class="whitespace-pre-line">{{ $archive->details }}</p>
                </div>
            @endif

            @auth
                <div class="pt-2 flex gap-2">
                    <a href="{{ route('archives.show', $archive) }}" class="flex-1 bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white text-center font-bold py-2.5 rounded-xl text-xs transition">
                        فتح البطاقة الكاملة في النظام
                    </a>
                    <a href="{{ route('archives.pdf', $archive) }}" target="_blank" class="pro-btn-primary px-4 py-2.5 text-xs">
                        طباعة PDF
                    </a>
                </div>
            @endauth
        </div>
    </div>
</body>
</html>
