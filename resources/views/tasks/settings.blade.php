@extends('layouts.dms')
@section('title', __('إعدادات ولوحات المهام'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">⚙️ {{ __('إعدادات المهام ولوحات العمل') }}</h1>
            <p class="mt-0.5 text-xs text-slate-500">{{ __('إعدادات تنبيهات التأخير في المتابعة، حساب الإنجاز التلقائي، وإدارة لوحات المهام') }}</p>
        </div>
        <a href="{{ route('tasks.index') }}" class="btn-brand inline-flex h-9 items-center rounded-lg px-4 text-xs font-semibold">
            📋 {{ __('لوحة المهام') }}
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- General Tasks Settings --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-sm font-bold text-slate-900">🛠️ {{ __('الإعدادات العامة للمهام') }}</h2>
            <form method="POST" action="{{ route('tasks.settings.config') }}" class="space-y-4 text-xs">
                @csrf @method('PUT')

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">{{ __('تنبيه عدم المتابعة بعد (أيام)') }}</label>
                    <input type="number" min="1" max="90" name="tasks_stale_days" value="{{ $config['stale_days'] }}" class="dms-input" dir="ltr">
                    <p class="mt-1 text-[11px] text-slate-400">{{ __('تظهر المهمة في رادار المتابعة إذا مر هذا العدد من الأيام بدون تسجيل متابعة') }}</p>
                </div>

                <div>
                    <label class="mb-1 block font-semibold text-slate-700">{{ __('مدة الاستحقاق الافتراضية (ساعات)') }}</label>
                    <input type="number" min="1" max="720" name="tasks_default_due_hours" value="{{ $config['default_due_hours'] }}" class="dms-input" dir="ltr">
                </div>

                <label class="flex items-center gap-2 font-semibold text-slate-700">
                    <input type="checkbox" name="tasks_auto_progress_from_checklist" value="1" @checked($config['auto_progress_from_checklist'])>
                    {{ __('حساب نسبة الإنجاز تلقائياً من قائمة التحقق') }}
                </label>

                @if (auth()->user()->isSuperAdmin())
                    <button class="btn-brand h-9 w-full rounded-lg font-semibold">{{ __('حفظ الإعدادات') }}</button>
                @else
                    <p class="rounded-lg bg-slate-50 p-2 text-center text-slate-500">{{ __('التعديل متاح للسوبر أدمن فقط') }}</p>
                @endif
            </form>
        </div>

        {{-- Task Boards Management --}}
        <div class="space-y-5 lg:col-span-2">
            @if (auth()->user()->isSuperAdmin())
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="mb-3 text-sm font-bold text-slate-900">➕ {{ __('إضافة لوحة مهام جديدة') }}</h2>
                    <form method="POST" action="{{ route('tasks.settings.boards.store') }}" class="grid gap-3 text-xs sm:grid-cols-6">
                        @csrf
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('اسم اللوحة (عربي)') }} *</label>
                            <input type="text" name="name" required class="dms-input h-9">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('اسم اللوحة (إنجليزي)') }}</label>
                            <input type="text" name="name_en" class="dms-input h-9" dir="ltr">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('الأيقونة') }}</label>
                            <input type="text" name="icon" value="📋" class="dms-input h-9 text-center">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('اللون') }}</label>
                            <select name="color" class="dms-select h-9">
                                @foreach (\App\Models\TaskBoard::COLORS as $ck => $cl)
                                    <option value="{{ $ck }}">{{ __($cl) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('الوصف') }}</label>
                            <input type="text" name="description" class="dms-input h-9">
                        </div>
                        <div>
                            <label class="mb-1 block font-semibold text-slate-600">{{ __('الترتيب') }}</label>
                            <input type="number" min="1" max="100" name="sort_order" value="{{ $boards->count() + 1 }}" class="dms-input h-9" dir="ltr">
                        </div>
                        <div class="flex items-end">
                            <button class="btn-brand h-9 w-full rounded-lg font-semibold">{{ __('إضافة') }}</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-bold text-slate-900">🗂️ {{ __('لوحات المهام الحالية') }}</h2>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse ($boards as $b)
                        <div class="flex items-center justify-between gap-3 py-3">
                            <div>
                                <div class="font-bold text-slate-900">{{ $b->icon }} {{ $b->display_name }}</div>
                                @if ($b->description)
                                    <div class="text-[11px] text-slate-500">{{ $b->description }}</div>
                                @endif
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-700 tabular-nums">
                                    {{ $b->tasks_count }} {{ __('مهمة') }}
                                </span>
                                @if (auth()->user()->isSuperAdmin())
                                    <form method="POST" action="{{ route('tasks.settings.boards.destroy', $b) }}"
                                          onsubmit="return confirm(@js(__('حذف هذه اللوحة؟')))">
                                        @csrf @method('DELETE')
                                        <button class="text-rose-600 hover:underline">{{ __('حذف') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-slate-400">{{ __('لا توجد لوحات مهام بعد') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
