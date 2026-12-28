@extends('layouts.dms')
@section('title', __('إعدادات الخزنة'))

@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold text-slate-900">{{ __('إعدادات قوائم الخزنة') }}</h1>
        <p class="mt-0.5 text-sm text-slate-500">{{ __('أضف وعدّل الخيارات التي تظهر للموظفين في شاشة إدخال يومية الخزنة.') }}</p>
    </div>
    <a href="{{ route('treasury.index') }}"
       class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50">
        <span>{{ __('الرجوع ليومية الخزنة') }}</span>
    </a>
</div>

<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-900">{{ __('دفاتر الخزنة والرصيد الافتتاحي') }}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('تعديل الرصيد الافتتاحي أو العملة لكل دفتر خزنة، أو إنشاء دفتر جديد.') }}</p>
        </div>
        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 tabular-nums">{{ $sheets->count() }}</span>
    </div>

    <form method="POST" action="{{ route('treasury.sheets.store') }}" class="mb-4 grid items-end gap-2.5 sm:grid-cols-4 lg:grid-cols-9">
        @csrf
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('اسم الدفتر (عربي)') }}</label>
            <input type="text" name="title" required maxlength="150" placeholder="{{ __('مثلاً: خزنة فرعية 1') }}" class="dms-input">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('اسم الدفتر (إنجليزي)') }}</label>
            <input type="text" name="title_en" maxlength="150" dir="ltr" placeholder="Sub Treasury 1" class="dms-input">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('نوع الخزنة') }}</label>
            <select name="sheet_type" class="dms-select">
                <option value="main">{{ __('خزنة رئيسية') }}</option>
                <option value="sub">{{ __('خزنة فرعية') }}</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('تابعة للخزنة الرئيسية') }}</label>
            <select name="parent_sheet_id" class="dms-select">
                <option value="">{{ __('— رئيسية / بدون —') }}</option>
                @foreach ($mainSheets as $ms)
                    <option value="{{ $ms->id }}">{{ $ms->display_title }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('القطاع') }}</label>
            <input type="text" name="sector" list="treasury-sector-options" maxlength="150" placeholder="{{ __('مثلاً: القطاع التجاري') }}" class="dms-input">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('أمين الخزنة') }}</label>
            <select name="custodian_user_id" class="dms-select">
                <option value="">{{ __('غير محدد') }}</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('الرصيد الافتتاحي') }}</label>
            <input type="number" step="0.01" name="opening_balance" value="0" required class="dms-input tabular-nums">
        </div>
        <div>
            <label class="mb-1 block text-[11px] font-semibold text-slate-500">{{ __('العملة') }}</label>
            <input type="text" name="currency" value="EGP" required maxlength="20" dir="ltr" class="dms-input">
        </div>
        <button class="btn-brand h-10 rounded-lg px-3 text-xs font-semibold whitespace-nowrap">{{ __('إضافة دفتر') }}</button>
    </form>

    <datalist id="treasury-sector-options">
        @foreach ($sectorOptions as $sOpt)
            <option value="{{ $sOpt }}"></option>
        @endforeach
    </datalist>

    <div class="divide-y divide-slate-100 border-t border-slate-100">
        @forelse ($sheets as $sheet)
            <form method="POST" action="{{ route('treasury.sheets.update', $sheet) }}" class="grid items-center gap-2.5 py-3 sm:grid-cols-4 lg:grid-cols-9">
                @csrf @method('PATCH')
                <input type="text" name="title" value="{{ $sheet->title }}" required maxlength="150" placeholder="{{ __('الاسم (عربي)') }}" class="dms-input h-9 text-xs">
                <input type="text" name="title_en" value="{{ $sheet->title_en }}" maxlength="150" dir="ltr" placeholder="{{ __('الاسم (إنجليزي)') }}" class="dms-input h-9 text-xs">
                <select name="sheet_type" class="dms-select h-9 text-xs">
                    <option value="main" @selected(($sheet->sheet_type ?? 'main') === 'main')>{{ __('خزنة رئيسية') }}</option>
                    <option value="sub" @selected($sheet->sheet_type === 'sub')>{{ __('خزنة فرعية') }}</option>
                </select>
                <select name="parent_sheet_id" class="dms-select h-9 text-xs">
                    <option value="">{{ __('— رئيسية / بدون —') }}</option>
                    @foreach ($mainSheets as $ms)
                        @if ($ms->id !== $sheet->id)
                            <option value="{{ $ms->id }}" @selected($sheet->parent_sheet_id === $ms->id)>{{ $ms->display_title }}</option>
                        @endif
                    @endforeach
                </select>
                <input type="text" name="sector" value="{{ $sheet->sector }}" list="treasury-sector-options" maxlength="150" placeholder="{{ __('القطاع') }}" class="dms-input h-9 text-xs">
                <select name="custodian_user_id" class="dms-select h-9 text-xs">
                    <option value="">{{ __('غير محدد') }}</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected($sheet->custodian_user_id === $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <input type="number" step="0.01" name="opening_balance" value="{{ $sheet->opening_balance }}" required class="dms-input h-9 text-xs tabular-nums">
                <input type="text" name="currency" value="{{ $sheet->currency }}" required maxlength="20" dir="ltr" class="dms-input h-9 text-xs">
                <button class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('حفظ') }}</button>
            </form>
        @empty
            <div class="py-5 text-center text-xs text-slate-400">{{ __('لا توجد دفاتر خزنة بعد.') }}</div>
        @endforelse
    </div>
</div>

{{-- Single Responsible Person per Sector (Sub-Treasury Custody Routing) --}}
<div class="mb-6 rounded-xl border border-slate-200 bg-white p-5"
     x-data="{
         usersMeta: @js($usersMetaMap ?? []),
         newSector: '',
         newUserId: '',
         newHeadName: '',
         get newUserMeta() {
             return this.newUserId ? (this.usersMeta[String(this.newUserId)] || null) : null;
         },
         onNewUserChange() {
             const meta = this.newUserMeta;
             if (!meta) return;
             this.newHeadName = meta.label || meta.name || '';
             if (!this.newSector && meta.sector) {
                 this.newSector = meta.sector;
             }
         },
         onNewHeadNameInput() {
             const val = (this.newHeadName || '').trim().toLowerCase();
             if (!val) return;
             const match = Object.values(this.usersMeta).find(u => (u.name || '').trim().toLowerCase() === val);
             if (match && match.title) {
                 this.newUserId = String(match.id);
                 this.newHeadName = match.label;
                 if (!this.newSector && match.sector) this.newSector = match.sector;
             }
         },
         fillRow(form, userId) {
             const meta = userId ? (this.usersMeta[String(userId)] || null) : null;
             const hn = form.querySelector('input[name=head_name]');
             if (hn) hn.value = meta ? (meta.label || meta.name || '') : '';
         }
     }">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-900">{{ __('المسؤول عن عُهد كل قطاع / خزنة فرعية') }}</h2>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('حدّد مسؤولاً واحداً لكل قطاع (مثلاً: قطاع الصيانة ← مدير الصيانة)، وأي عهدة تذهب لخزنة فرعية تابعة له تتسجل تلقائياً عن طريقه.') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('treasury.custodies.responsible_report') }}"
               class="inline-flex h-8 items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-3 text-[11px] font-bold text-sky-800 hover:bg-sky-100">
                <span>📊 {{ __('تقرير عُهد مسؤول') }}</span>
            </a>
            <span class="rounded-md bg-sky-50 px-2 py-0.5 text-[11px] font-bold text-sky-700 tabular-nums">{{ $sectorLeaders->count() }}</span>
        </div>
    </div>

    <form method="POST" action="{{ route('treasury.settings.sector_leaders.store') }}" class="mb-4 rounded-xl border border-slate-200 bg-slate-50/60 p-4">
        @csrf
        <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-3">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('القطاع') }} <span class="text-rose-500">*</span></label>
                <input type="text" name="sector_name" x-model="newSector" list="treasury-sector-options" required maxlength="150"
                       placeholder="{{ __('مثلاً: الصيانة') }}" class="dms-input h-9 text-xs">
            </div>
            <div class="lg:col-span-3">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('المسؤول (من المستخدمين)') }}</label>
                <select name="head_user_id" x-model="newUserId" @change="onNewUserChange()" class="dms-select h-9 text-xs">
                    <option value="">{{ __('— اختر أو اكتب بالجانب —') }}</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}">{{ $u->display_label_with_title }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-4">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">{{ __('اسم أو منصب المسؤول (مثل: مدير الصيانة)') }}</label>
                <input type="text" name="head_name" x-model="newHeadName" @input="onNewHeadNameInput()" maxlength="150"
                       placeholder="{{ __('مثلاً: مدير الصيانة') }}" class="dms-input h-9 text-xs">
            </div>
            <div class="lg:col-span-2">
                <button class="btn-brand h-9 w-full rounded-lg px-4 text-xs font-semibold">{{ __('حفظ المسؤول') }}</button>
            </div>
        </div>
        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-[11px]">
            <template x-if="newUserMeta && newUserMeta.title">
                <span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-700 ring-1 ring-emerald-200">
                    ✓ {{ __('المنصب:') }} <span x-text="newUserMeta.title"></span>
                </span>
            </template>
            <template x-if="newUserMeta && !newUserMeta.title">
                <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 font-medium text-amber-800 ring-1 ring-amber-200">
                    {{ __('اكتب منصبه بالجانب (مثلاً: مدير الـ IT) وهيتحفظ له تلقائياً من هنا وطالع،') }}
                    @if (auth()->user()?->isAdmin() || auth()->user()?->hasPermission('admin.users'))
                        <a :href="newUserMeta.edit_url" class="font-bold underline">{{ __('أو عدّل ملفه') }}</a>
                    @endif
                </span>
            </template>
            <template x-if="!newUserMeta">
                <span class="text-slate-500">
                    {{ __('عند اختيار مستخدم يظهر منصبه تلقائياً (مثلاً: أحمد — مدير الـ IT). يُضاف المسمى الوظيفي من:') }}
                    @if (auth()->user()?->isAdmin() || auth()->user()?->hasPermission('admin.users'))
                        <a href="{{ route('admin.users.index') }}" class="font-semibold text-sky-700 underline hover:text-sky-900">{{ __('المستخدمين ← تعديل المستخدم') }}</a>
                    @else
                        <span class="font-semibold text-slate-700">{{ __('المستخدمين ← تعديل المستخدم') }}</span>
                    @endif
                    @if (auth()->user()?->canAccessHr())
                        {{ __('أو من') }}
                        <a href="{{ route('hr.employees.index') }}" class="font-semibold text-sky-700 underline hover:text-sky-900">{{ __('الموارد البشرية ← الموظفين') }}</a>
                    @endif
                </span>
            </template>
        </div>
    </form>

    <div class="divide-y divide-slate-100 border-t border-slate-100">
        @forelse ($sectorLeaders as $sl)
            <div class="py-3">
                <form method="POST" action="{{ route('treasury.settings.sector_leaders.update', $sl) }}" class="grid items-center gap-2.5 sm:grid-cols-2 lg:grid-cols-12">
                    @csrf @method('PUT')
                    <div class="lg:col-span-3">
                        <input type="text" name="sector_name" value="{{ $sl->sector_name }}" required maxlength="150"
                               class="dms-input h-9 text-xs font-bold" placeholder="{{ __('القطاع') }}">
                    </div>
                    <div class="lg:col-span-3">
                        <select name="head_user_id" class="dms-select h-9 text-xs"
                                @change="fillRow($event.target.form, $event.target.value)">
                            <option value="">{{ __('— يدوي / بدون ربط بمستخدم —') }}</option>
                            @foreach ($users as $u)
                                <option value="{{ $u->id }}" @selected((int) $sl->head_user_id === (int) $u->id)>{{ $u->display_label_with_title }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-3">
                        <input type="text" name="head_name" value="{{ $sl->display_head_name }}" maxlength="150"
                               class="dms-input h-9 text-xs" placeholder="{{ __('مثلاً: مدير الصيانة') }}">
                    </div>
                    <div class="flex items-center justify-end gap-1.5 lg:col-span-3">
                        <a href="{{ route('treasury.custodies.responsible_report', ['leader' => $sl->display_head_name, 'sector' => $sl->sector_name]) }}"
                           class="inline-flex h-9 items-center rounded-lg border border-sky-200 bg-sky-50 px-2.5 text-[11px] font-bold text-sky-800 hover:bg-sky-100 whitespace-nowrap">
                            {{ __('تقرير') }}
                        </a>
                        <button class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('حفظ') }}</button>
                        <button type="submit" form="del-leader-{{ $sl->id }}"
                                onclick="return confirm(@js(__('حذف ربط هذا القطاع؟')))"
                                class="h-9 rounded-lg px-2.5 text-xs font-semibold text-red-600 hover:bg-red-50">{{ __('حذف') }}</button>
                    </div>
                </form>
                <form id="del-leader-{{ $sl->id }}" method="POST" action="{{ route('treasury.settings.sector_leaders.destroy', $sl) }}" class="hidden">
                    @csrf @method('DELETE')
                </form>
            </div>
        @empty
            <div class="py-6 text-center text-xs text-slate-400">{{ __('لم يتم تحديد مسؤولين للقطاعات بعد.') }}</div>
        @endforelse
    </div>
</div>

<div class="grid gap-5 lg:grid-cols-2">
    @foreach ($categories as $catKey => $catLabel)
        @php $items = $grouped->get($catKey, collect()); @endphp
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-3.5 flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">{{ __($catLabel) }}</h2>
                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 tabular-nums">{{ $items->count() }}</span>
            </div>

            <form method="POST" action="{{ route('treasury.settings.options.store') }}" class="mb-4 grid items-center gap-2 sm:grid-cols-12">
                @csrf
                <input type="hidden" name="category" value="{{ $catKey }}">
                <input type="text" name="label" required maxlength="150" placeholder="{{ __('الاسم (عربي)') }}"
                       class="dms-input sm:col-span-5">
                <input type="text" name="label_en" maxlength="150" dir="ltr" placeholder="{{ __('الاسم (إنجليزي)') }}"
                       class="dms-input sm:col-span-4">
                <input type="number" name="sort_order" value="0" min="0" class="dms-input tabular-nums sm:col-span-1" title="{{ __('الترتيب') }}">
                <button class="btn-brand h-10 rounded-lg px-3 text-xs font-semibold whitespace-nowrap sm:col-span-2">{{ __('إضافة') }}</button>
            </form>

            <div class="divide-y divide-slate-100 border-t border-slate-100">
                @forelse ($items as $opt)
                    <div class="flex flex-wrap items-center gap-2 py-2.5 text-sm">
                        <form method="POST" action="{{ route('treasury.settings.options.update', $opt) }}" class="flex flex-1 flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <input type="text" name="label" value="{{ $opt->label }}" required placeholder="{{ __('الاسم (عربي)') }}"
                                   class="dms-input h-9 min-w-[120px] flex-1 text-xs">
                            <input type="text" name="label_en" value="{{ $opt->label_en }}" dir="ltr" placeholder="{{ __('الاسم (إنجليزي)') }}"
                                   class="dms-input h-9 min-w-[120px] flex-1 text-xs">
                            <input type="number" name="sort_order" value="{{ $opt->sort_order }}" min="0"
                                   class="dms-input h-9 w-16 text-xs tabular-nums" title="{{ __('الترتيب') }}">
                            <label class="inline-flex h-9 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 text-xs font-medium text-slate-700">
                                <input type="checkbox" name="is_active" value="1" @checked($opt->is_active)>
                                <span>{{ __('نشط') }}</span>
                            </label>
                            <button class="h-9 rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('حفظ') }}</button>
                        </form>
                        <form method="POST" action="{{ route('treasury.settings.options.destroy', $opt) }}"
                              onsubmit="return confirm(@js(__('حذف هذا الخيار؟')))">
                            @csrf @method('DELETE')
                            <button class="h-9 rounded-lg px-2.5 text-xs font-semibold text-red-600 hover:bg-red-50">{{ __('حذف') }}</button>
                        </form>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-400">{{ __('لا توجد خيارات مضافة بعد.') }}</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
