<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل الدخول · {{ \App\Models\Setting::appName() }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body{font-family:'Cairo',sans-serif}</style>
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-slate-100 to-indigo-100 p-4">
    <form method="POST" action="{{ route('login') }}" class="w-full max-w-sm space-y-5 rounded-2xl bg-white p-8 shadow-xl">
        @csrf
        <div class="text-center">
            <div class="text-5xl">🗂️</div>
            <h1 class="mt-2 text-xl font-bold">{{ \App\Models\Setting::appName() }}</h1>
            <p class="text-sm text-slate-400">سجّل دخولك للمتابعة</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div>
            <label class="mb-1 block text-sm font-semibold">الإيميل</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">كلمة السر</label>
            <input type="password" name="password" required dir="ltr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-indigo-500 focus:outline-none">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1"> فكّرني
        </label>

        <button class="w-full rounded-lg bg-indigo-600 py-2.5 font-semibold text-white hover:bg-indigo-700">دخول</button>

        <p class="text-center text-xs text-slate-400">نسيت كلمة السر؟ كلّم الادمن يعيّنها لك.</p>
    </form>
</body>
</html>
