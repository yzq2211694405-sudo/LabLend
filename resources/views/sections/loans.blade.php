<section data-tab-panel="loans" class="hidden space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Equipment Loans</h1>
            <p class="mt-1 text-sm text-slate-500">
                Borrow one or more unique devices in a single request (<code class="text-slate-700">POST /loans</code>)
                and track item-level returns (<code class="text-slate-700">GET /loans</code>).
            </p>
        </div>
        <button type="button" id="btn-loans-refresh"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
            Refresh Loans
        </button>
    </div>

    <form id="form-loan" class="bg-white border border-slate-200/80 rounded-xl p-6 space-y-5 shadow-xs">
        @csrf
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-slate-900">New Equipment Loan Request</h2>
            <button type="button" id="btn-loan-check-availability"
                class="text-xs font-medium text-indigo-600 hover:text-indigo-700 cursor-pointer">
                Check available devices for these dates &rarr;
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div>
                <label for="loan-start" class="block text-sm font-medium text-slate-700 mb-1">Pickup Time <span
                        class="text-rose-500">*</span></label>
                <input type="datetime-local" id="loan-start" name="start_at" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <p data-error-for="start_at" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>

            <div>
                <label for="loan-end" class="block text-sm font-medium text-slate-700 mb-1">Due / Return Time <span
                        class="text-rose-500">*</span></label>
                <input type="datetime-local" id="loan-end" name="end_at" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <p data-error-for="end_at" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>

            <div class="sm:col-span-2 lg:col-span-1">
                <label for="loan-purpose" class="block text-sm font-medium text-slate-700 mb-1">Shared Purpose <span
                        class="text-rose-500">*</span></label>
                <input type="text" id="loan-purpose" name="purpose" maxlength="255" required
                    placeholder="e.g. Demo video recording"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <p data-error-for="purpose" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>
        </div>

        <div class="border-t border-slate-100 pt-4 space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <p class="text-sm font-medium text-slate-700">
                    Select Available Devices <span id="loan-selected-count"
                        class="text-xs font-normal text-slate-500">(0 selected)</span>
                </p>
                <button type="button" id="btn-loan-clear-selection"
                    class="text-xs text-slate-500 hover:text-slate-700 cursor-pointer">
                    Clear selection
                </button>
            </div>

            <div id="loan-selected-chips" class="hidden flex flex-wrap gap-2"></div>

            <div id="loan-equipment-picker" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                <p class="text-sm text-slate-400 col-span-full py-4 text-center">Loading available devices...</p>
            </div>

            <p data-error-for="equipment_ids" class="hidden text-xs text-rose-600"></p>
        </div>

        <div class="pt-1 flex justify-end">
            <button type="submit"
                class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50 transition-colors cursor-pointer">
                Submit Loan Request
            </button>
        </div>
    </form>

    <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
        <div
            class="px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-slate-900">My Equipment Loans</h2>
            <div class="flex flex-col sm:flex-row gap-2">
                <input type="search" id="loans-search" placeholder="Search ID or purpose..."
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <select id="loans-status-filter"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    <option value="">All Statuses</option>
                    <option value="pending">pending</option>
                    <option value="approved">approved</option>
                    <option value="rejected">rejected</option>
                    <option value="cancelled">cancelled</option>
                </select>
            </div>
        </div>

        <div id="loans-error" class="hidden px-5 py-3 bg-rose-50 border-b border-rose-200 text-sm text-rose-700"></div>

        <div id="loans-list" class="divide-y divide-slate-100">
            <p class="px-5 py-8 text-center text-sm text-slate-400">Loading your loans...</p>
        </div>

        <div id="loans-empty" class="hidden px-5 py-10 text-center text-sm text-slate-500">
            No loan records match the current filter.
        </div>
    </div>
</section>
