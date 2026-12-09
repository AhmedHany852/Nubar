<div x-data x-show="$store.picker.open" x-cloak
     @keydown.escape.window="$store.picker.close()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div @click.outside="$store.picker.close()" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-bold">🎨 {{ __('اختر أيقونة') }}</h3>
            <button @click="$store.picker.close()" class="text-xl text-slate-400 hover:text-slate-700">✕</button>
        </div>
        <form method="POST" :action="$store.picker.action">
            @csrf @method('PATCH')
            <div class="grid max-h-64 grid-cols-4 gap-3 overflow-y-auto sm:grid-cols-5">
                @forelse ($icons as $icon)
                    <button type="submit" name="icon_id" value="{{ $icon->id }}" title="{{ $icon->display_name }}"
                            class="flex flex-col items-center gap-1 rounded-lg border border-transparent p-2 hover:border-brand hover:bg-slate-50">
                        <img src="{{ $icon->url }}" alt="{{ $icon->display_name }}" class="h-10 w-10 object-contain">
                        <span class="w-full truncate text-xs text-slate-500">{{ $icon->display_name }}</span>
                    </button>
                @empty
                    <p class="col-span-full py-6 text-center text-sm text-slate-400">
                        {{ __('لا توجد أيقونات بعد.') }}
                    </p>
                @endforelse
            </div>
            <button type="submit" name="icon_id" value=""
                    class="mt-3 text-sm text-slate-500 underline hover:text-slate-800">{{ __('إزالة الأيقونة (الرجوع للافتراضية)') }}</button>
        </form>
        @if (auth()->user()->isAdmin())
            <hr class="my-5">
            <form method="POST" action="{{ route('icons.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <p class="text-sm font-semibold">➕ {{ __('رفع أيقونة جديدة') }}</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <input type="text" name="name" required placeholder="{{ __('اسم الأيقونة (عربي)') }}"
                           class="dms-input">
                    <input type="text" name="name_en" dir="ltr" placeholder="{{ __('اسم الأيقونة (إنجليزي)') }}"
                           class="dms-input">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <input type="file" name="image" accept=".png,.jpg,.jpeg,.webp" required class="text-sm">
                    <button class="rounded-lg bg-slate-800 px-4 py-2 text-sm text-white hover:bg-slate-900">{{ __('رفع') }}</button>
                </div>
                <p class="text-xs text-slate-400">PNG / JPG / WEBP (max 512KB)</p>
            </form>
        @endif
    </div>
</div>
