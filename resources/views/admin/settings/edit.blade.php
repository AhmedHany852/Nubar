@extends('layouts.dms')
@section('title', 'الإعدادات')

@section('content')
<h1 class="mb-5 text-xl font-bold">⚙️ إعدادات النظام</h1>

<form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-xl space-y-5 rounded-2xl border bg-white p-6">
    @csrf @method('PUT')

    <div>
        <label class="mb-1 block text-sm font-semibold">اسم النظام (بيظهر في الشريط الجانبي وصفحة الدخول)</label>
        <input type="text" name="app_name" value="{{ old('app_name', $appName) }}" required maxlength="100"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">أقصى حجم للملف (ميجابايت)</label>
        <input type="number" name="max_upload_mb" value="{{ old('max_upload_mb', $maxMb) }}" min="1" max="2048" required
               class="w-40 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <p class="mt-1 text-xs text-slate-400">
            حد PHP الحالي على السيرفر: <b dir="ltr">{{ $phpLimit }}</b>.
            لو أقل من اللي كتبته، زوّد <code dir="ltr">upload_max_filesize</code> و <code dir="ltr">post_max_size</code> في php.ini.
        </p>
    </div>

    <div>
        <label class="mb-1 block text-sm font-semibold">الامتدادات المسموح برفعها (مفصولة بفاصلة)</label>
        <textarea name="allowed_extensions" rows="3" required dir="ltr"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('allowed_extensions', $extensions) }}</textarea>
        <p class="mt-1 text-xs text-slate-400">
            ممنوعة دايماً لأسباب أمنية: <span dir="ltr">{{ implode(', ', $forbidden) }}</span>
        </p>
    </div>

    <button class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">حفظ الإعدادات</button>
</form>
@endsection
