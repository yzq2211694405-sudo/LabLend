<section class="hidden space-y-5" data-tab-panel="resources" id="resource-manager" data-url="{{ route('resources.index') }}">
    <header>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Resource Management</h1>
        <p class="mt-1 text-sm text-slate-500">Manage rooms, equipment categories and individually tagged devices.</p>
    </header>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap gap-1 border-b border-slate-200 px-4 pt-3">
            @foreach (['labs' => 'Labs', 'categories' => 'Categories', 'equipment' => 'Equipment'] as $key => $label)
                <button type="button" data-resource-kind="{{ $key }}"
                    class="cursor-pointer border-b-2 border-transparent px-3 py-3 text-sm font-semibold text-slate-500 aria-pressed:border-indigo-600 aria-pressed:text-indigo-700">{{ $label }}</button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-3 p-4">
            <input type="search" id="resource-search" aria-label="Search resources" placeholder="Search resources"
                class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="button" id="resource-refresh" class="cursor-pointer rounded-lg border border-slate-300 px-3 py-2 text-sm">Refresh</button>
            <button type="button" id="resource-add" disabled class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white disabled:opacity-50">Add lab</button>
        </div>
        <p id="resource-note" role="status" class="px-4 pb-4 text-sm text-slate-500"></p>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"></thead>
                <tbody class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
    <dialog class="m-auto w-[min(94vw,32rem)] rounded-2xl p-6 text-slate-800 shadow-xl backdrop:bg-slate-950/40" aria-labelledby="resource-title">
        <form class="space-y-4">
            <h2 id="resource-title" class="text-xl font-semibold"></h2>
            <div id="resource-fields" class="grid gap-3"></div>
            <p role="alert" class="text-sm text-rose-700"></p>
            <div class="flex justify-end gap-2">
                <button type="button" id="resource-cancel" class="cursor-pointer rounded-lg border border-slate-300 px-4 py-2 text-sm">Cancel</button>
                <button type="submit" class="cursor-pointer rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">Save</button>
            </div>
        </form>
    </dialog>
</section>
