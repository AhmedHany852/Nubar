@if (isset($activeLanguages) && $activeLanguages->count() > 1)
    @if ($activeLanguages->count() === 2)
        @php
            $other = $activeLanguages->firstWhere('code', '!=', app()->getLocale()) ?? $activeLanguages->first();
        @endphp
        <form method="POST" action="{{ route('locale.switch') }}" class="inline">
            @csrf
            <input type="hidden" name="locale" value="{{ $other->code }}">
            <button type="submit"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                🌐 {{ strtoupper($other->code) === 'EN' ? 'EN' : $other->name }}
            </button>
        </form>
    @else
        <form method="POST" action="{{ route('locale.switch') }}" class="inline">
            @csrf
            <select name="locale" onchange="this.form.submit()"
                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                @foreach ($activeLanguages as $lang)
                    <option value="{{ $lang->code }}" @selected(app()->getLocale() === $lang->code)>
                        🌐 {{ $lang->name }}
                    </option>
                @endforeach
            </select>
        </form>
    @endif
@endif
