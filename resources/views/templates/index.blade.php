@extends('layouts.app')

@section('title', 'إدارة نماذج الملصقات • CKT Archive')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">إدارة النماذج الجاهزة حسب المصالح (قانون 69.99)</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">تظهر هذه النماذج تلقائياً داخل مصمم الملصقات مع مدة الحفظ القانونية والرمز التصنيفي لكل مصلحة.</p>
        </div>
        <form method="GET" class="w-56">
            <select name="department_id" onchange="this.form.submit()" class="pro-select">
                <option value="">كل المصالح</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->name_ar }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <form method="POST" action="{{ route('templates.store') }}" class="pro-card p-5 space-y-3">
        @csrf
        <h3 class="font-extrabold text-slate-900 dark:text-white text-sm">+ إضافة نموذج جديد</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <label class="pro-label">المصلحة *</label>
                <select name="department_id" required class="pro-select">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name_ar }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="pro-label">اسم النموذج (عربي) *</label>
                <input type="text" name="name_ar" required placeholder="مثال: صفقات الأشغال" class="pro-input">
            </div>
            <div>
                <label class="pro-label">العنوان الافتراضي (عربي) *</label>
                <input type="text" name="title_ar" required placeholder="ملفات الصفقات العمومية برسم سنة 2026" class="pro-input">
            </div>
            <div>
                <label class="pro-label">العنوان (فرنسي)</label>
                <input type="text" name="title_fr" dir="ltr" placeholder="Marchés Publics 2026" class="pro-input">
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-6 gap-3">
            <div>
                <label class="pro-label">الرمز التصنيفي</label>
                <input type="text" name="classification_code" dir="ltr" placeholder="RH-07-DOC" class="pro-input">
            </div>
            <div>
                <label class="pro-label">مدة الحفظ (سنة)</label>
                <input type="number" name="retention_years" value="10" min="1" max="200" class="pro-input text-center">
            </div>
            <div>
                <label class="pro-label">المآل النهائي</label>
                <select name="final_disposition" class="pro-select">
                    <option value="conservation">حفظ دائم</option>
                    <option value="tri">فرز</option>
                    <option value="elimination">إتلاف قانوني</option>
                </select>
            </div>
            <div>
                <label class="pro-label">الشكل</label>
                <select name="default_format" class="pro-select">
                    <option value="spine-wide">كعب عريض</option>
                    <option value="spine-narrow">كعب ضيق</option>
                    <option value="cover-a5">واجهة A5</option>
                    <option value="cover-full">واجهة A4</option>
                </select>
            </div>
            <div>
                <label class="pro-label">اللون</label>
                <select name="default_color" class="pro-select">
                    @foreach(['emerald' => 'أخضر ملكي', 'blue' => 'أزرق', 'red' => 'أحمر', 'amber' => 'ذهبي', 'teal' => 'تركوازي', 'purple' => 'بنفسجي', 'slate' => 'رمادي', 'black' => 'أسود'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="pro-label">اللغة</label>
                <select name="language_mode" class="pro-select">
                    <option value="ar">العربية</option>
                    <option value="bi">مزدوج AR/FR</option>
                    <option value="fr">Français</option>
                </select>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="default_details" placeholder="التفاصيل الافتراضية للمحتويات (اختياري)..." class="pro-input flex-1">
            <button type="submit" class="pro-btn-primary px-6 py-2 text-xs shrink-0">حفظ النموذج</button>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($templates as $tpl)
            <div class="pro-card p-4 flex flex-col justify-between gap-3 text-xs">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold px-2.5 py-0.5 rounded-md text-[10px]">{{ $tpl->department?->name_ar }}</span>
                        <span class="font-mono text-[10px] font-bold text-emerald-700 dark:text-emerald-400">{{ $tpl->classification_code ?: '—' }}</span>
                    </div>
                    <h4 class="text-sm font-extrabold text-slate-900 dark:text-white mt-2.5">{{ $tpl->name_ar }}</h4>
                    <p class="text-slate-600 dark:text-slate-300 font-semibold mt-0.5">{{ $tpl->title_ar }}</p>
                    @if($tpl->title_fr)
                        <p class="text-[11px] text-slate-400" dir="ltr">{{ $tpl->title_fr }}</p>
                    @endif
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-2 line-clamp-2">{{ $tpl->default_details }}</p>
                </div>
                <div class="pt-2.5 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-[11px]">
                    <span class="font-bold text-slate-500 dark:text-slate-400">DUA: {{ $tpl->retention_years }} سنة • {{ $tpl->default_format }}</span>
                    @if(auth()->user()?->isArchivist())
                        <form method="POST" action="{{ route('templates.destroy', $tpl) }}" onsubmit="return confirm('حذف هذا النموذج؟');">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-600 dark:text-red-400 hover:underline font-bold">حذف</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
