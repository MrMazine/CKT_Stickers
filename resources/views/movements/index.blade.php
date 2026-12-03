@extends('layouts.app')

@section('title', 'سجل الإعارات وتداول العلب • CKT Archive')

@section('content')
<div class="space-y-5">
    <div>
        <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">سجل الإعارات والتداول الإداري للعلب</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">تتبع فوري للعلب المعارة، المستعيرين، وتنبيهات التأخر في الإرجاع.</p>
    </div>

    <!-- Quick Checkout Form -->
    <form method="POST" action="{{ route('movements.quick-checkout') }}" class="pro-card p-4">
        @csrf
        <p class="text-xs font-extrabold text-slate-800 dark:text-slate-200 mb-3">+ تسجيل إعارة سريعة لعلبة أرشيف</p>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5">
            <div class="md:col-span-3">
                <select name="archive_box_id" required class="pro-select">
                    <option value="">— اختر علبة متاحة —</option>
                    @foreach($availableBoxes as $b)
                        <option value="{{ $b->id }}">{{ $b->archive_code }} — {{ $b->title_ar }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <input type="text" name="borrower_name" required placeholder="اسم المستعير *" class="pro-input">
            </div>
            <div class="md:col-span-2">
                <input type="text" name="borrower_service" placeholder="المصلحة المستعيرة" class="pro-input">
            </div>
            <div class="md:col-span-2">
                <input type="text" name="purpose" placeholder="الغرض من الإعارة" class="pro-input">
            </div>
            <div class="md:col-span-2">
                <input type="date" name="due_at" value="{{ now()->addDays(7)->toDateString() }}" class="pro-input">
            </div>
            <div class="md:col-span-1">
                <button type="submit" class="w-full bg-amber-600 hover:bg-amber-500 text-white font-extrabold py-2 rounded-xl text-xs transition">إعارة</button>
            </div>
        </div>
    </form>

    <!-- Filter Tabs -->
    <div class="flex flex-wrap gap-2 text-xs font-bold">
        <a href="{{ route('movements.index', ['filter' => 'active']) }}" class="px-3.5 py-2 rounded-xl border transition {{ $filter === 'active' ? 'bg-slate-900 dark:bg-emerald-600 text-white border-transparent' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800' }}">
            معارة حالياً ({{ $counts['active'] }})
        </a>
        <a href="{{ route('movements.index', ['filter' => 'overdue']) }}" class="px-3.5 py-2 rounded-xl border transition {{ $filter === 'overdue' ? 'bg-red-600 text-white border-red-600' : 'bg-white dark:bg-slate-900 text-red-600 dark:text-red-400 border-red-200 dark:border-red-900' }}">
            متأخرة الإرجاع ({{ $counts['overdue'] }})
        </a>
        <a href="{{ route('movements.index', ['filter' => 'returned']) }}" class="px-3.5 py-2 rounded-xl border transition {{ $filter === 'returned' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800' }}">
            تم إرجاعها ({{ $counts['returned'] }})
        </a>
        <a href="{{ route('movements.index', ['filter' => 'all']) }}" class="px-3.5 py-2 rounded-xl border transition {{ $filter === 'all' ? 'bg-slate-900 dark:bg-emerald-600 text-white border-transparent' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-800' }}">
            الكل ({{ $counts['all'] }})
        </a>
    </div>

    <!-- Movements Table -->
    <div class="pro-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4">العلبة</th>
                        <th class="py-3.5 px-4">المستعير والمصلحة</th>
                        <th class="py-3.5 px-4">تاريخ الخروج</th>
                        <th class="py-3.5 px-4">الإرجاع المرتقب</th>
                        <th class="py-3.5 px-4">الحالة</th>
                        <th class="py-3.5 px-4 text-center">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($movements as $mv)
                        <tr class="{{ $mv->isOverdue() ? 'bg-red-50/70 dark:bg-red-950/30' : 'hover:bg-slate-50 dark:hover:bg-slate-800/40' }} transition">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('archives.show', $mv->archiveBox) }}" class="font-extrabold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 block">{{ $mv->archiveBox->archive_code }}</a>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $mv->archiveBox->title_ar }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $mv->borrower_name }}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $mv->borrower_service }} • {{ $mv->purpose }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-slate-700 dark:text-slate-300">{{ $mv->checked_out_at->format('Y-m-d H:i') }}</td>
                            <td class="py-3.5 px-4 whitespace-nowrap font-bold {{ $mv->isOverdue() ? 'text-red-600 dark:text-red-400' : 'text-slate-700 dark:text-slate-300' }}">
                                {{ $mv->due_at?->format('Y-m-d') ?? '—' }}
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                @if($mv->returned_at)
                                    <span class="bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 px-2.5 py-0.5 rounded-full font-bold text-[10px]">
                                        مُرجعة ({{ $mv->returned_at->format('Y-m-d') }})
                                    </span>
                                @elseif($mv->isOverdue())
                                    <span class="bg-red-600 text-white px-2.5 py-0.5 rounded-full font-bold text-[10px]">متأخرة</span>
                                @else
                                    <span class="bg-amber-100 dark:bg-amber-500/20 text-amber-900 dark:text-amber-300 px-2.5 py-0.5 rounded-full font-bold text-[10px]">قيد الإعارة</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if(!$mv->returned_at)
                                    <form method="POST" action="{{ route('movements.return', $mv) }}">
                                        @csrf
                                        <button type="submit" class="pro-btn-primary px-3 py-1.5 text-xs">تسجيل الإرجاع</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">{{ $mv->return_notes ?: 'مكتمل' }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-slate-400">لا توجد حركات إعارة في هذا التصنيف.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $movements->links() }}</div>
    </div>
</div>
@endsection
