<section data-tab-panel="maintenance" class="hidden space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Returns &amp; Maintenance</h1>
        <p class="mt-1 text-sm text-slate-500">
            Active lab admin controls (<code class="text-slate-700">can:manage-maintenance</code>). Reporting and
            accepting admin IDs are derived server-side from your session.
        </p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        {{-- 1. Return Loan Item --}}
        <form id="form-item-return" class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-3 shadow-xs">
            @csrf
            <h2 class="text-sm font-semibold text-slate-900">1. Record Item Return</h2>
            <div>
                <label for="ret-item-id" class="block text-xs font-medium text-slate-600 mb-1">Loan Item ID *</label>
                <input type="number" id="ret-item-id" name="item_id" min="1" required placeholder="e.g. 2"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>
            <div>
                <label for="ret-condition" class="block text-xs font-medium text-slate-600 mb-1">Condition on Return
                    *</label>
                <input type="text" id="ret-condition" name="condition_on_return" maxlength="255" required
                    placeholder="e.g. Good / Lens cracked"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <p data-error-for="condition_on_return" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer pt-1">
                <input type="checkbox" id="ret-suspected-fault" name="suspected_fault"
                    class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>Suspected fault (places item on maintenance hold)</span>
            </label>
            <button type="submit"
                class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50 transition-colors cursor-pointer">
                Record Return
            </button>
        </form>

        {{-- 2. Open Repair Ticket --}}
        <form id="form-repair-store" class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-3 shadow-xs">
            @csrf
            <h2 class="text-sm font-semibold text-slate-900">2. Open Repair Ticket</h2>
            <div>
                <label for="rep-equipment-id" class="block text-xs font-medium text-slate-600 mb-1">Equipment ID
                    *</label>
                <input type="number" id="rep-equipment-id" name="equipment_id" min="1" required
                    placeholder="e.g. 7"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>
            <div>
                <label for="rep-description" class="block text-xs font-medium text-slate-600 mb-1">Fault Description
                    *</label>
                <textarea id="rep-description" name="description" rows="3" maxlength="2000" required
                    placeholder="Describe confirmed fault"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none resize-y"></textarea>
                <p data-error-for="description" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>
            <button type="submit"
                class="w-full rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50 transition-colors cursor-pointer">
                Open Ticket
            </button>
        </form>

        {{-- 3. Clear Hold (False Alarm) --}}
        <form id="form-clear-hold" class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-3 shadow-xs">
            @csrf
            <h2 class="text-sm font-semibold text-slate-900">3. Clear Inspection Hold</h2>
            <p class="text-xs text-slate-500">Release a false-alarm hold only when no open or in-progress repair ticket
                exists.</p>
            <div>
                <label for="hold-equipment-id" class="block text-xs font-medium text-slate-600 mb-1">Equipment ID
                    *</label>
                <input type="number" id="hold-equipment-id" name="equipment_id" min="1" required
                    placeholder="e.g. 7"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>
            <button type="submit"
                class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50 transition-colors cursor-pointer">
                Release Hold
            </button>
        </form>

        {{-- 4. Start Repair --}}
        <form id="form-repair-start" class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-3 shadow-xs">
            @csrf
            <h2 class="text-sm font-semibold text-slate-900">4. Start Repair Work</h2>
            <p class="text-xs text-slate-500">Moves an <code class="text-slate-700">open</code> repair ticket to <code
                    class="text-slate-700">in_progress</code>.</p>
            <div>
                <label for="start-repair-id" class="block text-xs font-medium text-slate-600 mb-1">Repair Record ID
                    *</label>
                <input type="number" id="start-repair-id" name="repair_id" min="1" required placeholder="e.g. 1"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>
            <button type="submit"
                class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50 transition-colors cursor-pointer">
                Start Repair
            </button>
        </form>

        {{-- 5. Inspect Repair --}}
        <form id="form-repair-inspect"
            class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-3 md:col-span-2 shadow-xs">
            @csrf
            <h2 class="text-sm font-semibold text-slate-900">5. Inspect Repaired Device &amp; Sign Off</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="insp-repair-id" class="block text-xs font-medium text-slate-600 mb-1">Repair Record ID
                        *</label>
                    <input type="number" id="insp-repair-id" name="repair_id" min="1" required
                        placeholder="e.g. 2"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                </div>
                <div>
                    <label for="insp-accepted" class="block text-xs font-medium text-slate-600 mb-1">Inspection Result
                        *</label>
                    <select id="insp-accepted" name="accepted" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                        <option value="1">Pass (Accept &amp; Resolve Ticket)</option>
                        <option value="0">Fail (Keep in_progress &amp; Maintenance)</option>
                    </select>
                    <p data-error-for="accepted" class="hidden mt-1 text-xs text-rose-600"></p>
                </div>
            </div>
            <div>
                <label for="insp-notes" class="block text-xs font-medium text-slate-600 mb-1">Resolution / Inspection
                    Notes *</label>
                <textarea id="insp-notes" name="resolution_notes" rows="2" maxlength="2000" required
                    placeholder="Record physical test findings"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none resize-y"></textarea>
                <p data-error-for="resolution_notes" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>
            <button type="submit"
                class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50 transition-colors cursor-pointer">
                Submit Inspection
            </button>
        </form>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-2 shadow-xs">
        <h3 class="text-sm font-semibold text-slate-900">Recent Maintenance Log (This Session)</h3>
        <div id="admin-maintenance-log" class="space-y-2 text-xs text-slate-500">
            <p class="text-slate-400">No maintenance actions executed yet.</p>
        </div>
    </div>
</section>
