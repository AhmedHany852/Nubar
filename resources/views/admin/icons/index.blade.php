@extends('layouts.dms')
@section('title', __('إدارة الأيقونات'))

@section('content')
<div class="mb-5 flex items-center justify-between">
    <h1 class="text-xl font-bold">🎨 {{ __('إدارة الأيقونات') }}</h1>
</div>

<form method="POST" action="{{ route('icons.store') }}" enctype="multipart/form-data"
      class="mb-6 grid items-end gap-3 rounded-xl border bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
    @csrf
    <div>
        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم الأيقونة (عربي)') }} <span class="text-rose-500">*</span></label>
        <input type="text" name="name" required class="dms-input">
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('اسم الأيقونة (إنجليزي)') }}</label>
        <input type="text" name="name_en" dir="ltr" placeholder="Icon name in English" class="dms-input">
    </div>
    <div>
        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ __('الصورة (PNG / JPG / WEBP، حتى 512KB)') }}</label>
        <input type="file" name="image" accept=".png,.jpg,.jpeg,.webp" required class="text-sm">
    </div>
    <button class="btn-brand h-10 rounded-lg px-4 text-sm font-semibold">➕ {{ __('رفع') }}</button>
</form>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @forelse ($allIcons as $icon)
        <div class="space-y-3 rounded-xl border bg-white p-4">
            <div class="flex items-center gap-3">
                <img src="{{ $icon->url }}" alt="{{ $icon->display_name }}" class="h-12 w-12 object-contain">
                <div class="text-xs text-slate-400">
                    {{ $icon->files_count }} {{ __('ملف') }} · {{ $icon->folders_count }} {{ __('فولدر') }}
                </div>
            </div>
            <form method="POST" action="{{ route('admin.icons.update', $icon) }}" class="space-y-2">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $icon->name }}" required placeholder="{{ __('الاسم (عربي)') }}"
                       class="dms-input h-9 text-xs">
                <input type="text" name="name_en" value="{{ $icon->name_en }}" dir="ltr" placeholder="{{ __('الاسم (إنجليزي)') }}"
                       class="dms-input h-9 text-xs">
                <button class="w-full rounded-lg border px-3 py-1.5 text-xs font-semibold hover:bg-slate-100">{{ __('حفظ') }}</button>
            </form>
            <form method="POST" action="{{ route('admin.icons.destroy', $icon) }}"
                  onsubmit="return confirm(@js(__('حذف الأيقونة؟ الملفات اللي بتستخدمها هترجع للأيقونة الافتراضية.')))">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:underline">🗑️ {{ __('حذف') }}</button>
            </form>
        </div>
    @empty
        <div class="col-span-full rounded-xl border-2 border-dashed py-16 text-center text-slate-400">{{ __('لسه مفيش أيقونات') }}</div>
    @endforelse
</div>
@endsection
