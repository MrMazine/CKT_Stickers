@extends('layouts.app')

@section('title', $archive->archive_code . ' • بطاقة علبة الأرشيف')

@section('content')
<div class="space-y-6">
    <!-- Top Header & Quick Actions -->
    <div class="pro-card p-5 flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="bg-white border border-slate-200 p-2 rounded-2xl shrink-0 text-center shadow-2xs">
                {!! $qrSvg !!}
                <a href="{{ $archive->scan_url }}" target="_blank" class="block text-[10px] font-bold text-emerald-700 hover:underline mt-1">معاينة QR ↗</a>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="bg-slate-900 dark:bg-slate-800 text-white font-mono font-bold px-2.5 py-0.5 rounded-lg border border-slate-700">{{ $archive->archive_code }}</span>
                    @if($archive->cote_archive)
                        <span class="bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 font-bold px-2.5 py-0.5 rounded-lg">Cote: {{ $archive->cote_archive }}</span>
                    @endif
                    <span class="px-2.5 py-0.5 rounded-full font-bold {{ $archive->status === 'lent' ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-900 dark:text-amber-300' : ($archive->status === 'destroyed' ? 'bg-red-100 dark:bg-red-500/20 text-red-900 dark:text-red-300' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-900 dark:text-emerald-300') }}">
                        {{ $archive->statusLabelAr() }}
                    </span>
                </div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $archive->title_ar }}</h2>
                @if($archive->title_fr)
                    <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 mt-0.5" dir="ltr">{{ $archive->title_fr }}</p>
                @endif
                <p class="text-xs text-slate-600 dark:text-slate-300 mt-2">
                    <strong>{{ $archive->department?->name_ar }}</strong> • {{ $archive->box_label }} • برسم سنة {{ $archive->year }} • عدد الطبعات: <strong>{{ $archive->print_count }}</strong>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
            <a href="{{ route('designer.index', ['box_id' => $archive->id]) }}" class="bg-slate-900 dark:bg-slate-800 hover:bg-slate-800 dark:hover:bg-slate-700 text-white px-3.5 py-2 rounded-xl border border-slate-700 transition">فتح في المصمم</a>
            <a href="{{ route('archives.pdf', $archive) }}" target="_blank" class="pro-btn-primary px-3.5 py-2">تحميل PDF</a>
            <a href="{{ route('archives.pdf', ['archive' => $archive, 'ink_saver' => 1]) }}" target="_blank" class="pro-btn-secondary px-3 py-2">PDF أبيض وأسود</a>
            <a href="{{ route('archives.edit', $archive) }}" class="bg-blue-50 dark:bg-blue-500/15 hover:bg-blue-100 dark:hover:bg-blue-500/25 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 px-3 py-2 rounded-xl transition">تعديل</a>
            @if(auth()->user()?->isArchivist())
                <form method="POST" action="{{ route('archives.destroy', $archive) }}" onsubmit="return confirm('هل أنت متأكد من حذف هذه العلبة؟');">
                    @csrf @method('DELETE')
                    <button type="submit" class="bg-red-50 dark:bg-red-950/60 hover:bg-red-100 dark:hover:bg-red-900/50 text-red-700 dark:text-red-400 border border-red-200 dark:border-red-900 px-3 py-2 rounded-xl transition">حذف</button>
                </form>
            @endif
        </div>
    </div>

    <!-- Metadata Summary -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-emerald-50/90 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/80 p-4">
            <p class="text-xs font-bold text-emerald-700 dark:text-emerald-400">الموقع الفعلي بالتخزين</p>
            <p class="text-lg font-extrabold text-emerald-950 dark:text-emerald-100 mt-1">{{ $archive->location_summary }}</p>
            <p class="text-[11px] text-emerald-700 dark:text-emerald-300 mt-1">المكتب: {{ $archive->room ?: '—' }} | الخزانة: {{ $archive->cabinet ?: '—' }} | الرف: {{ $archive->shelf ?: '—' }}</p>
        </div>
        <div class="pro-card p-4">
            <p class="text-xs font-bold text-slate-500 dark:text-slate-400">الحفظ القانوني (قانون 69.99)</p>
            <p class="text-lg font-extrabold text-slate-900 dark:text-white mt-1">DUA: {{ $archive->retention_years }} سنة (حتى {{ $archive->retention_until_year }})</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">المآل النهائي: <strong class="text-slate-800 dark:text-slate-200">{{ $archive->dispositionLabelAr() }}</strong> ({{ $archive->dispositionLabelFr() }})</p>
        </div>
        <div class="pro-card p-4">
            <p class="text-xs font-bold text-slate-500 dark:text-slate-400">إعدادات الملصق المحفوظة</p>
            <p class="text-lg font-extrabold text-slate-900 dark:text-white mt-1">{{ $archive->format }} • {{ strtoupper($archive->language_mode) }}</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">آخر طباعة: {{ $archive->last_printed_at?->format('Y-m-d H:i') ?? 'لم تُطبع بعد' }}</p>
        </div>
    </div>

    <!-- Entries + Borrowing -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 pro-card p-5 space-y-4">
            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                <span class="w-1.5 h-5 bg-emerald-600 rounded-full"></span>
                <span>الفهرس الاسمي ومحتويات العلبة ({{ $archive->entries->count() }})</span>
            </h3>

            @if($archive->details)
                <div class="bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 text-xs leading-relaxed whitespace-pre-line text-slate-700 dark:text-slate-200">{{ $archive->details }}</div>
            @endif

            <form method="POST" action="{{ route('archives.entries.store', $archive) }}" class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 space-y-2.5">
                @csrf
                <p class="text-xs font-bold text-slate-700 dark:text-slate-200">+ إضافة اسم موظف / متقاعد / ملف فرعي للفهرسة</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input type="text" name="full_name" required placeholder="الاسم الكامل أو موضوع الملف *" class="pro-input">
                    <input type="text" name="reference_no" placeholder="رقم التأجير PPR / CIN / مرجع" class="pro-input">
                    <input type="text" name="grade_or_subject" placeholder="الإطار / الدرجة / الملاحظة" class="pro-input">
                    <div class="flex gap-2">
                        <input type="text" name="entry_date" placeholder="التاريخ (31/12/2026)" class="pro-input">
                        <button type="submit" class="pro-btn-primary px-4 py-2 text-xs shrink-0">إضافة</button>
                    </div>
                </div>
            </form>

            <div class="divide-y divide-slate-100 dark:divide-slate-800 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden text-xs">
                @forelse($archive->entries as $idx => $entry)
                    <div class="p-3 bg-white dark:bg-slate-900 flex items-center justify-between gap-2 hover:bg-slate-50 dark:hover:bg-slate-800/50">
                        <div>
                            <p class="font-bold text-slate-900 dark:text-white">{{ $idx + 1 }}. {{ $entry->full_name }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $entry->grade_or_subject ?: '—' }}
                                @if($entry->reference_no) • <code class="font-bold text-slate-700 dark:text-slate-300">{{ $entry->reference_no }}</code> @endif
                                @if($entry->entry_date) • {{ $entry->entry_date }} @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('archives.entries.destroy', [$archive, $entry]) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/60 px-2.5 py-1 rounded-lg font-bold transition">حذف</button>
                        </form>
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-400">لا توجد عناصر مفهرسة بعد داخل هذه العلبة.</div>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-5 pro-card p-5 space-y-4">
            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                <span class="w-1.5 h-5 bg-amber-500 rounded-full"></span>
                <span>سجل الإعارة والتداول الإداري</span>
            </h3>

            @php $activeMv = $archive->movements->firstWhere('returned_at', null); @endphp
            @if($activeMv)
                <div class="bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 rounded-xl p-4 space-y-2 text-xs">
                    <p class="font-extrabold text-amber-950 dark:text-amber-200">العلبة معارة حالياً</p>
                    <p class="text-slate-700 dark:text-slate-200">المستعير: <strong>{{ $activeMv->borrower_name }}</strong> ({{ $activeMv->borrower_service }})</p>
                    <p class="text-slate-600 dark:text-slate-300">تاريخ الإعارة: {{ $activeMv->checked_out_at->format('Y-m-d H:i') }}</p>
                    <p class="{{ $activeMv->isOverdue() ? 'text-red-600 dark:text-red-400 font-extrabold' : 'text-amber-700 dark:text-amber-300 font-bold' }}">
                        تاريخ الإرجاع المرتقب: {{ $activeMv->due_at?->format('Y-m-d') ?? 'غير محدد' }}
                        @if($activeMv->isOverdue()) (متأخر!) @endif
                    </p>
                    <form method="POST" action="{{ route('movements.return', $activeMv) }}" class="pt-2 space-y-2">
                        @csrf
                        <input type="text" name="return_notes" placeholder="ملاحظة عند الإرجاع (اختياري)" class="pro-input">
                        <button type="submit" class="pro-btn-primary w-full py-2.5 text-xs">تسجيل إرجاع العلبة إلى الأرشيف</button>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('archives.checkout', $archive) }}" class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 space-y-2.5 text-xs">
                    @csrf
                    <p class="font-bold text-slate-800 dark:text-slate-200">تسجيل إعارة جديدة لهذه العلبة:</p>
                    <input type="text" name="borrower_name" required placeholder="اسم المستعير *" class="pro-input">
                    <input type="text" name="borrower_service" placeholder="المصلحة أو المكتب المستعير" class="pro-input">
                    <input type="text" name="purpose" placeholder="الغرض من الاطلاع / الإعارة" class="pro-input">
                    <div>
                        <label class="pro-label">تاريخ الإرجاع المرتقب</label>
                        <input type="date" name="due_at" value="{{ now()->addDays(7)->toDateString() }}" class="pro-input">
                    </div>
                    <button type="submit" class="w-full bg-amber-600 hover:bg-amber-500 text-white font-extrabold py-2.5 rounded-xl transition">تسجيل خروج / إعارة العلبة</button>
                </form>
            @endif

            <div class="space-y-2 text-xs">
                <p class="font-bold text-slate-500 dark:text-slate-400">السجل التاريخي للتداول:</p>
                @forelse($archive->movements as $mv)
                    <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-slate-900 dark:text-white">{{ $mv->borrower_name }}</span>
                            <span class="text-[10px] px-2 py-0.5 rounded-full font-bold {{ $mv->returned_at ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300' : 'bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300' }}">
                                {{ $mv->returned_at ? 'تم الإرجاع' : 'قيد الإعارة' }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5">{{ $mv->borrower_service }} • {{ $mv->purpose }}</p>
                        <p class="text-[10px] text-slate-400 mt-1">
                            خروج: {{ $mv->checked_out_at->format('Y-m-d') }}
                            @if($mv->returned_at) • رجوع: {{ $mv->returned_at->format('Y-m-d') }} @endif
                        </p>
                    </div>
                @empty
                    <p class="text-slate-400 text-center py-4">لم يسبق إعارة هذه العلبة.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
