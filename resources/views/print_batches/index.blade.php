@extends('layouts.app')

@section('title', 'سجل دفعات الطباعة • CKT Archive')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">سجل دفعات الطباعة وإعادة الطباعة السريعة</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">استرجع أي دفعة سابقة في المصمم أو أعد تحميل ملف PDF الرسمي (A4) بنقرة واحدة.</p>
        </div>
        <a href="{{ route('designer.index') }}" class="pro-btn-primary px-4 py-2 text-xs">+ دفعة طباعة جديدة</a>
    </div>

    <div class="pro-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4">#</th>
                        <th class="py-3.5 px-4">اسم الدفعة والمصلحة</th>
                        <th class="py-3.5 px-4">المستخدم</th>
                        <th class="py-3.5 px-4">الملصقات / الأوراق</th>
                        <th class="py-3.5 px-4">الإعدادات</th>
                        <th class="py-3.5 px-4">التاريخ</th>
                        <th class="py-3.5 px-4 text-center">إعادة الطباعة</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($batches as $batch)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-400">#{{ $batch->id }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-extrabold text-slate-900 dark:text-white">{{ $batch->batch_name }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $batch->department?->name_ar ?? 'متعدد المصالح' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700 dark:text-slate-300">{{ $batch->user?->name ?? '—' }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900 dark:text-slate-100">{{ $batch->labels_count }} ملصقات • {{ $batch->pages_count }} ورقة A4</td>
                            <td class="py-3.5 px-4 text-[11px] text-slate-500 dark:text-slate-400">
                                هامش {{ $batch->margin_mm }}mm
                                @if($batch->ink_saver) • أبيض وأسود @endif
                                @if($batch->show_cut_guides) • خطوط قص @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $batch->created_at->format('Y-m-d H:i') }}</td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 font-bold">
                                    <a href="{{ route('designer.index', ['batch_id' => $batch->id]) }}" class="bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 px-2.5 py-1.5 rounded-lg transition">فتح في المصمم</a>
                                    <a href="{{ route('print-batches.pdf', $batch) }}" target="_blank" class="pro-btn-primary px-3 py-1.5 text-xs">PDF</a>
                                    @if(auth()->user()?->isArchivist())
                                        <form method="POST" action="{{ route('print-batches.destroy', $batch) }}" onsubmit="return confirm('حذف هذا السجل؟');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/60 px-2 py-1.5 rounded-lg transition">حذف</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-slate-400">لا توجد دفعات طباعة محفوظة بعد.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $batches->links() }}</div>
    </div>
</div>
@endsection
