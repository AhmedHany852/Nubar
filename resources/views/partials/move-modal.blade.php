{{-- $moveTargets: [id => 'مسار › الفولدر'] --}}
<div x-data x-show="$store.mover.open" x-cloak
     @keydown.escape.window="$store.mover.close()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <form method="POST" :action="$store.mover.action" @click.outside="$store.mover.close()"
          class="w-full max-w-md space-y-4 rounded-2xl bg-white p-6 shadow-xl">
        @csrf @method('PATCH')
        <h3 class="text-lg font-bold">📦 نقل إلى...</h3>

        <select name="folder_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            @if (auth()->user()->isAdmin())
                <option value="">🏠 الرئيسية</option>
            @endif
            @foreach ($moveTargets as $id => $path)
                <option value="{{ $id }}">📁 {{ $path }}</option>
            @endforeach
        </select>

        <div class="flex justify-end gap-2">
            <button type="button" @click="$store.mover.close()" class="rounded-lg px-4 py-2 text-sm hover:bg-slate-100">إلغاء</button>
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">نقل</button>
        </div>
    </form>
</div>
