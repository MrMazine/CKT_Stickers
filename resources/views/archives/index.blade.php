@extends('layouts.app')

@section('title', 'سجل الأرشيف الجماعي • CKT Archive')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">سجل علب وملفات الأرشيف الجماعي</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">بحث فوري في الأكواد، الرموز التصنيفية (Cote)، القاعات، وأسماء الموظفين والمتقاعدين المفهرسين.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="{{ route('archives.export-excel', request()->query()) }}" class="pro-btn-secondary px-3.5 py-2">تصدير النتائج (Excel)</a>
            <a href="{{ route('designer.index') }}" class="pro-btn-primary px-4 py-2">+ تسجيل وتصميم علبة</a>
        </div>
    </div>

    <!-- Filters Bar -->
    <form method="GET" action="{{ route('archives.index') }}" class="pro-card p-4">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
            <div class="md:col-span-4">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="ابحث بالاسم، PPR/CIN، كود الأرشيف، القاعة..." class="pro-input">
            </div>
            <div class="md:col-span-2">
                <select name="department_id" class="pro-select">
                    <option value="">كل المصالح</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name_ar }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-1">
                <select name="year" class="pro-select">
                    <option value="">السنة</option>
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected(request('year') == $y)>{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="status" class="pro-select">
                    <option value="">كل الحالات</option>
                    <option value="archived" @selected(request('status') === 'archived')>محفوظ بالأرشيف</option>
                    <option value="active" @selected(request('status') === 'active')>نشط</option>
                    <option value="lent" @selected(request('status') === 'lent')>معار</option>
                    <option value="destroyed" @selected(request('status') === 'destroyed')>متلف قانونياً</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <select name="disposition" class="pro-select">
                    <option value="">المآل (قانون 69.99)</option>
                    <option value="conservation" @selected(request('disposition') === 'conservation')>حفظ دائم</option>
                    <option value="tri" @selected(request('disposition') === 'tri')>فرز وانتقاء</option>
                    <option value="elimination" @selected(request('disposition') === 'elimination')>إتلاف قانوني</option>
                </select>
            </div>
            <div class="md:col-span-1 flex gap-1.5">
                <button type="submit" class="flex-1 bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-500 text-white font-bold rounded-xl px-3 py-2 text-xs transition">بحث</button>
                @if(request()->hasAny(['q','department_id','year','status','disposition','room']))
                    <a href="{{ route('archives.index') }}" class="bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold rounded-xl px-2.5 py-2 text-xs" title="إعادة ضبط">✕</a>
                @endif
            </div>
        </div>
    </form>

    <!-- Results Table -->
    <div class="pro-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4">الكود / التصنيف</th>
                        <th class="py-3.5 px-4">العنوان والمصلحة</th>
                        <th class="py-3.5 px-4">الموقع المادي</th>
                        <th class="py-3.5 px-4">قانون 69.99 (DUA)</th>
                        <th class="py-3.5 px-4">الحالة</th>
                        <th class="py-3.5 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($boxes as $box)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/50 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-mono font-extrabold text-slate-900 dark:text-white">{{ $box->archive_code }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ $box->cote_archive ?: '—' }} • {{ $box->box_label }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <a href="{{ route('archives.show', $box) }}" class="font-extrabold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 text-sm block">{{ $box->title_ar }}</a>
                                @if($box->title_fr)
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400 block" dir="ltr">{{ $box->title_fr }}</span>
                                @endif
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                                    <span class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold px-2 py-0.5 rounded-md">{{ $box->department?->name_ar }}</span>
                                    <span class="bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 font-bold px-2 py-0.5 rounded-md">{{ $box->year }}</span>
                                    @if($box->entries_count > 0)
                                        <span class="bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold px-2 py-0.5 rounded-md">{{ $box->entries_count }} فهرس اسمي</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-slate-700 dark:text-slate-300 whitespace-nowrap">{{ $box->location_summary }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-bold text-slate-800 dark:text-slate-200">{{ $box->retention_years }} سنة (إلى {{ $box->retention_until_year }})</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ $box->dispositionLabelAr() }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold
                                    {{ $box->status === 'lent' ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-900 dark:text-amber-300' : ($box->status === 'destroyed' ? 'bg-red-100 dark:bg-red-500/20 text-red-900 dark:text-red-300' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-900 dark:text-emerald-300') }}">
                                    {{ $box->statusLabelAr() }}
                                </span>
                                @if($box->activeMovement)
                                    <div class="text-[10px] {{ $box->activeMovement->isOverdue() ? 'text-red-600 dark:text-red-400 font-extrabold' : 'text-amber-600 dark:text-amber-400' }} mt-1">
                                        لدى: {{ $box->activeMovement->borrower_name }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 font-bold">
                                    <a href="{{ route('archives.show', $box) }}" class="bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 px-2.5 py-1.5 rounded-lg transition">تفاصيل</a>
                                    <a href="{{ route('designer.index', ['box_id' => $box->id]) }}" class="bg-blue-50 dark:bg-blue-500/15 hover:bg-blue-100 dark:hover:bg-blue-500/25 text-blue-700 dark:text-blue-300 px-2.5 py-1.5 rounded-lg transition">المصمم</a>
                                    <a href="{{ route('archives.pdf', $box) }}" target="_blank" class="bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 text-emerald-700 dark:text-emerald-300 px-2.5 py-1.5 rounded-lg transition">PDF</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-slate-400 font-bold">لا توجد نتائج مطابقة للبحث.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $boxes->links() }}</div>
    </div>
</div>
@endsection
