@php
    $selectedPermissions = collect($selectedPermissions ?? [])->filter()->values()->all();
    $inheritedPermissions = collect($inheritedPermissions ?? [])->filter()->values()->all();
    $inheritedGroupNames = collect($inheritedGroupNames ?? [])->filter()->values()->all();
    $matrixTitle = $matrixTitle ?? __('صلاحيات أقسام وشاشات النظام');
    $matrixHint = $matrixHint ?? __('اختر الشاشات والصفحات المسموح بالدخول إليها في كل مديول من مديولات النظام.');
    $allModuleKeysMap = [];
    $allFlatKeys = [];
    foreach ($permissionModules as $mk => $mMeta) {
        $keys = array_keys($mMeta['items'] ?? []);
        $allModuleKeysMap[$mk] = $keys;
        foreach ($keys as $k) {
            $allFlatKeys[] = $k;
        }
    }
    $rolePresets = \App\Services\PermissionCatalog::rolePresets(auth()->user());
    $matrixConfig = [
        'selected'       => $selectedPermissions,
        'allKeys'        => $allFlatKeys,
        'moduleMap'      => $allModuleKeysMap,
        'presets'        => $rolePresets,
        'labelSelectAll' => __('تحديد الكل'),
        'labelClear'     => __('إلغاء الكل'),
    ];
@endphp

@once
<script>
    window.nubarPermissionMatrix = function (cfg) {
        cfg = cfg || {};
        return {
            selected: Array.isArray(cfg.selected) ? cfg.selected.slice() : [],
            allKeys: Array.isArray(cfg.allKeys) ? cfg.allKeys.slice() : [],
            moduleMap: cfg.moduleMap || {},
            presets: cfg.presets || {},
            labelSelectAll: cfg.labelSelectAll || 'تحديد الكل',
            labelClear: cfg.labelClear || 'إلغاء الكل',
            activePreset: '',
            has(k) {
                return this.selected.indexOf(k) !== -1;
            },
            toggle(k) {
                const idx = this.selected.indexOf(k);
                if (idx === -1) this.selected.push(k);
                else this.selected.splice(idx, 1);
                this.activePreset = '';
            },
            modSelectedCount(mk) {
                const keys = this.moduleMap[mk] || [];
                return keys.filter(k => this.selected.indexOf(k) !== -1).length;
            },
            isModAllSelected(mk) {
                const keys = this.moduleMap[mk] || [];
                return keys.length > 0 && keys.every(k => this.selected.indexOf(k) !== -1);
            },
            toggleModule(mk) {
                const keys = this.moduleMap[mk] || [];
                this.activePreset = '';
                if (this.isModAllSelected(mk)) {
                    this.selected = this.selected.filter(k => keys.indexOf(k) === -1);
                } else {
                    keys.forEach(k => {
                        if (this.selected.indexOf(k) === -1) this.selected.push(k);
                    });
                }
            },
            applyPreset(id) {
                const p = this.presets[id];
                if (!p) return;
                this.activePreset = id;
                this.selected = Array.isArray(p.keys) ? p.keys.slice() : [];
            },
            selectAll() {
                this.activePreset = '';
                this.selected = this.allKeys.slice();
            },
            clearAll() {
                this.activePreset = '';
                this.selected = [];
            }
        };
    };
</script>
@endonce

<div data-matrix-config="{{ json_encode($matrixConfig, JSON_UNESCAPED_UNICODE) }}"
     x-data="nubarPermissionMatrix(JSON.parse($el.dataset.matrixConfig))"
     class="space-y-3 rounded-xl border border-slate-200 bg-slate-50/60 p-4">

    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-3">
        <div>
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-slate-900">🔐 {{ $matrixTitle }}</h3>
                <span class="rounded-full bg-white px-2.5 py-0.5 text-[11px] font-bold text-slate-700 ring-1 ring-slate-200 tabular-nums">
                    <span x-text="selected.length">{{ count($selectedPermissions) }}</span> / {{ count($allFlatKeys) }}
                </span>
            </div>
            <p class="mt-0.5 text-xs text-slate-500">{{ $matrixHint }}</p>
        </div>
        <div class="flex items-center gap-1.5">
            <button type="button" @click="selectAll()"
                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                ✓ {{ __('تحديد الكل') }}
            </button>
            <button type="button" @click="clearAll()"
                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700">
                ✕ {{ __('إلغاء الكل') }}
            </button>
        </div>
    </div>

    <div class="rounded-lg border border-slate-200 bg-white p-3">
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <span class="text-[11px] font-bold text-slate-700">⚡ {{ __('قوالب صلاحيات جاهزة (ضغطة واحدة):') }}</span>
            <span class="text-[10px] text-slate-400">{{ __('اللوحة الشخصية (لوحتي + عُهدي والاستلام) متاحة تلقائياً لكل موظف.') }}</span>
        </div>
        <div class="flex flex-wrap gap-1.5">
            @foreach ($rolePresets as $presetKey => $preset)
                <button type="button" @click="applyPreset('{{ $presetKey }}')"
                        :class="activePreset === '{{ $presetKey }}' ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'"
                        class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1 text-[11px] font-semibold transition">
                    <span>{{ $preset['icon'] }}</span>
                    <span>{{ __($preset['label']) }}</span>
                </button>
            @endforeach
        </div>
    </div>

    @if (!empty($inheritedPermissions))
        <div class="flex flex-wrap items-center gap-2 rounded-lg border border-sky-200 bg-sky-50/80 px-3 py-2 text-xs text-sky-900">
            <span class="font-bold">🏷️ {{ __('صلاحيات موروثة من المجموعات') }}:</span>
            @if (!empty($inheritedGroupNames))
                <span class="font-semibold">{{ implode(' · ', $inheritedGroupNames) }}</span>
            @endif
            <span class="text-sky-700">({{ count($inheritedPermissions) }} {{ __('صلاحية مفعلة تلقائياً عبر المجموعات') }})</span>
        </div>
    @endif

    <div class="grid gap-3 md:grid-cols-2">
        @foreach ($permissionModules as $modKey => $mod)
            @php
                $isSuperMod = !empty($mod['super_only']);
                $items = $mod['items'] ?? [];
                $initialModCount = count(array_intersect(array_keys($items), $selectedPermissions));
            @endphp
            <div class="flex flex-col rounded-xl border {{ $isSuperMod ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200 bg-white' }} p-3.5 shadow-2xs">
                <div class="mb-2.5 flex items-center justify-between gap-2 border-b {{ $isSuperMod ? 'border-amber-100' : 'border-slate-100' }} pb-2">
                    <div class="flex min-w-0 items-center gap-2">
                        <span class="text-base">{{ $mod['icon'] ?? '🧩' }}</span>
                        <span class="truncate text-xs font-bold {{ $isSuperMod ? 'text-amber-900' : 'text-slate-900' }}">{{ __($mod['label']) }}</span>
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-600 tabular-nums">
                            <span x-text="modSelectedCount('{{ $modKey }}')">{{ $initialModCount }}</span>/{{ count($items) }}
                        </span>
                    </div>
                    <button type="button" @click="toggleModule('{{ $modKey }}')"
                            class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-semibold transition"
                            :class="isModAllSelected('{{ $modKey }}') ? 'bg-slate-200 text-slate-800 hover:bg-slate-300' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'">
                        <span x-text="isModAllSelected('{{ $modKey }}') ? labelClear : labelSelectAll">{{ __('تحديد الكل') }}</span>
                    </button>
                </div>

                <div class="space-y-1.5">
                    @foreach ($items as $permKey => $permLabel)
                        @php
                            $isInherited = in_array($permKey, $inheritedPermissions, true);
                            $isChecked = in_array($permKey, $selectedPermissions, true);
                        @endphp
                        <label class="flex cursor-pointer items-center justify-between gap-2 rounded-lg px-2 py-1 text-xs transition hover:bg-slate-50">
                            <span class="flex min-w-0 items-center gap-2">
                                <input type="checkbox"
                                       name="permissions[]"
                                       value="{{ $permKey }}"
                                       @checked($isChecked)
                                       :checked="has('{{ $permKey }}')"
                                       @change="toggle('{{ $permKey }}')"
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                <span class="truncate text-slate-700">{{ __($permLabel) }}</span>
                            </span>
                            @if ($isInherited)
                                <span class="shrink-0 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700 ring-1 ring-sky-200">
                                    {{ __('من المجموعة') }}
                                </span>
                            @endif
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
