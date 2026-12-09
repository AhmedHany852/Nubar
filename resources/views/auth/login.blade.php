<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $textDirection ?? 'rtl' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php
        $appName = \App\Models\Setting::appName();
        $logoUrl = \App\Models\Setting::logoUrl();
        $primary = \App\Models\Setting::primaryColor();
        $primaryHover = \App\Models\Setting::primaryHoverColor();
        $email = \App\Models\Setting::read('company_email', '');
        $phone = \App\Models\Setting::read('company_phone', '');
    @endphp
    <title>{{ __('تسجيل الدخول') }} · {{ $appName }}</title>
    @if ($logoUrl)
        <link rel="icon" href="{{ $logoUrl }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: {{ app()->getLocale() === 'ar' ? "'Cairo', sans-serif" : "'Plus Jakarta Sans', 'Cairo', sans-serif" }}; }
        .btn-brand { background-color: {{ $primary }}; color: #fff; }
        .btn-brand:hover { background-color: {{ $primaryHover }}; }
    </style>
</head>
<body class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 p-4">

    <div class="mb-3 flex w-full max-w-sm justify-end">
        @include('partials.locale-switcher')
    </div>

    <form method="POST" action="{{ route('login') }}" class="w-full max-w-sm space-y-5 rounded-2xl bg-white p-8 shadow-xl">
        @csrf
        <div class="text-center">
            @if ($logoUrl)
                <img src="{{ $logoUrl }}" alt="{{ $appName }}" class="mx-auto h-16 w-auto max-w-[180px] object-contain">
            @else
                <div class="text-5xl">🗂️</div>
            @endif
            <h1 class="mt-3 text-xl font-bold text-slate-900">{{ $appName }}</h1>
            <p class="text-sm text-slate-400">{{ __('سجّل دخولك للمتابعة') }}</p>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
        @endif

        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('الإيميل') }}</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus dir="ltr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-slate-500 focus:outline-none">
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('كلمة السر') }}</label>
            <input type="password" name="password" required dir="ltr"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-slate-500 focus:outline-none">
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1"> {{ __('تذكّرني') }}
        </label>

        <button class="btn-brand w-full rounded-lg py-2.5 font-semibold">{{ __('دخول') }}</button>

        <p class="text-center text-xs text-slate-400">{{ __('نسيت كلمة السر؟ كلّم الادمن يعيّنها لك.') }}</p>

        @if ($email || $phone)
            <div class="border-t pt-3 text-center text-xs text-slate-500 space-y-1">
                @if ($email)
                    <div dir="ltr">✉️ {{ $email }}</div>
                @endif
                @if ($phone)
                    <div dir="ltr">📞 {{ $phone }}</div>
                @endif
            </div>
        @endif
    </form>
</body>
</html>
