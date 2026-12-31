<section data-tab-panel="availability" class="hidden space-y-5">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Equipment Availability</h1>
        <p class="mt-1 text-sm text-slate-500">
            Select a time range to fetch only active, non-conflicting devices from <code class="text-slate-700">GET
                /availability</code>.
        </p>
    </div>

    <form id="form-availability-window"
        class="bg-white border border-slate-200/80 rounded-xl p-4 sm:p-5 space-y-4 shadow-xs">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-end">
            <div>
                <label for="avail-start" class="block text-xs font-medium text-slate-600 mb-1">Start Time *</label>
                <input type="datetime-local" id="avail-start" name="start_at" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <p data-error-for="start_at" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>

            <div>
                <label for="avail-end" class="block text-xs font-medium text-slate-600 mb-1">End Time *</label>
                <input type="datetime-local" id="avail-end" name="end_at" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <p data-error-for="end_at" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>

            <div>
                <label for="avail-search" class="block text-xs font-medium text-slate-600 mb-1">Search Tag /
                    Name</label>
                <input type="search" id="avail-search" placeholder="e.g. EQ-001, Canon"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
            </div>

            <div class="flex gap-2">
                <button type="submit"
                    class="flex-1 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50 transition-colors cursor-pointer">
                    Check
                </button>
                <button type="button" id="btn-avail-reset"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                    Reset
                </button>
            </div>
        </div>

        <div
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-500 border-t border-slate-100 pt-3">
            <div class="flex items-center gap-3">
                <label for="avail-category" class="font-medium text-slate-600">Category Filter:</label>
                <select id="avail-category"
                    class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    <option value="">All Categories</option>
                </select>
            </div>
            <span id="avail-count" class="tabular-nums">0 devices available</span>
        </div>
    </form>

    <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
        <div id="avail-error" class="hidden px-5 py-3 bg-rose-50 border-b border-rose-200 text-sm text-rose-700"></div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Asset Tag</th>
                        <th class="px-5 py-3">Device Name</th>
                        <th class="px-5 py-3">Category</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody id="avail-tbody" class="divide-y divide-slate-100 bg-white">
                    <tr>
                        <td colspan="5" class="px-5 py-8 text-center text-slate-400">Checking available devices...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div id="avail-empty" class="hidden px-5 py-10 text-center space-y-1.5">
            <p class="text-sm font-medium text-slate-700">No devices are available for this time window.</p>
            <p class="text-xs text-slate-500">Try choosing a different date or shorter period, then click Check again.
            </p>
        </div>
    </div>
</section>
