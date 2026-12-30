<section data-tab-panel="approvals" class="hidden space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Lab Booking Approvals</h1>
            <p class="mt-1 text-sm text-slate-500">
                Review pending lab room booking requests from <code class="text-slate-700">GET /admin/approvals</code>.
                Equipment loan approvals have moved to the Maintenance tab.
            </p>
        </div>
        <button type="button" id="btn-approvals-refresh"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
            Refresh Queue
        </button>
    </div>

    <div class="max-w-xs bg-white border border-slate-200/80 rounded-xl p-5 shadow-xs">
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pending Lab Bookings</p>
        <p id="approvals-pending-bookings-count" class="mt-2 text-3xl font-semibold text-indigo-600 tabular-nums">
            &mdash;</p>
    </div>

    <div id="approvals-error"
        class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700"></div>

    <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Pending Lab Bookings</h2>
            <span class="text-xs text-slate-500">Sorted by earliest schedule</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Booking</th>
                        <th class="px-5 py-3">Requester</th>
                        <th class="px-5 py-3">Lab Room</th>
                        <th class="px-5 py-3">Schedule</th>
                        <th class="px-5 py-3">Purpose</th>
                        <th class="px-5 py-3 text-right">Decision</th>
                    </tr>
                </thead>
                <tbody id="approvals-bookings-tbody" class="divide-y divide-slate-100 bg-white">
                    <tr>
                        <td colspan="6" class="px-5 py-8 text-center text-slate-400">Loading pending bookings...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="approvals-bookings-empty" class="hidden px-5 py-8 text-center text-sm text-slate-500">
            No pending lab bookings right now.
        </div>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-2 shadow-xs">
        <h3 class="text-sm font-semibold text-slate-900">Recent Booking Decision Log (This Session)</h3>
        <div id="admin-approvals-log" class="space-y-2 text-xs text-slate-500">
            <p class="text-slate-400">No approval actions executed yet.</p>
        </div>
    </div>
</section>
