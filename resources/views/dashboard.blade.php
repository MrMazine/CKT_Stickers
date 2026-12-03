@extends('layouts.app')

@section('title', 'لوحة القيادة • منصة الأرشيف الجماعي')

@section('content')
<div class="space-y-6">
    <!-- Hero Executive Search Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-l from-slate-900 via-slate-900 to-emerald-950 dark:from-slate-900 dark:via-slate-900 dark:to-emerald-950/90 text-white p-6 sm:p-7 shadow-elevated border border-slate-800">
        <div class="absolute -left-16 -top-16 w-64 h-64 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col xl:flex-row xl:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 text-[11px] font-bold text-emerald-300 bg-emerald-500/15 border border-emerald-400/25 px-3 py-1 rounded-full mb-2.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                    <span>{{ $activeDepartment ? "أرشيف {$activeDepartment->name_ar} ({$activeDepartment->code})" : 'جماعة قصبة تادلة • فضاء تدبير أرشيف المصالح والمكاتب' }}</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">
                    {{ $activeDepartment ? "البحث السريع في أرشيف {$activeDepartment->name_ar}" : 'البحث السريع في أرشيف المكتب والمصلحة' }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-300 mt-1">حدد موقع أي ملف أو علبة داخل المكتب (المكتب ← الخزانة ← الرف ← العلبة) خلال ثوانٍ عبر الاسم أو رقم التأجير أو الموضوع.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if(!$scopedDeptId && $departments->count() > 1)
                    <form method="GET" action="{{ route('dashboard') }}" class="flex items-center">
                        <select name="department_id" onchange="this.form.submit()" class="rounded-xl bg-white/10 text-white border border-white/20 px-3 py-2.5 text-xs font-bold outline-none focus:bg-slate-800">
                            <option value="" class="text-slate-900">كل المصالح (نظرة عامة)</option>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" class="text-slate-900" @selected($activeDepartment?->id === $d->id)>{{ $d->name_ar }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <a href="{{ route('designer.index') }}" class="bg-emerald-600 hover:bg-emerald-500 text-white font-bold px-4 py-2.5 rounded-xl shadow-md shadow-emerald-900/30 transition text-xs inline-flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>تصميم ملصقات جديدة</span>
                </a>
                <a href="{{ route('guide.index', $activeDepartment ? ['department_id' => $activeDepartment->id] : []) }}" class="bg-white/10 hover:bg-white/20 text-white font-bold px-4 py-2.5 rounded-xl border border-white/15 transition text-xs inline-flex items-center gap-2">
                    <svg class="w-4 h-4 text-emerald-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    <span>دليل تنظيم المكتب</span>
                </a>
                <a href="{{ route('archives.export-excel', $activeDepartment ? ['department_id' => $activeDepartment->id] : []) }}" class="bg-white/10 hover:bg-white/20 text-white font-bold px-4 py-2.5 rounded-xl border border-white/15 transition text-xs inline-flex items-center gap-2">
                    <svg class="w-4 h-4 text-sky-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>تصدير Excel</span>
                </a>
            </div>
        </div>

        <form action="{{ route('archives.index') }}" method="GET" class="relative z-10 mt-5 flex flex-col sm:flex-row gap-2.5">
            <div class="relative flex-1">
                <svg class="w-5 h-5 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="q" placeholder="ابحث باسم موظف، متقاعد، رقم تأجير (PPR-104521)، كود العلبة (CKT-RH-2026)، أو القاعة..."
                    class="w-full rounded-xl bg-white dark:bg-slate-950/90 text-slate-900 dark:text-white placeholder-slate-400 pr-11 pl-4 py-3 text-sm font-semibold border border-transparent focus:border-emerald-400 focus:ring-2 focus:ring-emerald-400/30 outline-none">
            </div>
            <button type="submit" class="bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold px-7 py-3 rounded-xl transition shrink-0 shadow">
                بحث فوري
            </button>
        </form>
    </div>

    <!-- Executive KPI Grid -->
    <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3.5">
        <div class="pro-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">إجمالي العلب</span>
                <span class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $stats['total_boxes'] }}</p>
            <p class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 mt-0.5">{{ $stats['departments_count'] }} مصالح مفعّلة</p>
        </div>

        <div class="pro-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">الفهارس الاسمية</span>
                <span class="w-8 h-8 rounded-lg bg-blue-50 dark:bg-blue-500/15 text-blue-600 dark:text-blue-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $stats['total_entries'] }}</p>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-0.5">أسماء قابلة للبحث</p>
        </div>

        <div class="pro-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">إعارات نشطة</span>
                <span class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $stats['active_loans'] }}</p>
            <a href="{{ route('movements.index') }}" class="text-[11px] font-bold text-amber-600 dark:text-amber-400 hover:underline mt-0.5 inline-block">تتبع التداول ←</a>
        </div>

        <div class="pro-card p-4 {{ $stats['overdue_loans'] > 0 ? 'border-red-300 dark:border-red-800/80 bg-red-50/40 dark:bg-red-950/30' : '' }}">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold {{ $stats['overdue_loans'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-slate-500 dark:text-slate-400' }}">متأخرات الإرجاع</span>
                <span class="w-8 h-8 rounded-lg bg-red-100 dark:bg-red-500/20 text-red-600 dark:text-red-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold {{ $stats['overdue_loans'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-slate-900 dark:text-white' }} mt-2">{{ $stats['overdue_loans'] }}</p>
            <a href="{{ route('movements.index', ['filter' => 'overdue']) }}" class="text-[11px] font-bold text-red-600 dark:text-red-400 hover:underline mt-0.5 inline-block">عرض المتأخرات</a>
        </div>

        <div class="pro-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">مراجعة قانون 69.99</span>
                <span class="w-8 h-8 rounded-lg bg-purple-50 dark:bg-purple-500/15 text-purple-600 dark:text-purple-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $stats['due_for_review'] }}</p>
            <p class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 mt-0.5">قرب انتهاء DUA</p>
        </div>

        <div class="pro-card p-4">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">ملصقات مطبوعة</span>
                <span class="w-8 h-8 rounded-lg bg-teal-50 dark:bg-teal-500/15 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                </span>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $stats['total_prints'] }}</p>
            <a href="{{ route('print-batches.index') }}" class="text-[11px] font-bold text-teal-600 dark:text-teal-400 hover:underline mt-0.5 inline-block">سجل الدفعات ←</a>
        </div>
    </div>

    <!-- Overdue Alert Panel -->
    @if($overdueMovements->count() > 0)
        <div class="rounded-2xl bg-red-50/90 dark:bg-red-950/40 border border-red-200 dark:border-red-900/70 p-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-extrabold text-red-900 dark:text-red-300 text-sm flex items-center gap-2">
                    <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>تنبيهات الإرجاع المتأخر للعلب المعارة</span>
                </h3>
                <a href="{{ route('movements.index', ['filter' => 'overdue']) }}" class="text-xs font-bold text-red-700 dark:text-red-400 hover:underline">عرض الكل</a>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($overdueMovements as $mv)
                    <div class="bg-white dark:bg-slate-900 rounded-xl border border-red-200 dark:border-red-900/60 p-3.5 flex items-center justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <a href="{{ route('archives.show', $mv->archiveBox) }}" class="font-extrabold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 truncate block">
                                {{ $mv->archiveBox->archive_code }} — {{ $mv->archiveBox->title_ar }}
                            </a>
                            <p class="text-slate-600 dark:text-slate-300 mt-0.5">المستعير: <strong>{{ $mv->borrower_name }}</strong> ({{ $mv->borrower_service }})</p>
                            <p class="text-red-600 dark:text-red-400 font-bold mt-0.5">تاريخ الإرجاع المقرر: {{ $mv->due_at?->format('Y-m-d') }}</p>
                        </div>
                        <form method="POST" action="{{ route('movements.return', $mv) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="pro-btn-primary px-3 py-1.5 text-xs">تسجيل الإرجاع</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Main 2-Column Content -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Recent Archive Boxes -->
        <div class="lg:col-span-8 pro-card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <span class="w-1.5 h-5 bg-emerald-600 rounded-full"></span>
                    <span>أحدث علب الأرشيف المسجلة</span>
                </h3>
                <a href="{{ route('archives.index') }}" class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:underline">السجل الكامل ←</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-right">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="py-2.5 px-3 rounded-tr-lg">الكود / التصنيف</th>
                            <th class="py-2.5 px-3">الموضوع والمصلحة</th>
                            <th class="py-2.5 px-3">الموقع المادي</th>
                            <th class="py-2.5 px-3">الحالة</th>
                            <th class="py-2.5 px-3 text-center rounded-tl-lg">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($recentBoxes as $box)
                            <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition">
                                <td class="py-3 px-3 font-mono font-bold text-slate-900 dark:text-slate-100 whitespace-nowrap">
                                    <div>{{ $box->archive_code }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $box->cote_archive ?: '—' }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <a href="{{ route('archives.show', $box) }}" class="font-bold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 block">{{ $box->title_ar }}</a>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $box->department?->name_ar }} • {{ $box->year }} • {{ $box->entries_count }} فهرس</span>
                                </td>
                                <td class="py-3 px-3 text-slate-700 dark:text-slate-300 font-semibold whitespace-nowrap">{{ $box->location_summary }}</td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold
                                        {{ $box->status === 'lent' ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300' : ($box->status === 'destroyed' ? 'bg-red-100 dark:bg-red-500/20 text-red-800 dark:text-red-300' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300') }}">
                                        {{ $box->statusLabelAr() }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap space-x-2 space-x-reverse">
                                    <a href="{{ route('archives.show', $box) }}" class="text-blue-600 dark:text-blue-400 hover:underline font-bold">عرض</a>
                                    <a href="{{ route('archives.pdf', $box) }}" target="_blank" class="text-emerald-600 dark:text-emerald-400 hover:underline font-bold">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-slate-400">لا توجد علب أرشيف بعد.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Right Column: Distribution + Recent Print Batches -->
        <div class="lg:col-span-4 space-y-5">
            <div class="pro-card p-5">
                @if($activeDepartment)
                    <h3 class="font-extrabold text-slate-900 dark:text-white text-sm mb-3.5 flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-blue-600 rounded-full"></span>
                        <span>توزيع العلب داخل خزائن المكتب</span>
                    </h3>
                    <div class="space-y-3">
                        @php $maxCab = max(1, (int) $cabinetBreakdown->max('total')); @endphp
                        @forelse($cabinetBreakdown as $cab)
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <a href="{{ route('archives.index', ['cabinet' => $cab->label]) }}" class="font-bold text-slate-700 dark:text-slate-300 hover:text-emerald-600">{{ $cab->label }}</a>
                                    <span class="font-extrabold text-slate-900 dark:text-white">{{ $cab->total }} علبة</span>
                                </div>
                                <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                                    <div class="bg-gradient-to-l from-emerald-500 to-teal-600 h-2 rounded-full" style="width: {{ round(($cab->total / $maxCab) * 100) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-3">لم تُسجل علب في خزائن هذا المكتب بعد.</p>
                        @endforelse
                    </div>
                @else
                    <h3 class="font-extrabold text-slate-900 dark:text-white text-sm mb-3.5 flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-blue-600 rounded-full"></span>
                        <span>توزيع الأرشيف حسب المصالح</span>
                    </h3>
                    <div class="space-y-3">
                        @php $maxCount = max(1, (int) $departmentBreakdown->max('archive_boxes_count')); @endphp
                        @foreach($departmentBreakdown as $dept)
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <a href="{{ route('dashboard', ['department_id' => $dept->id]) }}" class="font-bold text-slate-700 dark:text-slate-300 hover:text-emerald-600">{{ $dept->name_ar }} <code class="text-[10px] text-slate-400">({{ $dept->code }})</code></a>
                                    <span class="font-extrabold text-slate-900 dark:text-white">{{ $dept->archive_boxes_count }}</span>
                                </div>
                                <div class="w-full bg-slate-100 dark:bg-slate-800 rounded-full h-2 overflow-hidden">
                                    <div class="bg-gradient-to-l from-emerald-500 to-teal-600 h-2 rounded-full" style="width: {{ round(($dept->archive_boxes_count / $maxCount) * 100) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="pro-card p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-amber-500 rounded-full"></span>
                        <span>آخر دفعات الطباعة</span>
                    </h3>
                    <a href="{{ route('print-batches.index') }}" class="text-xs font-bold text-slate-500 dark:text-slate-400 hover:underline">الكل</a>
                </div>
                <div class="space-y-2">
                    @forelse($recentBatches as $batch)
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-slate-800 dark:text-slate-100 truncate">{{ $batch->batch_name }}</p>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $batch->labels_count }} ملصقات • {{ $batch->created_at->diffForHumans() }}</p>
                            </div>
                            <a href="{{ route('print-batches.pdf', $batch) }}" target="_blank" class="bg-slate-900 dark:bg-emerald-600 hover:bg-slate-700 dark:hover:bg-emerald-500 text-white font-bold px-2.5 py-1 rounded-lg text-[11px] shrink-0 transition">
                                PDF
                            </a>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-4">لم يتم تسجيل أي دفعة طباعة بعد.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
