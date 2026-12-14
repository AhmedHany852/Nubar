@php
    $isAdmin = auth()->user()->isAdmin();
    $canManageRoot = $isAdmin || auth()->user()->hasPermission('files.root_manage');
    $canFilesAnalytics = auth()->user()->hasPermission('files.analytics');
    $canTreasury = auth()->user()->canAccessTreasury();
    $availableModules = \App\Models\Folder::accessibleModulesFor(auth()->user());
    $canChooseModule = count($availableModules) > 1 && ($folder || $canManageRoot || !empty(auth()->user()->accessibleNonArchiveModules()));
    $module = $module ?? \App\Models\Folder::MODULE_ARCHIVE;
    $isTreasuryArchive = $module === \App\Models\Folder::MODULE_TREASURY;
    $folderRoute = $isTreasuryArchive ? 'treasury.archive' : 'folders.show';
    $rootTitle = $isTreasuryArchive ? __('أرشيف الخزنة') : ($canManageRoot ? __('الملفات') : __('المشاركة معي'));
    $defaultModule = $isTreasuryArchive ? \App\Models\Folder::MODULE_TREASURY : ($folder?->module ?? \App\Models\Folder::MODULE_ARCHIVE);
    $canManageFolderPermissions = $folder && ($isAdmin || ((int) $folder->created_by === (int) auth()->id() && $canEdit));
@endphp
@extends('layouts.dms')
@section('title', $folder ? $folder->display_name : $rootTitle)

@section('content')

<div x-data="{
        canEdit: @js($canEdit),
        dragging: false,
        newFolder: false,
        uploadModal: false,
        uploadNames: [],
        uploadNameAr: '',
        uploadNameEn: '',
        renameOpen: false,
        renameAction: '',
        renameTitle: '',
        renameName: '',
        renameNameEn: '',
        openRename(ds) {
            this.renameAction = ds.action || '';
            this.renameTitle = ds.title || '';
            this.renameName = ds.name || '';
            this.renameNameEn = ds.nameEn || '';
            this.renameOpen = true;
            this.$nextTick(() => this.$refs.renameInput?.focus());
        },
        onUploadPick(e) {
            const list = [...e.target.files];
            this.uploadNames = list.map(f => f.name);
            if (list.length === 1) {
                const raw = list[0].name;
                const dot = raw.lastIndexOf('.');
                const base = dot > 0 ? raw.slice(0, dot) : raw;
                if (!this.uploadNameAr) this.uploadNameAr = base;
            } else {
                this.uploadNameAr = '';
                this.uploadNameEn = '';
            }
        },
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

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <nav class="flex flex-wrap items-center gap-1.5 text-sm text-slate-500">
            <a href="{{ route($folderRoute) }}" class="hover:text-brand {{ !$folder ? 'font-semibold text-slate-800' : '' }}">
                {{ $isTreasuryArchive ? '🗂️' : '📁' }} {{ $rootTitle }}
            </a>
            @foreach ($breadcrumbs as $crumb)
                <span>›</span>
                <a href="{{ route($folderRoute, $crumb) }}"
                   class="{{ $loop->last ? 'font-semibold text-slate-800' : 'hover:text-brand' }}">
                    {{ $crumb->display_name }}
                </a>
            @endforeach
            @if ($folder && ($folder->module ?? \App\Models\Folder::MODULE_ARCHIVE) !== \App\Models\Folder::MODULE_ARCHIVE)
                @php $crumbMod = \App\Models\Folder::moduleMeta($folder->module); @endphp
                <span class="ms-1 inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $crumbMod['badge'] }}">
                    {{ $crumbMod['icon'] }} {{ __($crumbMod['label']) }}
                </span>
            @endif
        </nav>

        <div class="flex flex-wrap gap-2">
            @if ($isTreasuryArchive)
                <a href="{{ route('folders.show', $folder) }}"
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm hover:bg-slate-100">📁 {{ __('كل الملفات') }}</a>
                <a href="{{ route('treasury.index') }}"
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm hover:bg-slate-100">📒 {{ __('يومية الخزنة') }}</a>
            @endif
            @if (!$folder && $canFilesAnalytics)
                <a href="{{ route('files.analytics') }}"
                   class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm hover:bg-slate-100">📊 {{ __('إحصائيات الملفات') }}</a>
            @endif
            @if ($canManageFolderPermissions)
                <a href="{{ route('admin.permissions.edit', ['folder', $folder->id]) }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-100">🔐 {{ __('صلاحيات الفولدر') }}</a>
            @endif
            @if ($canEdit)
                <button type="button" @click.stop="newFolder = true"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm hover:bg-slate-100">📁 {{ __('فولدر جديد') }}</button>
                <form x-ref="uploadForm" method="POST" action="{{ route('files.store') }}" enctype="multipart/form-data" class="hidden">
                    @csrf
                    <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
                    <input type="hidden" name="module" value="{{ $defaultModule }}">
                    <input x-ref="input" type="file" name="files[]" multiple>
                </form>
                <button type="button" @click.stop="uploadModal = true"
                        class="btn-brand rounded-lg px-4 py-2 text-sm font-semibold">⬆️ {{ __('رفع ملفات') }}</button>
            @endif
        </div>
    </div>

    <div x-show="dragging" x-cloak
         class="border-brand absolute inset-0 z-10 flex items-center justify-center rounded-2xl border-4 border-dashed bg-slate-100/90 text-xl font-bold text-slate-800">
        {{ __('أفلت الملفات هنا للرفع') }} 📂
    </div>

    @if ($folders->isNotEmpty())
        <h2 class="mb-3 text-sm font-semibold text-slate-500">{{ __('الفولدرات') }}</h2>
        <div class="mb-8 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
            @foreach ($folders as $f)
                @php
                    $manage = $isAdmin || auth()->user()->can('update', $f);
                    $canShareFolder = $isAdmin || ((int) $f->created_by === (int) auth()->id() && $manage);
                    $fModule = $f->module ?: \App\Models\Folder::MODULE_ARCHIVE;
                @endphp
                <div x-data="{ menu: false }" @click.outside="menu = false"
                     class="relative rounded-xl border bg-white p-4 transition hover:shadow-md">
                    <a href="{{ route($folderRoute, $f) }}" class="flex flex-col items-center gap-2 text-center">
                        @include('partials.item-icon', ['model' => $f, 'type' => 'folder'])
                        <span class="line-clamp-2 break-words text-sm font-semibold">{{ $f->display_name }}</span>
                        @if ($fModule !== \App\Models\Folder::MODULE_ARCHIVE)
                            @php $fModMeta = \App\Models\Folder::moduleMeta($fModule); @endphp
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-semibold {{ $fModMeta['badge'] }}">{{ $fModMeta['icon'] }} {{ __($fModMeta['label']) }}</span>
                        @endif
                    </a>
                    @if ($manage)
                        <button type="button" @click="menu = !menu" class="absolute start-2 top-2 rounded px-2 text-slate-400 hover:bg-slate-100">⋮</button>
                        <div x-show="menu" x-cloak class="absolute start-2 top-9 z-20 w-52 overflow-hidden rounded-lg border bg-white text-sm shadow-lg">
                            <button type="button"
                                    data-action="{{ route('folders.rename', $f) }}"
                                    data-title="{{ __('إعادة تسمية فولدر') }}"
                                    data-name="{{ $f->name }}"
                                    data-name-en="{{ $f->name_en ?? '' }}"
                                    @click.stop="openRename($el.dataset); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">✏️ {{ __('إعادة تسمية') }}</button>
                            <button type="button" @click="$store.mover.show('{{ route('folders.move', $f) }}', '{{ $fModule }}', 'folder'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">📦 {{ __('نقل / تعيين المديول') }}</button>
                            <button type="button" @click="$store.picker.show('{{ route('folders.icon', $f) }}'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">🎨 {{ __('تغيير الأيقونة') }}</button>
                            @if ($canShareFolder)
                                <a href="{{ route('admin.permissions.edit', ['folder', $f->id]) }}"
                                   class="block px-3 py-2 hover:bg-slate-100">🔐 {{ __('الصلاحيات') }}</a>
                            @endif
                            <form method="POST" action="{{ route('folders.destroy', $f) }}"
                                  onsubmit="return confirm(@js(__('نقل الفولدر وكل محتواه لسلة المحذوفات؟')))">
                                @csrf @method('DELETE')
                                <button class="block w-full px-3 py-2 text-start text-red-600 hover:bg-red-50">🗑️ {{ __('حذف') }}</button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($files->isNotEmpty())
        <h2 class="mb-3 text-sm font-semibold text-slate-500">{{ __('الملفات') }}</h2>
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-6">
            @foreach ($files as $file)
                @php
                    $manage = $isAdmin || auth()->user()->can('update', $file);
                    $canShareFile = $isAdmin || ((int) $file->uploaded_by === (int) auth()->id() && $manage);
                    $fileModule = $file->module ?: \App\Models\StoredFile::MODULE_ARCHIVE;
                    $viewable = $file->isViewable();
                @endphp
                <div x-data="{ menu: false }" @click.outside="menu = false"
                     class="relative rounded-xl border bg-white p-4 transition hover:shadow-md">
                    <a href="{{ route('files.download', $file) }}"
                       @if ($viewable) @click.prevent="$store.viewer.show(@js($file->viewerPayload()))" @endif
                       class="flex flex-col items-center gap-2 text-center">
                        @include('partials.item-icon', ['model' => $file, 'type' => 'file'])
                        <span class="line-clamp-2 break-all text-sm font-semibold">{{ $file->display_name }}</span>
                        <span class="text-xs text-slate-400">{{ $file->size_for_humans }}</span>
                        @if ($fileModule !== \App\Models\StoredFile::MODULE_ARCHIVE)
                            @php $fileModMeta = \App\Models\Folder::moduleMeta($fileModule); @endphp
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-semibold {{ $fileModMeta['badge'] }}">{{ $fileModMeta['icon'] }} {{ __($fileModMeta['label']) }}</span>
                        @endif
                    </a>
                    <button type="button" @click="menu = !menu" class="absolute start-2 top-2 rounded px-2 text-slate-400 hover:bg-slate-100">⋮</button>
                    <div x-show="menu" x-cloak class="absolute start-2 top-9 z-20 w-52 overflow-hidden rounded-lg border bg-white text-sm shadow-lg">
                        @if ($viewable)
                            <button type="button" @click="$store.viewer.show(@js($file->viewerPayload())); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">👁️ {{ __('معاينة') }}</button>
                        @endif
                        <a href="{{ route('files.download', $file) }}" class="block px-3 py-2 hover:bg-slate-100">⬇️ {{ __('تحميل') }}</a>
                        @if ($manage)
                            <button type="button"
                                    data-action="{{ route('files.rename', $file) }}"
                                    data-title="{{ __('إعادة تسمية ملف') }}"
                                    data-name="{{ $file->name }}"
                                    data-name-en="{{ $file->name_en ?? '' }}"
                                    @click.stop="openRename($el.dataset); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">✏️ {{ __('إعادة تسمية') }}</button>
                            <button type="button" @click="$store.mover.show('{{ route('files.move', $file) }}', '{{ $fileModule }}', 'file'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">📦 {{ __('نقل / تعيين المديول') }}</button>
                            <button type="button" @click="$store.picker.show('{{ route('files.icon', $file) }}'); menu = false"
                                    class="block w-full px-3 py-2 text-start hover:bg-slate-100">🎨 {{ __('تغيير الأيقونة') }}</button>
                        @endif
                        @if ($canShareFile)
                            <a href="{{ route('admin.permissions.edit', ['file', $file->id]) }}"
                               class="block px-3 py-2 hover:bg-slate-100">🔐 {{ __('الصلاحيات') }}</a>
                        @endif
                        @if ($manage)
                            <form method="POST" action="{{ route('files.destroy', $file) }}"
                                  onsubmit="return confirm(@js(__('نقل الملف لسلة المحذوفات؟')))">
                                @csrf @method('DELETE')
                                <button class="block w-full px-3 py-2 text-start text-red-600 hover:bg-red-50">🗑️ {{ __('حذف') }}</button>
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
            @if ($folder || $canManageRoot)
                <p class="font-semibold">{{ __('الفولدر فاضي') }}</p>
                @if ($canEdit) <p class="text-sm">{{ __('اسحب ملفات هنا أو اضغط «رفع ملفات»') }}</p> @endif
            @else
                <p class="font-semibold">{{ __('لسه مفيش حاجة اتشاركت معاك') }}</p>
                <p class="text-sm">{{ __('كلم الادمن يديك صلاحية على الفولدرات اللي محتاجها') }}</p>
            @endif
        </div>
    @endif

    @if ($canEdit)
    {{-- Create Folder Modal --}}
    <div x-show="newFolder" x-cloak @keydown.escape.window="newFolder = false" @click.self="newFolder = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('folders.store') }}"
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="parent_id" value="{{ $folder?->id }}">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">📁 {{ __('فولدر جديد') }}</h3>
                <button type="button" @click="newFolder = false"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الفولدر (عربي)') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required maxlength="255" placeholder="{{ __('اسم الفولدر') }}"
                           x-init="$watch('newFolder', v => v && $nextTick(() => $el.focus()))"
                           class="dms-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الفولدر (إنجليزي)') }}</label>
                    <input type="text" name="name_en" maxlength="255" dir="ltr" placeholder="Folder name in English"
                           class="dms-input">
                </div>
                @if ($canChooseModule)
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المديول المرتبط') }}</label>
                        <select name="module" class="dms-select">
                            @foreach ($availableModules as $modKey => $modMeta)
                                <option value="{{ $modKey }}" @selected($defaultModule === $modKey)>
                                    {{ $modMeta['icon'] }} {{ __($modMeta['label']) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="module" value="{{ $defaultModule }}">
                @endif
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                <button type="button" @click="newFolder = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('إنشاء') }}</button>
            </div>
        </form>
    </div>

    {{-- Upload Files Modal --}}
    <div x-show="uploadModal" x-cloak @keydown.escape.window="uploadModal = false" @click.self="uploadModal = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" action="{{ route('files.store') }}" enctype="multipart/form-data"
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
            @csrf
            <input type="hidden" name="folder_id" value="{{ $folder?->id }}">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900">⬆️ {{ __('رفع ملفات') }}</h3>
                <button type="button" @click="uploadModal = false"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اختر ملفات') }} <span class="text-rose-500">*</span></label>
                    <label class="flex h-10 cursor-pointer items-center justify-between gap-2 rounded-lg border border-dashed border-slate-300 bg-slate-50/70 px-3 text-xs transition hover:border-slate-400 hover:bg-slate-50">
                        <span class="font-semibold text-slate-700 whitespace-nowrap">{{ __('اختر ملفات') }}</span>
                        <span class="truncate text-slate-400" :class="uploadNames.length > 0 ? 'font-medium text-slate-700' : 'text-slate-400'"
                              x-text="uploadNames.length === 0 ? @js(__('لم يتم اختيار ملفات')) : (uploadNames.length === 1 ? uploadNames[0] : uploadNames.length + ' ' + @js(__('ملفات محددة')))"></span>
                        <input type="file" name="files[]" multiple required class="sr-only" @change="onUploadPick($event)">
                    </label>
                </div>

                @if ($canChooseModule)
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المديول المرتبط') }}</label>
                        <select name="module" class="dms-select">
                            @foreach ($availableModules as $modKey => $modMeta)
                                <option value="{{ $modKey }}" @selected($defaultModule === $modKey)>
                                    {{ $modMeta['icon'] }} {{ __($modMeta['label']) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="module" value="{{ $defaultModule }}">
                @endif

                <template x-if="uploadNames.length === 1">
                    <div class="space-y-3 border-t border-slate-100 pt-3">
                        <p class="text-[11px] text-slate-400">{{ __('اختياري — في حالة رفع ملف واحد') }}</p>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الملف (عربي)') }}</label>
                            <input type="text" name="name_ar" x-model="uploadNameAr" maxlength="255" class="dms-input">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('اسم الملف (إنجليزي)') }}</label>
                            <input type="text" name="name_en" x-model="uploadNameEn" maxlength="255" dir="ltr" placeholder="File name in English" class="dms-input">
                        </div>
                    </div>
                </template>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                <button type="button" @click="uploadModal = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('رفع') }}</button>
            </div>
        </form>
    </div>
    @endif

    {{-- Bilingual Rename Modal (Folders & Files) --}}
    <div x-show="renameOpen" x-cloak @keydown.escape.window="renameOpen = false" @click.self="renameOpen = false"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
        <form method="POST" :action="renameAction"
              class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
            @csrf @method('PATCH')
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="text-base font-bold text-slate-900" x-text="renameTitle"></h3>
                <button type="button" @click="renameOpen = false"
                        class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
            </div>
            <div class="space-y-4 p-6">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الاسم (عربي)') }} <span class="text-rose-500">*</span></label>
                    <input type="text" name="new_name" x-ref="renameInput" x-model="renameName" required maxlength="255" class="dms-input">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('الاسم (إنجليزي)') }}</label>
                    <input type="text" name="new_name_en" x-model="renameNameEn" maxlength="255" dir="ltr" placeholder="English name" class="dms-input">
                </div>
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
                <button type="button" @click="renameOpen = false" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
                <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('حفظ') }}</button>
            </div>
        </form>
    </div>
</div>

@include('partials.move-modal')
@include('partials.file-viewer')
@endsection
