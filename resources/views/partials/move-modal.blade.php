<div x-data="{ targetModule: 'keep', applyChildren: true }"
     x-effect="if ($store.mover.open) { targetModule = 'keep'; applyChildren = true; }"
     x-show="$store.mover.open" x-cloak
     @keydown.escape.window="$store.mover.close()"
     @click.self="$store.mover.close()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
    <form method="POST" :action="$store.mover.action" @click.stop
          class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-2xl">
        @csrf @method('PATCH')
        <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
            <h3 class="text-base font-bold text-slate-900">📦 {{ __('نقل وتعيين المديول') }}</h3>
            <button type="button" @click="$store.mover.close()"
                    class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">✕</button>
        </div>

        <div class="space-y-4 p-6">
            <div>
                <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('نقل إلى الفولدر') }}</label>
                <select name="folder_id" class="dms-select">
                    @if (auth()->user()->isAdmin())
                        <option value="">📁 {{ __('الرئيسية (الملفات)') }}</option>
                    @elseif (auth()->user()->canAccessTreasury())
                        <option value="">🗂️ {{ __('أرشيف الخزنة (الرئيسية)') }}</option>
                    @endif
                    @foreach ($moveTargets as $id => $path)
                        <option value="{{ $id }}">📁 {{ $path }}</option>
                    @endforeach
                </select>
            </div>

            @php
                $moveModules = \App\Models\Folder::accessibleModulesFor(auth()->user());
            @endphp
            @if (count($moveModules) > 1 || auth()->user()->isAdmin())
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700">{{ __('المديول المرتبط') }}</label>
                    <select name="module" x-model="targetModule" class="dms-select">
                        <option value="keep">{{ __('— الإبقاء على المديول الحالي —') }}</option>
                        @foreach ($moveModules as $modKey => $modMeta)
                            <option value="{{ $modKey }}">
                                {{ $modMeta['icon'] }} {{ __($modMeta['label']) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <label x-show="$store.mover.itemType === 'folder' && targetModule !== 'keep'" x-cloak
                       class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                    <input type="checkbox" name="apply_to_children" value="1" x-model="applyChildren"
                           class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    <span>{{ __('تطبيق المديول الجديد على الفولدرات والملفات الفرعية بداخله') }}</span>
                </label>
            @endif
        </div>

        <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50/80 px-6 py-3.5">
            <button type="button" @click="$store.mover.close()" class="h-10 rounded-lg border border-slate-300 bg-white px-4 text-sm font-medium text-slate-700 hover:bg-slate-100">{{ __('إلغاء') }}</button>
            <button class="btn-brand h-10 rounded-lg px-5 text-sm font-semibold">{{ __('نقل') }}</button>
        </div>
    </form>
</div>
