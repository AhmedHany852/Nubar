@extends('layouts.dms')

@section('title', $folder ? $folder->name : 'الرئيسية')

@section('content')
@php $isAdmin = auth()->user()->isAdmin(); @endphp
<div x-data="{
        canEdit: @js($canEdit),
        dragging: false, newFolder: false,
        drop(e) {
            this.dragging = false;
            if (!this.canEdit || !e.dataTransfer.files.length) return;
            const dt = new DataTransfer();
            [...e.dataTransfer.files].forEach(f => dt.items.add(f));
            this.$refs.input.files = dt.files;
            this.$refs.uploadForm.submit();
        }
     }"
     @dragover.prevent="dragging = canEdit" @dragleave.prevent="dragging = false" @drop.prevent="drop($event)"
     class="relative min-h-[60vh]">

    {{-- Breadcrumb + أدوات --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap items-center gap-1 text-sm text-slate-500">
            <a href="{{ route('folders.show') }}" class="hover:text-indigo-600">{{ $isAdmin ? 'الرئيسية' : 'المشاركة معي' }}</a>
            @foreach ($breadcrumbs as $crumb)
                <span>›</span>
                <a href="{{ route('folders.show', $crumb) }}"
                   class="{{ $loop->last ? 'font-semibold text-slate-800' : 'hover:text-indigo-600' }}">{{ $crumb->name }}</a>
            @endforeach
        </nav>

        <div class="flex flex-wrap gap-2">
            @if ($isAdmin && $folder)
                <a href="{{ route('admin.permissions.edit', ['folder', $folder->id]) }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-100">🔐 صلاحيات الفولدر</a>
            @endif

            @if ($canEdit)
                <button @click="newFolder = true"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-100">📁 فولدر جديد</button>

                <form x-ref="uploadForm" method="POST" action="{{ route('files.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
                    <input x-ref="input" type="file" name="files[]" multiple class="hidden" @change="$refs.uploadForm.submit()">
                    <button type="button" @click="$refs.input.click()"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">⬆️ رفع ملفات</button>
                </form>
            @endif
        </div>
    </div>

    {{-- منطقة السحب والإفلات --}}
    <div x-show="dragging" x-cloak
         class="absolute inset-0 z-10 flex items-center justify-center rounded-2xl border-4 border-dashed border-indigo-400 bg-indigo-50/90 text-xl font-bold text-indigo-700">
        أفلت الملفات هنا للرفع 📂
    </div>

    {{-- الفولدرات --}}
    @if ($folders->isNotEmpty())
        <h2 class="mb-3 text-sm font-semibold text-slate-500">الفولدرات</h2>
        <div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
            @foreach ($folders as $f)
                @php $manage = $isAdmin || auth()->user()->can('update', $f); @endphp
                <div x-data="{ menu: false }" @click.outside="menu = false"
                     class="relative rounded-xl border bg-white p-4 transition hover:shadow-md">
                    <a href="{{ route('folders.show', $f) }}" class="flex flex-col items-center gap-2 text-center">
                        @include('partials.item-icon', ['model' => $f, 'type' => 'folder'])
                        <span class="line-clamp-2 break-words text-sm font-semibold">{{ $f->name }}</span>
                    </a>

                    @if ($manage)
                        <button @click="menu = !menu" class="absolute start-2 top-2 rounded px-2 text-slate-400 hover:bg-slate-100">⋮</button>
                        <div x-show="menu" x-cloak class="absolute start-2 top-9 z-20 w-48 overflow-hidden rounded-lg border bg-white text-sm shadow-lg">
                            <form method="POST" action="{{ route('folders.rename', $f) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="new_name">
                                <button type="button"
                                        @click="const n = prompt('الاسم الجديد:', @js($f->name)); if (n) { $el.form.elements['new_name'].value = n; $el.form.submit(); }"
                                        class="block w-full px-3 py-2 text-start hover:bg-slate-100">✏️ إعادة تسمية</button>
                            </form>
                            <button @click="$store.mover.show('{{ route('folders.move', $f) }}'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">📦 نقل</button>
                            <button @click="$store.picker.show('{{ route('folders.icon', $f) }}'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">🎨 تغيير الأيقونة</button>
                            @if ($isAdmin)
                                <a href="{{ route('admin.permissions.edit', ['folder', $f->id]) }}"
                                   class="block px-3 py-2 hover:bg-slate-100">🔐 الصلاحيات</a>
                            @endif
                            <form method="POST" action="{{ route('folders.destroy', $f) }}"
                                  onsubmit="return confirm('نقل الفولدر وكل محتواه لسلة المحذوفات؟')">
                                @csrf @method('DELETE')
                                <button class="block w-full px-3 py-2 text-start text-red-600 hover:bg-red-50">🗑️ حذف</button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    {{-- الملفات --}}
    @if ($files->isNotEmpty())
        <h2 class="mb-3 text-sm font-semibold text-slate-500">الملفات</h2>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
            @foreach ($files as $file)
                @php
                    $manage  = $isAdmin || auth()->user()->can('update', $file);
                    $viewable = $file->isViewable();
                @endphp
                <div x-data="{ menu: false }" @click.outside="menu = false"
                     class="relative rounded-xl border bg-white p-4 transition hover:shadow-md">
                    <a href="{{ route('files.download', $file) }}"
                       @if ($viewable) @click.prevent="$store.viewer.show(@js($file->viewerPayload()))" @endif
                       class="flex flex-col items-center gap-2 text-center">
                        @include('partials.item-icon', ['model' => $file, 'type' => 'file'])
                        <span class="line-clamp-2 break-all text-sm font-semibold">{{ $file->name }}</span>
                        <span class="text-xs text-slate-400">{{ $file->size_for_humans }}</span>
                    </a>

                    <button @click="menu = !menu" class="absolute start-2 top-2 rounded px-2 text-slate-400 hover:bg-slate-100">⋮</button>
                    <div x-show="menu" x-cloak class="absolute start-2 top-9 z-20 w-48 overflow-hidden rounded-lg border bg-white text-sm shadow-lg">
                        @if ($viewable)
                            <button @click="$store.viewer.show(@js($file->viewerPayload())); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">👁️ معاينة</button>
                        @endif
                        <a href="{{ route('files.download', $file) }}" class="block px-3 py-2 hover:bg-slate-100">⬇️ تحميل</a>

                        @if ($manage)
                            <form method="POST" action="{{ route('files.rename', $file) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="new_name">
                                <button type="button"
                                        @click="const n = prompt('الاسم الجديد:', @js($file->name)); if (n) { $el.form.elements['new_name'].value = n; $el.form.submit(); }"
                                        class="block w-full px-3 py-2 text-start hover:bg-slate-100">✏️ إعادة تسمية</button>
                            </form>
                            <button @click="$store.mover.show('{{ route('files.move', $file) }}'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">📦 نقل</button>
                            <button @click="$store.picker.show('{{ route('files.icon', $file) }}'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">🎨 تغيير الأيقونة</button>
                        @endif
                        @if ($isAdmin)
                            <a href="{{ route('admin.permissions.edit', ['file', $file->id]) }}"
                               class="block px-3 py-2 hover:bg-slate-100">🔐 الصلاحيات</a>
                        @endif
                        @if ($manage)
                            <form method="POST" action="{{ route('files.destroy', $file) }}"
                                  onsubmit="return confirm('نقل الملف لسلة المحذوفات؟')">
                                @csrf @method('DELETE')
                                <button class="block w-full px-3 py-2 text-start text-red-600 hover:bg-red-50">🗑️ حذف</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($folders->isEmpty() && $files->isEmpty())
        <div class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 py-20 text-slate-400">
            <div class="mb-3 text-6xl">📂</div>
            @if ($folder || $isAdmin)
                <p class="font-semibold">الفولدر فاضي</p>
                @if ($canEdit) <p class="text-sm">اسحب ملفات هنا أو اضغط «رفع ملفات»</p> @endif
            @else
                <p class="font-semibold">لسه مفيش حاجة اتشاركت معاك</p>
                <p class="text-sm">كلم الادمن يديك صلاحية على الفولدرات اللي محتاجها</p>
            @endif
        </div>
    @endif

    {{-- مودال فولدر جديد --}}
    @if ($canEdit)
    <div x-show="newFolder" x-cloak @keydown.escape.window="newFolder = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
        <form method="POST" action="{{ route('folders.store') }}" @click.outside="newFolder = false"
              class="w-full max-w-sm space-y-4 rounded-2xl bg-white p-6 shadow-xl">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
            <h3 class="text-lg font-bold">📁 فولدر جديد</h3>
            <input type="text" name="name" required maxlength="255" placeholder="اسم الفولدر"
                   x-init="$watch('newFolder', v => v && $nextTick(() => $el.focus()))"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
            <div class="flex justify-end gap-2">
                <button type="button" @click="newFolder = false" class="rounded-lg px-4 py-2 text-sm hover:bg-slate-100">إلغاء</button>
                <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">إنشاء</button>
            </div>
        </form>
    </div>
    @endif
</div>

@include('partials.move-modal')
@include('partials.file-viewer')
@endsection
