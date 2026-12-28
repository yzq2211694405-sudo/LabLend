<section data-tab-panel="approvals" class="hidden space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Admin Approvals</h1>
        <p class="mt-1 text-sm text-slate-500">
            Approve or reject pending requests under <code class="text-slate-700">can:manage-approvals</code>. Each loan
            is decided as a single transaction.
        </p>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-100/80 px-4 py-3 text-xs text-slate-600">
        No <code class="text-slate-800">GET</code> queue endpoint exists yet on the backend. Enter a pending booking or
        loan ID below to trigger the live approval endpoints directly.
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <form id="form-booking-approval" class="bg-white border border-slate-200/80 rounded-xl p-6 space-y-4 shadow-xs">
            @csrf
            <h2 class="text-base font-semibold text-slate-900">Lab Booking Decision</h2>
            <div>
                <label for="approve-booking-id" class="block text-sm font-medium text-slate-700 mb-1">Booking ID
                    *</label>
                <input type="number" id="approve-booking-id" name="booking_id" min="1" required
                    placeholder="e.g. 3"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>
            <div class="flex gap-2.5 pt-1">
                <button type="submit" data-action="approve"
                    class="flex-1 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50 transition-colors cursor-pointer">
                    Approve
                </button>
                <button type="submit" data-action="reject"
                    class="flex-1 rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700 disabled:opacity-50 transition-colors cursor-pointer">
                    Reject
                </button>
            </div>
        </form>

        <form id="form-loan-approval" class="bg-white border border-slate-200/80 rounded-xl p-6 space-y-4 shadow-xs">
            @csrf
            <h2 class="text-base font-semibold text-slate-900">Equipment Loan Decision</h2>
            <div>
                <label for="approve-loan-id" class="block text-sm font-medium text-slate-700 mb-1">Loan ID *</label>
                <input type="number" id="approve-loan-id" name="loan_id" min="1" required placeholder="e.g. 4"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>
            <div class="flex gap-2.5 pt-1">
                <button type="submit" data-action="approve"
                    class="flex-1 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-50 transition-colors cursor-pointer">
                    Approve
                </button>
                <button type="submit" data-action="reject"
                    class="flex-1 rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700 disabled:opacity-50 transition-colors cursor-pointer">
                    Reject
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white border border-slate-200/80 rounded-xl p-5 space-y-2 shadow-xs">
        <h3 class="text-sm font-semibold text-slate-900">Recent Admin Decision Log (This Session)</h3>
        <div id="admin-approvals-log" class="space-y-2 text-xs text-slate-500">
            <p class="text-slate-400">No approval actions executed yet.</p>
        </div>
    </div>
</section>
