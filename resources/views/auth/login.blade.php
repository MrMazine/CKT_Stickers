<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول • منصة الأرشيف الجماعي - جماعة قصبة تادلة</title>
    <script>
        (function () {
            const saved = localStorage.getItem('ckt_theme');
            const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
            if (saved === 'dark' || (!saved && prefersDark)) document.documentElement.classList.add('dark');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            this.darkMode = !this.darkMode;
            document.documentElement.classList.toggle('dark', this.darkMode);
            localStorage.setItem('ckt_theme', this.darkMode ? 'dark' : 'light');
        }
    }"
    class="min-h-screen bg-slate-100 dark:bg-slate-950 text-slate-800 dark:text-slate-100 flex items-center justify-center p-4 transition-colors">

    <!-- Theme Switcher Floating Top Left -->
    <button type="button" @click="toggleTheme()"
        class="fixed top-4 left-4 inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm text-xs font-bold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
        <svg x-show="darkMode" class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" style="display: none;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        <svg x-show="!darkMode" class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
        <span x-text="darkMode ? 'الوضع النهاري' : 'الوضع الليلي'"></span>
    </button>

    <div class="w-full max-w-4xl grid grid-cols-1 md:grid-cols-12 bg-white dark:bg-slate-900 rounded-3xl shadow-elevated border border-slate-200/80 dark:border-slate-800 overflow-hidden">
        <!-- Institutional Identity Side -->
        <div class="md:col-span-5 bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 text-white p-8 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -bottom-16 -left-16 w-52 h-52 rounded-full bg-emerald-500/10 blur-2xl"></div>
            <div class="relative z-10">
                <div class="w-14 h-14 rounded-2xl bg-white/10 border border-emerald-400/30 flex items-center justify-center mb-5">
                    <svg viewBox="0 0 64 64" class="w-10 h-10" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="32" cy="32" r="28" stroke="#10b981" stroke-width="3" fill="white"/>
                        <polygon points="32,11 37.5,27.5 55,27.5 40.8,37.8 46.2,54 32,43.8 17.8,54 23.2,37.8 9,27.5 26.5,27.5" stroke="#b91c1c" stroke-width="3" fill="none"/>
                    </svg>
                </div>
                <p class="admin-header-font text-sm text-emerald-300 leading-relaxed">المملكة المغربية • وزارة الداخلية<br>عمالة إقليم بني ملال</p>
                <h1 class="text-2xl font-extrabold mt-2">جماعة قصبة تادلة</h1>
                <p class="text-xs text-slate-300 mt-2 leading-relaxed">المنصة الرقمية المتكاملة لتدبير الأرشيف المادي، توليد الملصقات الإدارية، وتتبع الإعارات وفق مقتضيات القانون 69.99.</p>
            </div>

            <div class="relative z-10 mt-8 pt-4 border-t border-white/10 space-y-1.5 text-[11px] text-slate-300">
                <div class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span><span>توليد ملصقات A4 / PDF دقيقة مع رموز QR</span></div>
                <div class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span><span>فهرسة وبحث فوري في قاعدة بيانات MySQL</span></div>
                <div class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span><span>دليل عملي لتنظيم قاعات الأرشيف والرفوف</span></div>
            </div>
        </div>

        <!-- Login Form Side -->
        <div class="md:col-span-7 p-8 flex flex-col justify-center">
            <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">تسجيل الدخول إلى المنصة</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">أدخل بيانات حسابك المهني للوصول إلى مصمم الملصقات وسجل الأرشيف.</p>

            <form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-4">
                @csrf

                @if($errors->any())
                    <div class="bg-red-50 dark:bg-red-950/60 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 rounded-xl px-3.5 py-2.5 text-xs font-bold">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div>
                    <label class="pro-label">البريد الإلكتروني المهني</label>
                    <input type="email" name="email" value="{{ old('email', 'admin@ckt.ma') }}" required autofocus class="pro-input py-2.5 text-sm" dir="ltr">
                </div>

                <div>
                    <label class="pro-label">كلمة المرور</label>
                    <input type="password" name="password" value="{{ app()->isLocal() ? 'password' : '' }}" required class="pro-input py-2.5 text-sm" dir="ltr">
                </div>

                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 dark:text-slate-300 cursor-pointer">
                    <input type="checkbox" name="remember" checked class="rounded text-emerald-600 focus:ring-emerald-500">
                    <span>تذكر جلسة الدخول على هذا الحاسوب</span>
                </label>

                <button type="submit" class="pro-btn-primary w-full py-3 text-sm">
                    <span>دخول إلى المنصة</span>
                    <svg class="w-4 h-4 rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>

                @if(app()->isLocal())
                    <div class="mt-4 bg-slate-50 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
                        <p class="font-extrabold text-slate-800 dark:text-white">حسابات تجريبية (كلمة المرور: <code class="text-emerald-700 dark:text-emerald-400 font-bold">password</code>)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-1 pt-1">
                            <div>مدير: <code dir="ltr">admin@ckt.ma</code></div>
                            <div>أرشيف: <code dir="ltr">archive@ckt.ma</code></div>
                            <div>مصلحة: <code dir="ltr">rh@ckt.ma</code></div>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </div>
</body>
</html>
