@extends('layouts.app')

@section('title', 'مصمم ملصقات الأرشيف الجماعي • CKT Archive')
@section('main_container_class', 'max-w-[1520px] mx-auto px-4 sm:px-6 py-5')

@section('content')
@php
    $designerConfig = [
        'departments' => $departments,
        'templates' => $templates,
        'defaultDepartmentId' => $defaultDepartmentId,
        'preloadBox' => $preloadBox,
        'preloadQueue' => $preloadQueue,
        'routes' => [
            'nextNumber' => route('designer.next-number'),
            'commit' => route('designer.commit'),
            'importExcel' => route('designer.import-excel'),
            'storeTemplate' => route('templates.store'),
        ],
    ];
@endphp

<div x-data='stickerDesigner(@json($designerConfig))' class="relative">

    <!-- Floating Toast Notification -->
    <div x-show="toast.show" x-transition.opacity.duration.200ms
         class="no-print fixed bottom-5 left-5 z-50 bg-slate-900 dark:bg-slate-800 text-white px-4 py-3 rounded-xl shadow-2xl border border-slate-700 border-r-4 border-r-emerald-500 flex items-center gap-2.5 text-xs sm:text-sm font-bold"
         style="display: none;">
        <span x-text="toast.icon"></span>
        <span x-text="toast.message"></span>
    </div>

    <!-- Top Executive Studio Toolbar -->
    <div class="no-print pro-card px-4 py-3.5 mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <div>
                <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-1">المصلحة الجماعية</label>
                <select x-model="form.department_id" @change="syncDepartmentDefaults(true)" class="pro-select py-1.5 min-w-[210px]">
                    <template x-for="dept in departments" :key="dept.id">
                        <option :value="dept.id" x-text="`${dept.name_ar} (${dept.code})`"></option>
                    </template>
                </select>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-1">لغة الملصق</label>
                <div class="inline-flex rounded-xl border border-slate-300 dark:border-slate-700 overflow-hidden text-xs font-bold bg-white dark:bg-slate-800">
                    <button type="button" @click="form.language_mode='ar'; renderWorkspacePreview()"
                        :class="form.language_mode==='ar' ? 'bg-emerald-600 text-white' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700'"
                        class="px-3 py-1.5 transition">العربية</button>
                    <button type="button" @click="form.language_mode='bi'; renderWorkspacePreview()"
                        :class="form.language_mode==='bi' ? 'bg-emerald-600 text-white' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700'"
                        class="px-3 py-1.5 border-x border-slate-300 dark:border-slate-700 transition">مزدوج AR/FR</button>
                    <button type="button" @click="form.language_mode='fr'; renderWorkspacePreview()"
                        :class="form.language_mode==='fr' ? 'bg-emerald-600 text-white' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700'"
                        class="px-3 py-1.5 transition">Français</button>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-bold text-slate-500 dark:text-slate-400 mb-1">نمط الإطار</label>
                <select x-model="form.style_theme" @change="renderWorkspacePreview()" class="pro-select py-1.5">
                    <option value="classic">كلاسيكي مغربي (مزدوج)</option>
                    <option value="modern">عصري نظيف</option>
                    <option value="bw">أبيض وأسود (توفير الحبر)</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="excelOpen = !excelOpen"
                class="pro-btn-secondary px-3.5 py-2 text-xs">
                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>استيراد Excel / CSV</span>
            </button>

            <button type="button" @click="openPrintModal()"
                class="pro-btn-primary px-4 py-2 text-xs sm:text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>معاينة، حفظ وطباعة (A4 / PDF)</span>
            </button>
        </div>
    </div>

    <!-- Collapsible Excel Mail-Merge Drawer -->
    <div x-show="excelOpen" x-transition class="no-print rounded-2xl bg-indigo-50/90 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/80 p-4 mb-5" style="display: none;">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <div>
                <h3 class="text-sm font-extrabold text-indigo-950 dark:text-indigo-200">الاستيراد الجماعي من Excel / CSV (Mail Merge)</h3>
                <p class="text-xs text-indigo-700 dark:text-indigo-300 mt-0.5">حمّل نموذج Excel الجاهز ثم ارفعه لتوليد عشرات الملصقات أو استيراد لائحة الموظفين دفعة واحدة مع الفهرسة الآلية في MySQL.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('designer.excel-template', 'boxes') }}" class="pro-btn-secondary px-3 py-1.5 text-xs">نموذج Excel للعلب</a>
                <a href="{{ route('designer.excel-template', 'entries') }}" class="pro-btn-secondary px-3 py-1.5 text-xs">نموذج Excel للموظفين</a>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <select x-model="excelMode" class="pro-select w-auto">
                <option value="boxes">كل سطر = علبة أرشيف جديدة (تُضاف لقائمة الطباعة)</option>
                <option value="entries">كل سطر = موظف/عنصر داخل العلبة الحالية (مع الفهرسة)</option>
            </select>

            <label class="cursor-pointer bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-4 py-2 rounded-xl text-xs shadow transition inline-flex items-center gap-2">
                <span x-text="excelBusy ? 'جاري المعالجة...' : 'اختيار ورفع ملف Excel / CSV'"></span>
                <input type="file" accept=".xlsx,.xls,.csv" @change="handleExcelUpload($event)" class="hidden" :disabled="excelBusy">
            </label>
        </div>
    </div>

    <!-- Main 2-Column Designer Studio -->
    <div class="no-print grid grid-cols-1 xl:grid-cols-12 gap-5">

        <!-- Controls & Queue Sidebar -->
        <section class="xl:col-span-5 space-y-4">

            <!-- 1. Dynamic Templates Card -->
            <div class="pro-card p-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-extrabold text-slate-900 dark:text-white text-xs sm:text-sm flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-emerald-600 rounded-full"></span>
                        <span>نماذج المصلحة (<span x-text="filteredTemplates.length"></span>)</span>
                    </h2>
                    <button type="button" @click="saveTplOpen = !saveTplOpen" class="text-[11px] text-emerald-600 dark:text-emerald-400 hover:underline font-bold">
                        + حفظ الحالي كنموذج
                    </button>
                </div>

                <div x-show="saveTplOpen" class="mb-3 bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 rounded-xl p-3 space-y-2" style="display: none;">
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" x-model="newTemplateNameAr" placeholder="اسم النموذج (عربي)" class="pro-input">
                        <input type="text" x-model="newTemplateNameFr" placeholder="Nom (FR اختياري)" dir="ltr" class="pro-input">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="saveTplOpen=false" class="text-xs text-slate-500 dark:text-slate-400 px-2 py-1 font-bold">إلغاء</button>
                        <button type="button" @click="saveCurrentAsTemplate()" class="pro-btn-primary text-xs px-3 py-1">حفظ النموذج</button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <template x-for="tpl in filteredTemplates" :key="tpl.id">
                        <button type="button" @click="applyTemplate(tpl)"
                            class="text-right p-2.5 rounded-xl border border-slate-200 dark:border-slate-700/80 hover:border-emerald-500 dark:hover:border-emerald-500 bg-slate-50/80 dark:bg-slate-800/60 hover:bg-white dark:hover:bg-slate-800 transition flex items-center gap-2.5">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="`background:${colorThemes[tpl.default_color]?.bg || '#047857'}`"></span>
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100 block truncate" x-text="tpl.name_ar"></span>
                                <span class="text-[10px] text-slate-400 block truncate" x-text="tpl.classification_code || tpl.default_format"></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>

            <!-- 2. Main Label Data Form -->
            <div class="pro-card p-4 space-y-3.5">
                <h2 class="font-extrabold text-slate-900 dark:text-white text-xs sm:text-sm flex items-center gap-2 border-b border-slate-100 dark:border-slate-800 pb-2.5">
                    <span class="w-1.5 h-5 bg-blue-600 rounded-full"></span>
                    <span>بيانات الملصق والتصنيف الإداري</span>
                </h2>

                <!-- Visual Toggles & Logo -->
                <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 rounded-xl p-3 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-bold text-slate-700 dark:text-slate-200">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" x-model="form.show_logo" @change="renderWorkspacePreview()" class="rounded text-emerald-600">
                            <span>إظهار الشعار</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" x-model="form.show_department" @change="renderWorkspacePreview()" class="rounded text-emerald-600">
                            <span>اسم المصلحة</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" x-model="form.show_qr" @change="renderWorkspacePreview()" class="rounded text-emerald-600">
                            <span>رمز QR للتحقق</span>
                        </label>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        <label class="cursor-pointer pro-btn-secondary text-[11px] px-2.5 py-1">
                            رفع شعار مخصص
                            <input type="file" accept="image/*" @change="handleLogoUpload($event)" class="hidden">
                        </label>
                        <button type="button" x-show="form.uploaded_logo_data" @click="clearUploadedLogo()" class="text-[11px] text-amber-600 dark:text-amber-400 font-bold hover:underline">استعادة الافتراضي</button>
                        <select x-model="form.logo_size" @change="renderWorkspacePreview()" class="pro-select w-auto py-1 text-[11px]">
                            <option value="sm">شعار صغير</option>
                            <option value="md">شعار متوسط</option>
                            <option value="lg">شعار كبير</option>
                        </select>
                        <select x-model="form.logo_position" @change="renderWorkspacePreview()" class="pro-select w-auto py-1 text-[11px]">
                            <option value="top">أعلى الترويسة</option>
                            <option value="side">بجانب الترويسة</option>
                        </select>
                    </div>
                </div>

                <!-- Headers -->
                <div class="space-y-2">
                    <div x-show="form.language_mode !== 'fr'">
                        <label class="pro-label">الترويسة الرسمية (عربي)</label>
                        <textarea x-model="form.header_ar" @input="renderWorkspacePreview()" rows="2" class="pro-input leading-relaxed"></textarea>
                    </div>
                    <div x-show="form.language_mode === 'fr' || form.language_mode === 'bi'">
                        <label class="pro-label">En-tête officiel (FR)</label>
                        <textarea x-model="form.header_fr" @input="renderWorkspacePreview()" rows="2" dir="ltr" class="pro-input leading-relaxed"></textarea>
                    </div>
                </div>

                <!-- Titles -->
                <div class="space-y-2">
                    <div x-show="form.language_mode !== 'fr'">
                        <label class="pro-label">العنوان الرئيسي للملف / الموضوع (عربي)</label>
                        <input type="text" x-model="form.title_ar" @input="renderWorkspacePreview()" class="pro-input text-sm font-bold">
                    </div>
                    <div x-show="form.language_mode === 'fr' || form.language_mode === 'bi'">
                        <label class="pro-label">Titre du dossier (Français)</label>
                        <input type="text" x-model="form.title_fr" @input="renderWorkspacePreview()" dir="ltr" class="pro-input">
                    </div>
                </div>

                <!-- Year, Box Label & Batch Auto-Numbering -->
                <div class="bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 rounded-xl p-3 space-y-2.5">
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="pro-label">السنة</label>
                            <input type="number" x-model="form.year" @change="fetchNextBoxNumber(); renderWorkspacePreview()" class="pro-input text-center font-extrabold">
                        </div>
                        <div class="col-span-2">
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300">رقم العلبة / الملف</label>
                                <button type="button" @click="fetchNextBoxNumber()" class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold hover:underline">رقم تلقائي جديد ↻</button>
                            </div>
                            <input type="text" x-model="form.box_label" @input="renderWorkspacePreview()" class="pro-input text-center font-extrabold">
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-200 dark:border-slate-700">
                        <label class="inline-flex items-center gap-2 text-xs font-bold text-indigo-800 dark:text-indigo-300 cursor-pointer">
                            <input type="checkbox" x-model="batchEnabled" class="rounded text-indigo-600">
                            <span>توليد سلسلة علب مرقمة تلقائياً (Batch)</span>
                        </label>
                        <div x-show="batchEnabled" class="mt-2.5 bg-indigo-50/80 dark:bg-indigo-950/50 border border-indigo-200 dark:border-indigo-800 rounded-xl p-2.5 space-y-2" style="display: none;">
                            <div class="grid grid-cols-3 gap-2">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-0.5">من رقم</label>
                                    <input type="number" x-model="batchStart" min="1" class="pro-input py-1 text-center">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-0.5">العدد</label>
                                    <input type="number" x-model="batchCount" min="2" max="100" class="pro-input py-1 text-center">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-600 dark:text-slate-300 mb-0.5">الصيغة</label>
                                    <select x-model="batchPattern" class="pro-select py-1 text-[11px]">
                                        <option value="box-of">علبة 01/05</option>
                                        <option value="box-simple">علبة رقم: 01</option>
                                        <option value="file-of">ملف 01 / 05</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-indigo-700 dark:text-indigo-300 truncate" x-text="batchSamplePreview"></span>
                                <button type="button" @click="generateBatchToQueue()" class="bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold px-3 py-1.5 rounded-lg shrink-0 transition">+ توليد للقائمة</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Moroccan Law 69-99 Archive & Physical Location -->
                <div class="bg-emerald-50/70 dark:bg-emerald-950/35 border border-emerald-200 dark:border-emerald-800/70 rounded-xl p-3 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-extrabold text-emerald-950 dark:text-emerald-300">بيانات الأرشفة والتخزين المادي (قانون 69.99)</p>
                        <a href="{{ route('guide.index') }}" class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 hover:underline">دليل الترتيب ↗</a>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="pro-label">الرمز التصنيفي (Cote)</label>
                            <input type="text" x-model="form.cote_archive" @input="renderWorkspacePreview()" placeholder="RH-01-CAP/2026" dir="ltr" class="pro-input py-1.5">
                        </div>
                        <div>
                            <label class="pro-label">مدة الحفظ DUA (سنوات)</label>
                            <input type="number" x-model="form.retention_years" @input="renderWorkspacePreview()" min="1" max="200" class="pro-input py-1.5 text-center">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="pro-label">المكتب / المكان</label>
                            <input type="text" x-model="form.room" @input="renderWorkspacePreview()" placeholder="مكتب المصلحة" class="pro-input py-1.5">
                        </div>
                        <div>
                            <label class="pro-label">الخزانة / الدرج</label>
                            <input type="text" x-model="form.cabinet" @input="renderWorkspacePreview()" placeholder="خزانة 01" class="pro-input py-1.5">
                        </div>
                        <div>
                            <label class="pro-label">الرف</label>
                            <input type="text" x-model="form.shelf" @input="renderWorkspacePreview()" placeholder="رف 02" class="pro-input py-1.5">
                        </div>
                    </div>
                    <div>
                        <label class="pro-label">المآل النهائي (Sort final)</label>
                        <select x-model="form.final_disposition" @change="renderWorkspacePreview()" class="pro-select py-1.5">
                            <option value="conservation">حفظ دائم (Conservation définitive)</option>
                            <option value="tri">فرز وانتقاء (Tri sélectif)</option>
                            <option value="elimination">إتلاف قانوني بعد DUA (Élimination)</option>
                        </select>
                    </div>
                </div>

                <!-- Details / Employee List -->
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300">التفاصيل / لائحة الموظفين (فهرسة آلية)</label>
                        <select x-model="form.details_cols" @change="renderWorkspacePreview()" class="pro-select w-auto py-0.5 text-[10px]">
                            <option value="auto">عمودان تلقائياً</option>
                            <option value="1">عمود واحد</option>
                            <option value="2">عمودان دائماً</option>
                        </select>
                    </div>
                    <textarea x-model="form.details" @input="renderWorkspacePreview()" rows="4"
                        placeholder="أدخل محتويات العلبة أو لائحة مرقمة بأسماء الموظفين / المتقاعدين..."
                        class="pro-input leading-relaxed"></textarea>

                    <div class="mt-2 px-3 py-1.5 rounded-xl border text-[11px] font-bold flex items-center justify-between gap-2"
                         :class="fitStatus.status==='overflow' ? 'bg-red-50 dark:bg-red-950/60 border-red-300 dark:border-red-800 text-red-800 dark:text-red-300' : (fitStatus.status==='adjusted' ? 'bg-amber-50 dark:bg-amber-950/50 border-amber-300 dark:border-amber-800 text-amber-900 dark:text-amber-300' : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300')">
                        <span x-text="fitStatus.message"></span>
                        <span class="text-[10px] px-2 py-0.5 rounded-md bg-white/80 dark:bg-slate-900/70 border border-current shrink-0" x-text="fitStatus.badge"></span>
                    </div>
                </div>

                <!-- Color Picker & Format -->
                <div class="space-y-3 pt-1">
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-bold text-slate-600 dark:text-slate-300">لون التصنيف</label>
                            <span class="text-[11px] font-extrabold text-emerald-600 dark:text-emerald-400" x-text="activeColorName"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="(theme, key) in colorThemes" :key="key">
                                <button type="button" @click="selectColor(key)" :title="theme.name"
                                    class="w-6 h-6 rounded-full transition"
                                    :style="`background:${theme.bg}; ${form.color===key ? 'box-shadow: 0 0 0 2px #fff, 0 0 0 4px ' + theme.bg : 'opacity:0.75'}`"></button>
                            </template>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-full px-2.5 py-0.5 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                <input type="color" x-model="form.custom_hex" @input="selectCustomColor($event.target.value)" class="w-4 h-4 border-0 p-0 bg-transparent cursor-pointer">
                                <span>مخصص</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="pro-label">شكل وحجم الملصق</label>
                        <select x-model="form.format" @change="renderWorkspacePreview()" class="pro-select">
                            <option value="spine-wide">كعب علبة أرشيف عريض (95×275mm - 2 في الصفحة)</option>
                            <option value="spine-narrow">كعب كرونو ضيق (65×275mm - 3 في الصفحة A4)</option>
                            <option value="cover-a5">ملصق واجهة ملف كبير (190×135mm - نصف صفحة A5)</option>
                            <option value="cover-full">ملصق واجهة ملف كامل (190×275mm - صفحة A4)</option>
                            <option value="custom">قياس مخصص (بالمليمتر mm)</option>
                        </select>
                    </div>

                    <div x-show="form.format === 'custom'" class="bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-xl p-3 space-y-2" style="display: none;">
                        <div class="flex items-center justify-between text-xs font-bold text-amber-900 dark:text-amber-300">
                            <span>أبعاد مخصصة (mm)</span>
                            <span class="bg-amber-100 dark:bg-amber-900/60 px-2 py-0.5 rounded text-[10px]" x-text="customFitLabel"></span>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="pro-label">العرض (mm)</label>
                                <input type="number" x-model="form.custom_width_mm" @input="renderWorkspacePreview()" min="25" max="200" class="pro-input py-1 text-center">
                            </div>
                            <div>
                                <label class="pro-label">الارتفاع (mm)</label>
                                <input type="number" x-model="form.custom_height_mm" @input="renderWorkspacePreview()" min="25" max="285" class="pro-input py-1 text-center">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-2 flex gap-2">
                    <button type="button" @click="addToQueue()" class="flex-1 bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-500 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition shadow-sm">
                        + إضافة إلى قائمة الطباعة المجمعة
                    </button>
                    <button type="button" @click="resetForm()" class="pro-btn-secondary py-2.5 px-3.5 text-xs">مسح</button>
                </div>
            </div>

            <!-- 3. Enhanced Reorderable Print Queue -->
            <div class="pro-card p-4">
                <div class="flex items-center justify-between mb-2.5">
                    <h2 class="font-extrabold text-slate-900 dark:text-white text-xs sm:text-sm flex items-center gap-2">
                        <span class="w-1.5 h-5 bg-amber-500 rounded-full"></span>
                        <span>قائمة الطباعة المجمعة (<span x-text="queue.length"></span>)</span>
                    </h2>
                    <button type="button" x-show="queue.length > 0" @click="clearQueue()" class="text-xs text-red-600 dark:text-red-400 hover:underline font-bold">حذف الكل</button>
                </div>

                <div x-show="queue.length === 0" class="text-center py-5 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 text-xs text-slate-400">
                    القائمة فارغة — يتم عرض المعاينة المباشرة للملصق الحالي.
                </div>

                <div x-show="queue.length > 0" class="space-y-2 max-h-64 overflow-y-auto">
                    <template x-for="(item, idx) in queue" :key="item._uid">
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/70 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-3 h-3 rounded-full shrink-0" :style="`background:${item.color==='custom' ? item.custom_hex : (colorThemes[item.color]?.bg || '#047857')}`"></span>
                                <div class="truncate">
                                    <p class="font-bold text-slate-900 dark:text-white truncate" x-text="item.title_ar"></p>
                                    <p class="text-[10px] text-slate-500 dark:text-slate-400" x-text="`${item.box_label} • ${item.year} • ${formatLabels[item.format] || item.format}`"></p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0 text-[11px] font-bold">
                                <button type="button" @click="moveQueueItem(idx, -1)" class="px-1.5 py-1 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-lg text-slate-600 dark:text-slate-300" title="أعلى">↑</button>
                                <button type="button" @click="moveQueueItem(idx, 1)" class="px-1.5 py-1 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-lg text-slate-600 dark:text-slate-300" title="أسفل">↓</button>
                                <button type="button" @click="editQueueItem(idx)" class="px-1.5 py-1 hover:bg-blue-100 dark:hover:bg-blue-900/50 rounded-lg text-blue-600 dark:text-blue-400" title="تعديل">تعديل</button>
                                <button type="button" @click="duplicateQueueItem(idx)" class="px-1.5 py-1 hover:bg-slate-200 dark:hover:bg-slate-700 rounded-lg text-slate-600 dark:text-slate-300" title="تكرار">نسخ</button>
                                <button type="button" @click="removeFromQueue(idx)" class="px-1.5 py-1 hover:bg-red-100 dark:hover:bg-red-900/50 text-red-600 dark:text-red-400 rounded-lg" title="حذف">✕</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        <!-- Live A4 Preview Sheet (Always Crisp White Paper Surface) -->
        <section class="xl:col-span-7 flex flex-col items-center">
            <div class="w-full flex items-center justify-between mb-3 px-1">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs sm:text-sm font-extrabold text-slate-700 dark:text-slate-200">معاينة حية لورقة الطباعة (A4)</span>
                </div>
                <span class="text-xs font-bold px-3 py-1 rounded-full"
                      :class="queue.length > 0 ? 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300' : 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                      x-text="queue.length > 0 ? `وضع الطباعة المجمعة (${queue.length} ملصقات)` : 'وضع المعاينة المباشرة'"></span>
            </div>

            <div class="w-full flex justify-center overflow-x-auto pb-8 pt-4 px-4 rounded-2xl bg-slate-200/70 dark:bg-slate-900/80 border border-slate-300/70 dark:border-slate-800">
                <div class="paper-surface shadow-2xl border border-slate-300 w-[210mm] min-h-[297mm] p-[8mm] box-border shrink-0"
                     :class="inkSaver ? 'ink-saver-mode' : ''">
                    <div x-ref="workspaceCanvas" class="w-full h-full"></div>
                </div>
            </div>
        </section>
    </div>

    <!-- Hidden Form for Temp mPDF Download -->
    <form x-ref="tempPdfForm" method="POST" action="{{ route('designer.pdf') }}" target="_blank" class="hidden">
        @csrf
        <input type="hidden" name="items_json">
        <input type="hidden" name="margin_mm">
        <input type="hidden" name="ink_saver">
        <input type="hidden" name="show_cut_guides">
    </form>

    <!-- Full-Screen Print & PDF Export Modal -->
    <div x-show="printModalOpen" class="print-only-root fixed inset-0 z-50 flex flex-col" style="display: none;">
        <div class="no-print fixed inset-0 bg-slate-950/90 backdrop-blur-xs" @click="closePrintModal()"></div>

        <div class="no-print relative z-10 bg-slate-900 text-white border-b border-slate-800 px-4 py-3 shadow-lg">
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-extrabold">معاينة الطباعة والتسجيل في الأرشيف (MySQL + A4 PDF)</h3>
                    <p x-ref="printSummaryText" class="text-xs text-emerald-400 font-semibold"></p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" x-model="batchName" placeholder="اسم دفعة الطباعة (اختياري)"
                        class="bg-slate-800 border border-slate-700 rounded-xl px-3 py-1.5 text-white text-xs outline-none w-44">

                    <label class="inline-flex items-center gap-1.5 bg-slate-800 px-2.5 py-1.5 rounded-xl border border-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="showCutGuides" @change="renderPrintModalHtml()" class="rounded text-emerald-500">
                        <span>خطوط القص</span>
                    </label>

                    <label class="inline-flex items-center gap-1.5 bg-slate-800 px-2.5 py-1.5 rounded-xl border border-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="inkSaver" @change="renderPrintModalHtml()" class="rounded text-emerald-500">
                        <span>توفير الحبر B&W</span>
                    </label>

                    <select x-model.number="printMarginMm" @change="renderPrintModalHtml()" class="bg-slate-800 text-white font-bold rounded-xl px-2.5 py-1.5 border border-slate-700">
                        <option value="4">هامش 4mm</option>
                        <option value="8">هامش 8mm</option>
                        <option value="12">هامش 12mm</option>
                    </select>

                    <button type="button" @click="commitAndAction('print')" :disabled="committing"
                        class="bg-emerald-600 hover:bg-emerald-500 disabled:opacity-50 text-white font-extrabold px-3.5 py-2 rounded-xl shadow transition">
                        <span x-text="committing ? 'جاري الحفظ...' : 'حفظ بالأرشيف وطباعة A4'"></span>
                    </button>

                    <button type="button" @click="commitAndAction('pdf')" :disabled="committing"
                        class="bg-blue-600 hover:bg-blue-500 disabled:opacity-50 text-white font-extrabold px-3.5 py-2 rounded-xl shadow transition">
                        حفظ وتحميل PDF رسمي
                    </button>

                    <button type="button" @click="quickPrintWithoutSaving()" class="bg-slate-700 hover:bg-slate-600 text-white font-bold px-2.5 py-2 rounded-xl">
                        طباعة فقط
                    </button>

                    <button type="button" @click="exportTempPdf()" class="bg-slate-700 hover:bg-slate-600 text-white font-bold px-2.5 py-2 rounded-xl">
                        PDF مؤقت
                    </button>

                    <button type="button" @click="closePrintModal()" class="bg-red-600 hover:bg-red-500 text-white font-bold px-3 py-2 rounded-xl">
                        إغلاق
                    </button>
                </div>
            </div>
        </div>

        <div x-ref="printModalPages" class="paper-surface relative z-10 flex-1 overflow-y-auto p-6 flex flex-col items-center gap-6 bg-transparent" style="background: transparent !important;"></div>
    </div>
</div>
@endsection
