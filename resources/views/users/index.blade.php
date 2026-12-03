@extends('layouts.app')

@section('title', 'إدارة المستخدمين والصلاحيات • CKT Archive')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">إدارة حسابات الموظفين والصلاحيات</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">توزيع الصلاحيات بين مدير النظام، القيم على الأرشيف، وموظفي المصالح الجماعية.</p>
    </div>

    <form method="POST" action="{{ route('users.store') }}" class="pro-card p-5 space-y-3">
        @csrf
        <h3 class="font-extrabold text-slate-900 dark:text-white text-sm">+ إضافة مستخدم جديد</h3>
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <input type="text" name="name" required placeholder="الاسم الكامل *" class="pro-input">
            <input type="email" name="email" required placeholder="البريد الإلكتروني *" dir="ltr" class="pro-input">
            <input type="password" name="password" required placeholder="كلمة المرور (6 أحرف+)*" dir="ltr" class="pro-input">
            <select name="role" class="pro-select">
                <option value="agent">موظف مصلحة (Agent)</option>
                <option value="archivist">قيم على الأرشيف (Archivist)</option>
                <option value="admin">مدير النظام (Admin)</option>
            </select>
            <select name="department_id" class="pro-select">
                <option value="">— كل المصالح —</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name_ar }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="pro-btn-primary px-6 py-2 text-xs">إنشاء الحساب</button>
        </div>
    </form>

    <div class="pro-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-right">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 border-b border-slate-200 dark:border-slate-800">
                    <tr>
                        <th class="py-3.5 px-4">الاسم</th>
                        <th class="py-3.5 px-4">البريد الإلكتروني</th>
                        <th class="py-3.5 px-4">الدور</th>
                        <th class="py-3.5 px-4">المصلحة</th>
                        <th class="py-3.5 px-4">الحالة</th>
                        <th class="py-3.5 px-4 text-center">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition">
                            <td class="py-3.5 px-4 font-extrabold text-slate-900 dark:text-white">{{ $u->name }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-600 dark:text-slate-300" dir="ltr">{{ $u->email }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold
                                    {{ $u->role === 'admin' ? 'bg-purple-100 dark:bg-purple-500/20 text-purple-900 dark:text-purple-300' : ($u->role === 'archivist' ? 'bg-blue-100 dark:bg-blue-500/20 text-blue-900 dark:text-blue-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-300') }}">
                                    {{ $u->roleLabelAr() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700 dark:text-slate-300">{{ $u->department?->name_ar ?? '—' }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300' : 'bg-red-100 dark:bg-red-500/20 text-red-800 dark:text-red-300' }}">
                                    {{ $u->is_active ? 'مفعل' : 'معطل' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if(auth()->id() !== $u->id)
                                    <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('حذف هذا الحساب؟');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 dark:text-red-400 hover:underline font-bold">حذف</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">حسابك الحالي</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
