@extends('layouts.dms')
@section('title', 'إدارة الأيقونات')

@section('content')
<div class="mb-5 flex items-center justify-between">
    <h1 class="text-xl font-bold">🎨 إدارة الأيقونات</h1>
</div>

<form method="POST" action="{{ route('icons.store') }}" enctype="multipart/form-data"
      class="mb-6 flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4">
    @csrf
    <div>
        <label class="mb-1 block text-sm">اسم الأيقونة</label>
        <input type="text" name="name" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    </div>
    <div>
        <label class="mb-1 block text-sm">الصورة (PNG / JPG / WEBP، حتى 512KB)</label>
        <input type="file" name="image" accept=".png,.jpg,.jpeg,.webp" required class="text-sm">
    </div>
    <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">➕ رفع</button>
</form>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @forelse ($allIcons as $icon)
        <div class="space-y-3 rounded-xl border bg-white p-4">
            <div class="flex items-center gap-3">
                <img src="{{ $icon->url }}" alt="{{ $icon->name }}" class="h-12 w-12 object-contain">
                <div class="text-xs text-slate-400">
                    مستخدمة في {{ $icon->files_count }} ملف و {{ $icon->folders_count }} فولدر
                </div>
            </div>

            <form method="POST" action="{{ route('admin.icons.update', $icon) }}" class="flex gap-2">
                @csrf @method('PUT')
                <input type="text" name="name" value="{{ $icon->name }}" required
                       class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                <button class="rounded-lg border px-3 py-1.5 text-sm hover:bg-slate-100">حفظ</button>
            </form>

            <form method="POST" action="{{ route('admin.icons.destroy', $icon) }}"
                  onsubmit="return confirm('حذف الأيقونة؟ الملفات اللي بتستخدمها هترجع للأيقونة الافتراضية.')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:underline">🗑️ حذف</button>
            </form>
        </div>
    @empty
        <div class="col-span-full rounded-xl border-2 border-dashed py-16 text-center text-slate-400">لسه مفيش أيقونات</div>
    @endforelse
</div>
@endsection
