@extends('layouts.dms')
@section('title', __('إعدادات الشركة'))

@section('content')
<h1 class="mb-5 text-xl font-bold">⚙️ {{ __('إعدادات الشركة والنظام') }}</h1>

<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data"
      x-data="{ color: @js(old('primary_color', $primaryColor)) }"
      class="max-w-3xl space-y-6 rounded-2xl border bg-white p-6">
    @csrf @method('PUT')

    <div class="space-y-4 border-b pb-6">
        <h2 class="text-base font-bold text-slate-800">🏢 {{ __('بيانات الشركة والهوية') }}</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('اسم الشركة (عربي)') }}</label>
                <input type="text" name="app_name" value="{{ old('app_name', $appName) }}" required maxlength="100"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('اسم الشركة (إنجليزي)') }}</label>
                <input type="text" name="app_name_en" value="{{ old('app_name_en', $appNameEn) }}" maxlength="100" dir="ltr"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('لوجو الشركة') }}</label>
            <div class="flex flex-wrap items-center gap-4">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo" class="h-14 w-auto rounded-lg border bg-slate-50 p-1 object-contain">
                @endif
                <input type="file" name="company_logo" accept=".png,.jpg,.jpeg,.webp" class="text-sm">
                @if ($logoUrl)
                    <label class="flex items-center gap-1.5 text-xs text-red-600">
                        <input type="checkbox" name="remove_logo" value="1"> {{ __('إزالة اللوجو الحالي') }}
                    </label>
                @endif
            </div>
            <p class="mt-1 text-xs text-slate-400">{{ __('يظهر في الشريط الجانبي وصفحة تسجيل الدخول وأيقونة المتصفح (PNG / JPG / WEBP حتى 2MB).') }}</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('إيميل التواصل') }}</label>
                <input type="email" name="company_email" value="{{ old('company_email', $companyEmail) }}" dir="ltr"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('رقم الهاتف') }}</label>
                <input type="text" name="company_phone" value="{{ old('company_phone', $companyPhone) }}" dir="ltr"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('الموقع الإلكتروني') }}</label>
                <input type="text" name="company_website" value="{{ old('company_website', $companyWebsite) }}" dir="ltr"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('العنوان') }}</label>
                <input type="text" name="company_address" value="{{ old('company_address', $companyAddress) }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>
    </div>

    <div class="space-y-4 border-b pb-6">
        <h2 class="text-base font-bold text-slate-800">🎨 {{ __('المظهر واللغة والبحث') }}</h2>

        <div>
            <label class="mb-2 block text-sm font-semibold">{{ __('اللون الأساسي للنظام') }}</label>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($colorPresets as $hex => $label)
                    <button type="button" @click="color = '{{ $hex }}'"
                            :class="color.toLowerCase() === '{{ $hex }}' ? 'ring-2 ring-offset-2 ring-slate-800' : ''"
                            style="background-color: {{ $hex }}"
                            class="h-8 w-8 rounded-lg border border-black/10" title="{{ $label }}"></button>
                @endforeach
                <input type="color" x-model="color" name="primary_color" class="h-9 w-14 cursor-pointer rounded border">
                <span class="rounded-lg px-3 py-1.5 text-xs font-semibold text-white" :style="'background:' + color">
                    {{ __('معاينة الزر') }}
                </span>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('اللغة الافتراضية') }}</label>
                <select name="default_locale" class="dms-select">
                    @foreach ($activeLanguages as $lang)
                        <option value="{{ $lang->code }}" @selected(old('default_locale', $defaultLocale) === $lang->code)>
                            {{ $lang->name }} ({{ $lang->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">{{ __('حساسية البحث الافتراضية') }}</label>
                <select name="search_sensitivity" class="dms-select">
                    <option value="fuzzy" @selected(old('search_sensitivity', $searchSensitivity) === 'fuzzy')>{{ __('ذكي (كلمات مشابهة وأخطاء كتابة)') }}</option>
                    <option value="balanced" @selected(old('search_sensitivity', $searchSensitivity) === 'balanced')>{{ __('متوازن (تجاهل الهمزات والتشكيل)') }}</option>
                    <option value="exact" @selected(old('search_sensitivity', $searchSensitivity) === 'exact')>{{ __('مطابقة تامة') }}</option>
                </select>
            </div>
        </div>
    </div>

    <div class="space-y-4">
        <h2 class="text-base font-bold text-slate-800">📤 {{ __('قواعد الرفع') }}</h2>
        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('أقصى حجم للملف (ميجابايت)') }}</label>
            <input type="number" name="max_upload_mb" value="{{ old('max_upload_mb', $maxMb) }}" min="1" max="2048" required
                   class="w-40 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <p class="mt-1 text-xs text-slate-400">
                {{ __('حد PHP الحالي على السيرفر:') }} <b dir="ltr">{{ $phpLimit }}</b>
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold">{{ __('الامتدادات المسموح برفعها (مفصولة بفاصلة)') }}</label>
            <textarea name="allowed_extensions" rows="3" required dir="ltr"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('allowed_extensions', $extensions) }}</textarea>
            <p class="mt-1 text-xs text-slate-400">
                {{ __('ممنوعة دايماً لأسباب أمنية:') }} <span dir="ltr">{{ implode(', ', $forbidden) }}</span>
            </p>
        </div>
    </div>

    <button class="btn-brand rounded-lg px-6 py-2.5 text-sm font-semibold">{{ __('حفظ الإعدادات') }}</button>
</form>
@endsection
