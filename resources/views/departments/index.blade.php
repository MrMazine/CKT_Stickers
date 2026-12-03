@extends('layouts.app')

@section('title', 'إدارة المصالح الجماعية • CKT Archive')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">إدارة المصالح والأقسام الجماعية والشعارات</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">لكل مصلحة كود خاص بها، ترويسة رسمية (عربية/فرنسية)، لون تصنيف افتراضي، وشعار مخصص يُطبق تلقائياً في المصمم.</p>
    </div>

    <form method="POST" action="{{ route('departments.store') }}" enctype="multipart/form-data" class="pro-card p-5 space-y-3">
        @csrf
        <h3 class="font-extrabold text-slate-900 dark:text-white text-sm">+ إضافة مصلحة جماعية جديدة</h3>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div>
                <label class="pro-label">الكود (Code) *</label>
                <input type="text" name="code" required placeholder="مثال: JUR" dir="ltr" class="pro-input font-mono uppercase">
            </div>
            <div>
                <label class="pro-label">اسم المصلحة (عربي) *</label>
                <input type="text" name="name_ar" required placeholder="مصلحة الشؤون القانونية" class="pro-input">
            </div>
            <div>
                <label class="pro-label">Nom du service (FR)</label>
                <input type="text" name="name_fr" dir="ltr" placeholder="Service des Affaires Juridiques" class="pro-input">
            </div>
            <div>
                <label class="pro-label">اللون الافتراضي</label>
                <select name="default_color" class="pro-select">
                    @foreach(['emerald' => 'أخضر ملكي', 'blue' => 'أزرق رسمي', 'red' => 'أحمر قاني', 'amber' => 'ذهبي مغربي', 'teal' => 'تركوازي', 'purple' => 'بنفسجي', 'slate' => 'رمادي', 'black' => 'أسود'] as $k => $v)
                        <option value="{{ $k }}">{{ $v }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
                <label class="pro-label">الترويسة الرسمية (عربي) *</label>
                <textarea name="header_ar" rows="3" required class="pro-input">المملكة المغربية
وزارة الداخلية
عمالة إقليم بني ملال
جماعة قصبة تادلة</textarea>
            </div>
            <div>
                <label class="pro-label">En-tête officiel (FR)</label>
                <textarea name="header_fr" rows="3" dir="ltr" class="pro-input">Royaume du Maroc
Ministère de l'Intérieur
Province de Béni Mellal
Commune de Kasba Tadla</textarea>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
            <div>
                <label class="pro-label">شعار المصلحة / الجماعة (PNG/JPG)</label>
                <input type="file" name="logo" accept="image/*" class="text-xs text-slate-600 dark:text-slate-300">
            </div>
            <button type="submit" class="pro-btn-primary px-6 py-2.5 text-xs">حفظ المصلحة</button>
        </div>
    </form>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @foreach($departments as $dept)
            <div class="pro-card p-4 text-xs space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if($dept->logo_url)
                            <img src="{{ $dept->logo_url }}" class="w-12 h-12 object-contain rounded-xl bg-white border border-slate-200 p-1" alt="Logo">
                        @else
                            <div class="w-12 h-12 rounded-xl bg-slate-900 dark:bg-slate-800 text-white font-mono font-extrabold flex items-center justify-center border border-slate-700">{{ $dept->code }}</div>
                        @endif
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $dept->name_ar }} <span class="font-mono text-emerald-600 dark:text-emerald-400">({{ $dept->code }})</span></h4>
                            <p class="text-slate-500 dark:text-slate-400" dir="ltr">{{ $dept->name_fr }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                {{ $dept->archive_boxes_count }} علبة • {{ $dept->templates_count }} نماذج • {{ $dept->users_count }} مستخدم
                            </p>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('departments.update', $dept) }}" enctype="multipart/form-data" class="border-t border-slate-100 dark:border-slate-800 pt-3">
                    @csrf @method('PUT')
                    <input type="hidden" name="code" value="{{ $dept->code }}">
                    <input type="hidden" name="name_ar" value="{{ $dept->name_ar }}">
                    <input type="hidden" name="name_fr" value="{{ $dept->name_fr }}">
                    <input type="hidden" name="header_ar" value="{{ $dept->header_ar }}">
                    <input type="hidden" name="header_fr" value="{{ $dept->header_fr }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <select name="default_color" class="pro-select w-auto">
                            @foreach(['emerald' => 'أخضر', 'blue' => 'أزرق', 'red' => 'أحمر', 'amber' => 'ذهبي', 'teal' => 'تركوازي', 'purple' => 'بنفسجي', 'slate' => 'رمادي', 'black' => 'أسود'] as $k => $v)
                                <option value="{{ $k }}" @selected($dept->default_color === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        <input type="file" name="logo" accept="image/*" class="text-[11px] flex-1 text-slate-600 dark:text-slate-300">
                        <label class="inline-flex items-center gap-1 font-bold text-slate-700 dark:text-slate-300">
                            <input type="checkbox" name="is_active" value="1" @checked($dept->is_active) class="rounded text-emerald-600">
                            <span>مفعل</span>
                        </label>
                        <button type="submit" class="bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-500 text-white font-bold px-3.5 py-1.5 rounded-xl transition">تحديث</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
