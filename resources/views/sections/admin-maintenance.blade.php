<section data-tab-panel="maintenance" class="hidden space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Equipment Approvals &amp; Maintenance</h1>
            <p class="mt-1 text-sm text-slate-500">
                Manage equipment loan requests and inspect device conditions using the tabs below.
            </p>
        </div>
        <button type="button" id="btn-maintenance-refresh"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer shrink-0">
            Refresh
        </button>
    </div>

    {{-- KPI Cards (klik untuk loncat ke tab) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <button type="button" data-maint-jump-subtab="approval"
            class="text-left bg-white border border-slate-200/80 hover:border-amber-300 rounded-xl p-4 shadow-xs transition-colors cursor-pointer">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Pending Loans</p>
            <p id="maint-kpi-pending-loans" class="mt-1.5 text-2xl font-semibold text-amber-600 tabular-nums">&mdash;
            </p>
        </button>
        <button type="button" data-maint-jump-subtab="maintenance"
            class="text-left bg-white border border-slate-200/80 hover:border-indigo-300 rounded-xl p-4 shadow-xs transition-colors cursor-pointer">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Awaiting Return / Check</p>
            <p id="maint-kpi-active-items" class="mt-1.5 text-2xl font-semibold text-indigo-600 tabular-nums">&mdash;
            </p>
        </button>
        <button type="button" data-maint-jump-subtab="maintenance"
            class="text-left bg-white border border-slate-200/80 hover:border-rose-300 rounded-xl p-4 shadow-xs transition-colors cursor-pointer">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Hidden / Damaged</p>
            <p id="maint-kpi-damaged" class="mt-1.5 text-2xl font-semibold text-rose-600 tabular-nums">&mdash;</p>
        </button>
        <button type="button" data-maint-jump-subtab="maintenance"
            class="text-left bg-white border border-slate-200/80 hover:border-emerald-300 rounded-xl p-4 shadow-xs transition-colors cursor-pointer">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Active (Visible)</p>
            <p id="maint-kpi-active-eq" class="mt-1.5 text-2xl font-semibold text-emerald-600 tabular-nums">&mdash;</p>
        </button>
    </div>

    <div id="maintenance-error"
        class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"></div>

    {{-- Sub-tab Bar --}}
    <div role="tablist" aria-label="Maintenance sections"
        class="inline-flex w-full sm:w-auto flex-wrap gap-1.5 rounded-xl bg-white border border-slate-200/80 p-1.5 shadow-xs">
        <button type="button" role="tab" aria-selected="true" data-maint-subtab="approval"
            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-xs transition-colors cursor-pointer">
            <span>Equipment Approval</span>
            <span id="maint-subtab-approval-badge" data-maint-subtab-badge
                class="hidden min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-white/20 text-white text-[11px] font-bold tabular-nums">
                0
            </span>
        </button>
        <button type="button" role="tab" aria-selected="false" data-maint-subtab="maintenance"
            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors cursor-pointer">
            <span>Equipment Maintenance</span>
            <span id="maint-subtab-maintenance-badge" data-maint-subtab-badge
                class="hidden min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold tabular-nums">
                0
            </span>
        </button>
    </div>

    {{-- SUB-TAB 1: Equipment Approval --}}
    <div data-maint-subpanel="approval" role="tabpanel" class="space-y-5">
        <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Pending Equipment Loan Approvals</h2>
                    <p class="text-xs text-slate-500 mt-0.5">All requested devices in a loan are approved or rejected
                        together.</p>
                </div>
            </div>
            <div id="maint-pending-loans-list" class="divide-y divide-slate-100">
                <p class="px-5 py-8 text-center text-sm text-slate-400">Loading pending equipment loans...</p>
            </div>
            <div id="maint-pending-loans-empty" class="hidden px-5 py-8 text-center text-sm text-slate-500">
                No pending equipment loans right now.
            </div>
        </div>
    </div>

    {{-- SUB-TAB 2: Equipment Maintenance --}}
    <div data-maint-subpanel="maintenance" role="tabpanel" class="hidden space-y-5">
        {{-- 1. Return & Condition Check --}}
        <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">1. Approved Loans &mdash; Return &amp; Condition
                    Check</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Mark picked-up items as <strong>Checked Out</strong>. On return, choose <strong>Good</strong> (stays
                    visible to students)
                    or <strong>Not Good</strong> (immediately hidden from students).
                </p>
            </div>
            <div id="maint-active-items-list" class="divide-y divide-slate-100">
                <p class="px-5 py-8 text-center text-sm text-slate-400">Loading active loan items...</p>
            </div>
            <div id="maint-active-items-empty" class="hidden px-5 py-8 text-center text-sm text-slate-500">
                No approved equipment items awaiting pickup or return.
            </div>
        </div>

        {{-- 2. Hidden / Under Maintenance --}}
        <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">2. Damaged / Under Maintenance (Hidden from Students)
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Devices here cannot be borrowed by students until marked <strong>Good</strong> again.
                </p>
            </div>
            <div id="maint-damaged-list" class="divide-y divide-slate-100">
                <p class="px-5 py-8 text-center text-sm text-slate-400">Loading maintenance devices...</p>
            </div>
            <div id="maint-damaged-empty" class="hidden px-5 py-8 text-center text-sm text-slate-500">
                All equipment is currently in good condition and visible to students.
            </div>
        </div>

        {{-- 3. Active Inventory Quick Report --}}
        <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
            <div
                class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">3. Active Equipment (Report Condition Anytime)
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Quickly flag a damaged device sitting in the lab to hide it
                        from students.</p>
                </div>
                <input type="search" id="maint-active-eq-search" placeholder="Search name or asset tag..."
                    class="w-full sm:w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>
            <div class="overflow-x-auto max-h-96 overflow-y-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead
                        class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500 sticky top-0">
                        <tr>
                            <th class="px-5 py-3">Asset Tag</th>
                            <th class="px-5 py-3">Name</th>
                            <th class="px-5 py-3">Category</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="maint-active-eq-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
                </table>
            </div>
            <div id="maint-active-eq-empty" class="hidden px-5 py-8 text-center text-sm text-slate-500">
                No matching active devices found.
            </div>
        </div>

        {{-- Recent Returns History --}}
        <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="text-base font-semibold text-slate-900">Recent Return History</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Device</th>
                            <th class="px-5 py-3">Borrower</th>
                            <th class="px-5 py-3">Returned At</th>
                            <th class="px-5 py-3">Condition</th>
                            <th class="px-5 py-3">Current Status</th>
                        </tr>
                    </thead>
                    <tbody id="maint-returned-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
                </table>
            </div>
            <div id="maint-returned-empty" class="hidden px-5 py-6 text-center text-sm text-slate-500">
                No returned items recorded yet.
            </div>
        </div>
    </div>

    {{-- Session Log (bisa dibuka/tutup biar ringkas) --}}
    <details class="bg-white border border-slate-200/80 rounded-xl shadow-xs group">
        <summary
            class="px-5 py-3.5 text-sm font-semibold text-slate-900 cursor-pointer select-none flex items-center justify-between list-none">
            <span>Recent Maintenance &amp; Approval Log (This Session)</span>
            <span class="text-xs font-normal text-slate-400 group-open:hidden">Show</span>
            <span class="text-xs font-normal text-slate-400 hidden group-open:inline">Hide</span>
        </summary>
        <div id="admin-maintenance-log"
            class="px-5 pb-4 pt-2 border-t border-slate-100 space-y-2 text-xs text-slate-500">
            <p class="text-slate-400">No maintenance actions executed yet.</p>
        </div>
    </details>
</section>
