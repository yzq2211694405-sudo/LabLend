<section data-tab-panel="loans" class="hidden space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Equipment Loans</h1>
            <p class="mt-1 text-sm text-slate-500">
                Check available devices by date, filter by name or category, and borrow multiple devices in one request
                (<code class="text-slate-700">GET /availability</code> &middot; <code class="text-slate-700">POST
                    /loans</code>).
            </p>
        </div>
        <button type="button" id="btn-loans-refresh"
            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer shrink-0">
            Refresh
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Kolom Kiri: Pilih Tanggal + Filter Alat + Form Pengajuan --}}
        <form id="form-loan"
            class="lg:col-span-7 bg-white border border-slate-200/80 rounded-xl p-5 sm:p-6 space-y-5 shadow-xs">
            @csrf

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">New Equipment Loan Request</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Select dates to see available stock grouped by device name.
                        Damaged or fully booked items cannot be selected.
                    </p>
                </div>
                <span id="loan-device-count" class="text-xs font-medium text-slate-500 tabular-nums shrink-0">
                    0 devices available
                </span>
            </div>

            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label for="loan-start" class="block text-sm font-medium text-slate-700 mb-1">
                            Pickup Time <span class="text-rose-500">*</span>
                        </label>
                        <input type="datetime-local" id="loan-start" name="start_at" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                        <p data-error-for="start_at" class="hidden mt-1 text-xs text-rose-600"></p>
                    </div>

                    <div>
                        <label for="loan-end" class="block text-sm font-medium text-slate-700 mb-1">
                            Due / Return Time <span class="text-rose-500">*</span>
                        </label>
                        <input type="datetime-local" id="loan-end" name="end_at" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                        <p data-error-for="end_at" class="hidden mt-1 text-xs text-rose-600"></p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="btn-loan-check-availability"
                        class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100 transition-colors cursor-pointer">
                        Check Availability
                    </button>
                    <button type="button" id="btn-loan-reset-window"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                        Reset Window &amp; Filters
                    </button>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="loan-device-search" class="block text-xs font-medium text-slate-600 mb-1">
                            Search Asset Tag / Name
                        </label>
                        <input type="search" id="loan-device-search" placeholder="e.g. EQ-001, Canon"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    </div>

                    <div>
                        <label for="loan-device-category" class="block text-xs font-medium text-slate-600 mb-1">
                            Category Filter
                        </label>
                        <select id="loan-device-category"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                            <option value="">All Categories</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                    <p class="text-sm font-medium text-slate-700">
                        Select Available Devices
                        <span id="loan-selected-count" class="text-xs font-normal text-slate-500">(0 selected)</span>
                    </p>
                    <button type="button" id="btn-loan-clear-selection"
                        class="text-xs text-slate-500 hover:text-slate-700 cursor-pointer self-start sm:self-auto">
                        Clear selection
                    </button>
                </div>

                <div id="loan-avail-error"
                    class="hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700"></div>

                <div id="loan-selected-chips" class="hidden flex flex-wrap gap-2"></div>

                <div id="loan-equipment-picker"
                    class="max-h-[420px] overflow-y-auto pr-1 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <p class="text-sm text-slate-400 col-span-full py-6 text-center">Loading available devices...</p>
                </div>

                <p data-error-for="equipment_ids" class="hidden text-xs text-rose-600"></p>
            </div>

            <div class="border-t border-slate-100 pt-4 space-y-4">
                <div>
                    <label for="loan-purpose" class="block text-sm font-medium text-slate-700 mb-1">
                        Shared Purpose <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="loan-purpose" name="purpose" maxlength="255" required
                        placeholder="e.g. Demo video recording"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    <p data-error-for="purpose" class="hidden mt-1 text-xs text-rose-600"></p>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="w-full sm:w-auto rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50 transition-colors cursor-pointer">
                        Submit Loan Request
                    </button>
                </div>
            </div>
        </form>

        {{-- Kolom Kanan: Riwayat Loan --}}
        <div
            class="lg:col-span-5 bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 space-y-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">My Equipment Loans</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Live status from <code class="text-slate-700">GET
                            /loans</code>.</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2">
                    <input type="search" id="loans-search" placeholder="Search ID or purpose..."
                        class="flex-1 min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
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

            <div id="loans-error" class="hidden px-5 py-3 bg-rose-50 border-b border-rose-200 text-sm text-rose-700">
            </div>

            <div id="loans-list" class="divide-y divide-slate-100">
                <p class="px-5 py-8 text-center text-sm text-slate-400">Loading your loans...</p>
            </div>

            <div id="loans-empty" class="hidden px-5 py-10 text-center text-sm text-slate-500">
                No loan records match the current filter.
            </div>
        </div>
    </div>
</section>
