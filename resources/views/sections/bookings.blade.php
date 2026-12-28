<section data-tab-panel="bookings" class="hidden space-y-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Book a Lab Room</h1>
        <p class="mt-1 text-sm text-slate-500">
            Reserve one lab room per request via <code class="text-slate-700">POST /bookings</code>. Bookings are
            independent of equipment loans.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
        <form id="form-booking"
            class="lg:col-span-3 bg-white border border-slate-200/80 rounded-xl p-6 space-y-4 shadow-xs">
            @csrf
            <h2 class="text-base font-semibold text-slate-900">New Lab Booking Request</h2>

            <div>
                <label for="booking-lab-id" class="block text-sm font-medium text-slate-700 mb-1">Lab ID <span
                        class="text-rose-500">*</span></label>
                <input type="number" id="booking-lab-id" name="lab_id" min="1" required placeholder="e.g. 1"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                <p class="mt-1 text-[11px] text-slate-500">Seeded IDs: 1 = Programming Lab, 2 = Networks Lab, 3 = AI
                    Lab, 4 = Media Lab (dropdown replaces this once <code class="text-slate-700">GET /labs</code> is
                    added).</p>
                <p data-error-for="lab_id" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="booking-start" class="block text-sm font-medium text-slate-700 mb-1">Start Time <span
                            class="text-rose-500">*</span></label>
                    <input type="datetime-local" id="booking-start" name="start_at" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    <p data-error-for="start_at" class="hidden mt-1 text-xs text-rose-600"></p>
                </div>

                <div>
                    <label for="booking-end" class="block text-sm font-medium text-slate-700 mb-1">End Time <span
                            class="text-rose-500">*</span></label>
                    <input type="datetime-local" id="booking-end" name="end_at" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    <p data-error-for="end_at" class="hidden mt-1 text-xs text-rose-600"></p>
                </div>
            </div>

            <div>
                <label for="booking-purpose" class="block text-sm font-medium text-slate-700 mb-1">Purpose <span
                        class="text-rose-500">*</span></label>
                <textarea id="booking-purpose" name="purpose" rows="3" maxlength="255" required
                    placeholder="e.g. CCS3402 group testing session"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none resize-y"></textarea>
                <p data-error-for="purpose" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>

            <div class="pt-1 flex justify-end">
                <button type="submit"
                    class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-800 disabled:opacity-50 transition-colors cursor-pointer">
                    Submit Booking Request
                </button>
            </div>
        </form>

        <div class="lg:col-span-2 bg-white border border-slate-200/80 rounded-xl p-6 flex flex-col shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Submitted This Session</h2>
            <p class="text-xs text-slate-500 mt-1">
                Displays booking responses returned in this session until <code class="text-slate-700">GET
                    /bookings</code> is added.
            </p>
            <div id="booking-session-list" class="mt-4 space-y-3 flex-1">
                <p class="text-sm text-slate-400 py-6 text-center">No lab bookings submitted yet.</p>
            </div>
        </div>
    </div>
</section>
