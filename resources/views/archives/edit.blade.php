@extends('layouts.app')

@section('title', 'تعديل العلبة ' . $archive->archive_code)

@section('content')
<div class="max-w-3xl mx-auto pro-card p-6">
    <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-4 mb-5">
        <div>
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">تعديل بيانات علبة الأرشيف</h2>
            <p class="text-xs font-mono text-emerald-700 dark:text-emerald-400 mt-0.5">{{ $archive->archive_code }}</p>
        </div>
        <a href="{{ route('archives.show', $archive) }}" class="text-xs font-bold text-slate-600 dark:text-slate-300 hover:underline">العودة للبطاقة ←</a>
    </div>

    <form method="POST" action="{{ route('archives.update', $archive) }}" class="space-y-4">
        @csrf @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="pro-label">المصلحة</label>
                <select name="department_id" class="pro-select">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id', $archive->department_id) == $dept->id)>{{ $dept->name_ar }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="pro-label">الرمز التصنيفي (Cote d'archive)</label>
                <input type="text" name="cote_archive" value="{{ old('cote_archive', $archive->cote_archive) }}" dir="ltr" class="pro-input">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="pro-label">العنوان (عربي) *</label>
                <input type="text" name="title_ar" required value="{{ old('title_ar', $archive->title_ar) }}" class="pro-input">
            </div>
            <div>
                <label class="pro-label">العنوان (فرنسي)</label>
                <input type="text" name="title_fr" value="{{ old('title_fr', $archive->title_fr) }}" dir="ltr" class="pro-input">
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div>
                <label class="pro-label">السنة *</label>
                <input type="number" name="year" required value="{{ old('year', $archive->year) }}" class="pro-input text-center">
            </div>
            <div>
                <label class="pro-label">تسمية العلبة *</label>
                <input type="text" name="box_label" required value="{{ old('box_label', $archive->box_label) }}" class="pro-input text-center">
            </div>
            <div>
                <label class="pro-label">الحالة</label>
                <select name="status" class="pro-select">
                    <option value="archived" @selected($archive->status === 'archived')>محفوظ بالأرشيف</option>
                    <option value="active" @selected($archive->status === 'active')>نشط</option>
                    <option value="lent" @selected($archive->status === 'lent')>معار</option>
                    <option value="destroyed" @selected($archive->status === 'destroyed')>متلف قانونياً</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3 bg-emerald-50/80 dark:bg-emerald-950/40 p-3.5 rounded-2xl border border-emerald-200 dark:border-emerald-800/70">
            <div>
                <label class="pro-label text-emerald-800 dark:text-emerald-300">المكتب / المكان</label>
                <input type="text" name="room" value="{{ old('room', $archive->room) }}" class="pro-input">
            </div>
            <div>
                <label class="pro-label text-emerald-800 dark:text-emerald-300">الخزانة / الدرج</label>
                <input type="text" name="cabinet" value="{{ old('cabinet', $archive->cabinet) }}" class="pro-input">
            </div>
            <div>
                <label class="pro-label text-emerald-800 dark:text-emerald-300">الرف</label>
                <input type="text" name="shelf" value="{{ old('shelf', $archive->shelf) }}" class="pro-input">
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div>
                <label class="pro-label">مدة الحفظ DUA (سنة)</label>
                <input type="number" name="retention_years" required value="{{ old('retention_years', $archive->retention_years) }}" class="pro-input text-center">
            </div>
            <div>
                <label class="pro-label">المآل النهائي</label>
                <select name="final_disposition" class="pro-select">
                    <option value="conservation" @selected($archive->final_disposition === 'conservation')>حفظ دائم</option>
                    <option value="tri" @selected($archive->final_disposition === 'tri')>فرز وانتقاء</option>
                    <option value="elimination" @selected($archive->final_disposition === 'elimination')>إتلاف قانوني</option>
                </select>
            </div>
            <div>
                <label class="pro-label">اللغة</label>
                <select name="language_mode" class="pro-select">
                    <option value="ar" @selected($archive->language_mode === 'ar')>العربية</option>
                    <option value="bi" @selected($archive->language_mode === 'bi')>مزدوج AR/FR</option>
                    <option value="fr" @selected($archive->language_mode === 'fr')>Français</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="pro-label">شكل الملصق</label>
                <select name="format" class="pro-select">
                    <option value="spine-wide" @selected($archive->format === 'spine-wide')>كعب عريض</option>
                    <option value="spine-narrow" @selected($archive->format === 'spine-narrow')>كعب ضيق</option>
                    <option value="cover-a5" @selected($archive->format === 'cover-a5')>واجهة A5</option>
                    <option value="cover-full" @selected($archive->format === 'cover-full')>واجهة A4</option>
                    <option value="custom" @selected($archive->format === 'custom')>مخصص</option>
                </select>
            </div>
            <div>
                <label class="pro-label">اللون</label>
                <select name="color" class="pro-select">
                    @foreach(['emerald' => 'أخضر ملكي', 'blue' => 'أزرق رسمي', 'red' => 'أحمر قاني', 'amber' => 'ذهبي مغربي', 'teal' => 'تركوازي', 'purple' => 'بنفسجي', 'slate' => 'رمادي', 'black' => 'أسود'] as $k => $lbl)
                        <option value="{{ $k }}" @selected($archive->color === $k)>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="pro-label">التفاصيل / محتويات الملف</label>
            <textarea name="details" rows="4" class="pro-input">{{ old('details', $archive->details) }}</textarea>
        </div>

        <div class="flex justify-end gap-2 pt-2">
            <a href="{{ route('archives.show', $archive) }}" class="pro-btn-secondary px-4 py-2 text-xs">إلغاء</a>
            <button type="submit" class="pro-btn-primary px-6 py-2 text-xs">حفظ التعديلات</button>
        </div>
    </form>
</div>
@endsection
