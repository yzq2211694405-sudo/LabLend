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
            class="lg:col-span-3 bg-white border border-slate-200/80 rounded-xl p-6 space-y-5 shadow-xs">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900">New Lab Booking Request</h2>
                <span class="text-xs text-slate-500">Hours: <strong id="lab-hours" class="text-slate-700">Select a room</strong> · MYT (1
                    hr/slot, max <strong class="text-slate-700">4 hrs</strong>) · Window: <strong
                        class="text-slate-700">30 days</strong></span>
            </div>

            <div>
                <label for="booking-lab-id" class="block text-sm font-medium text-slate-700 mb-1">Lab Room <span
                        class="text-rose-500">*</span></label>
                <select id="booking-lab-id" name="lab_id" required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    <option value="" disabled selected>Select a lab room...</option>
                    @forelse ($labs as $lab)
                        <option value="{{ $lab->id }}" data-open="{{ $lab->opening_time }}" data-close="{{ $lab->closing_time }}">{{ $lab->name }}</option>
                    @empty
                        <option disabled>No active labs available</option>
                    @endforelse
                </select>
                <p data-error-for="lab_id" class="hidden mt-1 text-xs text-rose-600"></p>
            </div>

            {{-- Weekly Calendar Selector (1 box = 1 hour, max 4 hours, 30-day window) --}}
            <div class="space-y-3">
                <div class="flex flex-col items-start justify-between gap-2">
                    <span class="block text-sm font-medium text-slate-700">Select Date &amp; Slot (Up to 4
                        Consecutive
                        Hours) <span class="text-rose-500">*</span></span>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btn-week-prev"
                            class="hidden rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                            &larr; Prev Week
                        </button>
                        <span id="calendar-week-range"
                            class="text-xs font-medium text-slate-700 min-w-36 text-center"></span>
                        <button type="button" id="btn-week-next"
                            class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-40 disabled:pointer-events-none transition-colors cursor-pointer">
                            Next Week &rarr;
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-3 w-3 rounded border border-slate-300 bg-white inline-block"></span>
                            Available
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-3 w-3 rounded bg-indigo-600 inline-block"></span>
                            Selected (max 4 hrs)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-3 w-3 rounded bg-slate-200 border border-slate-300 inline-block"></span>
                            Booked / Past Time (Unavailable)
                        </span>
                    </div>
                    <button type="button" id="btn-clear-slot"
                        class="text-xs font-medium text-slate-500 hover:text-slate-800 underline cursor-pointer">
                        Clear selection
                    </button>
                </div>

                <div class="overflow-x-auto rounded-lg border border-slate-200">
                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr id="calendar-week-headers" class="bg-slate-50 border-b border-slate-200 text-slate-700">
                                <th class="p-2 text-left font-semibold border-r border-slate-200 w-24">Time</th>
                            </tr>
                        </thead>
                        <tbody id="calendar-slots-body" class="divide-y divide-slate-200">
                        </tbody>
                    </table>
                </div>

                <input type="hidden" id="booking-start" name="start_at" required>
                <input type="hidden" id="booking-end" name="end_at" required>

                <div id="selected-slot-summary"
                    class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2 text-xs text-slate-600">
                    Selected slot: <span id="selected-slot-text" class="font-medium text-slate-800">None — click an
                        available 1-hour box (1 to 4 hrs)</span>
                </div>

                <p id="slot-selection-hint"
                    class="hidden text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-1.5">
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <p data-error-for="start_at" class="hidden text-xs text-rose-600"></p>
                    <p data-error-for="end_at" class="hidden text-xs text-rose-600"></p>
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
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">My Lab Bookings</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Live status from <code class="text-slate-700">GET /bookings</code>.
                    </p>
                </div>
                <button type="button" id="btn-bookings-refresh"
                    class="shrink-0 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                    Refresh
                </button>
            </div>

            <div class="mt-3">
                <select id="bookings-status-filter"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none">
                    <option value="">All Statuses</option>
                    <option value="pending">pending</option>
                    <option value="approved">approved</option>
                    <option value="rejected">rejected</option>
                    <option value="cancelled">cancelled</option>
                </select>
            </div>

            <div id="bookings-error"
                class="hidden mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700">
            </div>

            <div id="bookings-list" class="mt-4 space-y-3 flex-1">
                <p class="text-sm text-slate-400 py-6 text-center">Loading your lab bookings...</p>
            </div>

            <p id="bookings-empty" class="hidden text-sm text-slate-400 py-6 text-center">
                No lab bookings match the current filter.
            </p>
        </div>
    </div>
</section>

<script>
    (() => {
        const MAX_HOURS = 4;
        const MAX_DAYS_AHEAD = 30;
        const DAYS_PER_PAGE = 7;

        const headerRow = document.getElementById('calendar-week-headers');
        const bodyEl = document.getElementById('calendar-slots-body');
        const weekRangeEl = document.getElementById('calendar-week-range');
        const prevBtn = document.getElementById('btn-week-prev');
        const nextBtn = document.getElementById('btn-week-next');
        const clearBtn = document.getElementById('btn-clear-slot');
        const startInput = document.getElementById('booking-start');
        const endInput = document.getElementById('booking-end');
        const summaryTextEl = document.getElementById('selected-slot-text');
        const hintEl = document.getElementById('slot-selection-hint');
        const labSelect = document.getElementById('booking-lab-id');

        if (!headerRow || !bodyEl) return;

        let dayOffset = 0;
        let selection = null;
        let rawBookedSlots = [];
        let legacyBookedKeys = new Set();

        function campusNow() {
            const parts = new Intl.DateTimeFormat('sv-SE', {
                timeZone: 'Asia/Kuala_Lumpur', dateStyle: 'short', timeStyle: 'medium'
            }).format(new Date());
            return new Date(parts.replace(' ', 'T'));
        }

        function startOfDay(date) {
            return new Date(date.getFullYear(), date.getMonth(), date.getDate(), 0, 0, 0, 0);
        }

        function addDays(date, days) {
            const d = new Date(date);
            d.setDate(d.getDate() + days);
            return d;
        }

        function pad2(n) {
            return String(n).padStart(2, '0');
        }

        function formatDateISO(date) {
            return `${date.getFullYear()}-${pad2(date.getMonth() + 1)}-${pad2(date.getDate())}`;
        }

        function formatDateLocalInput(dateStr, hour) {
            return `${dateStr}T${pad2(hour)}:00:00+08:00`;
        }

        function formatShortDate(date) {
            return date.toLocaleDateString('en-GB', {
                day: '2-digit',
                month: 'short'
            });
        }

        function formatDayName(date) {
            return date.toLocaleDateString('en-GB', {
                weekday: 'short'
            });
        }

        function parseApiDate(value) {
            if (!value) return null;
            const raw = String(value).trim();
            const normalized = raw.includes('T') ? raw : raw.replace(' ', 'T');
            const hasTz = /(Z|[+-]\d{2}:?\d{2})$/i.test(normalized);
            const d = new Date(hasTz ? normalized : `${normalized}Z`);
            return Number.isNaN(d.getTime()) ? null : d;
        }

        function showHint(msg = '') {
            if (!hintEl) return;
            if (!msg) {
                hintEl.textContent = '';
                hintEl.classList.add('hidden');
                return;
            }
            hintEl.textContent = msg;
            hintEl.classList.remove('hidden');
        }

        function clearSelection() {
            selection = null;
            startInput.value = '';
            endInput.value = '';
            summaryTextEl.textContent = 'None — click an available 1-hour box (1 to 4 hrs)';
            showHint('');
        }

        function syncInputsFromSelection() {
            if (!selection) {
                clearSelection();
                return;
            }
            const hours = selection.endHour - selection.startHour;
            startInput.value = formatDateLocalInput(selection.dateStr, selection.startHour);
            endInput.value = formatDateLocalInput(selection.dateStr, selection.endHour);

            const [y, m, d] = selection.dateStr.split('-').map(Number);
            const dayObj = new Date(y, m - 1, d);
            summaryTextEl.textContent =
                `${formatDayName(dayObj)}, ${formatShortDate(dayObj)} · ${pad2(selection.startHour)}:00–${pad2(selection.endHour)}:00 (${hours} ${hours === 1 ? 'hr' : 'hrs'})`;
        }

        function isPastSlot(dayDate, hour, now = campusNow()) {
            const todayStart = startOfDay(now);
            const targetDayStart = startOfDay(dayDate);

            if (targetDayStart < todayStart) return true;
            if (targetDayStart > todayStart) return false;

            const slotStart = new Date(dayDate.getFullYear(), dayDate.getMonth(), dayDate.getDate(), hour, 0, 0, 0);
            return slotStart <= now;
        }

        function getSlotBlockStatus(dayDate, hour) {
            const slotKey = `${formatDateISO(dayDate)}T${pad2(hour)}:00`;
            if (legacyBookedKeys.has(slotKey)) return 'approved';

            const selectedLabId = Number(labSelect?.value || 0);
            if (!selectedLabId || !rawBookedSlots.length) return null;

            const slotStartMs = Date.parse(formatDateLocalInput(formatDateISO(dayDate), hour));
            const slotEndMs = slotStartMs + 3600000;

            let blocked = null;
            for (const slot of rawBookedSlots) {
                if (Number(slot.lab_id) !== selectedLabId) continue;

                const bStart = parseApiDate(slot.start_at);
                const bEnd = parseApiDate(slot.end_at);
                if (!bStart || !bEnd) continue;

                if (slotStartMs < bEnd.getTime() && slotEndMs > bStart.getTime()) {
                    const st = String(slot.status || '').toLowerCase();
                    if (st === 'approved') return 'approved';
                    if (st === 'pending') blocked = 'pending';
                }
            }
            return blocked;
        }

        function isSlotUnavailable(dayDate, hour, now = campusNow()) {
            return isPastSlot(dayDate, hour, now) || getSlotBlockStatus(dayDate, hour) !== null;
        }

        function isRangeAvailable(dateStr, rangeStartHour, rangeEndHour, now = campusNow()) {
            const [y, m, d] = dateStr.split('-').map(Number);
            const dayObj = new Date(y, m - 1, d);
            for (let h = rangeStartHour; h < rangeEndHour; h++) {
                if (isSlotUnavailable(dayObj, h, now)) {
                    return false;
                }
            }
            return true;
        }

        function isHourSelected(dateStr, hour) {
            if (!selection || selection.dateStr !== dateStr) return false;
            return hour >= selection.startHour && hour < selection.endHour;
        }

        function handleSlotClick(dayDate, hour) {
            const now = campusNow();
            if (isSlotUnavailable(dayDate, hour, now)) return;

            const dateStr = formatDateISO(dayDate);
            showHint('');

            if (!selection || selection.dateStr !== dateStr) {
                selection = {
                    dateStr,
                    startHour: hour,
                    endHour: hour + 1
                };
                syncInputsFromSelection();
                renderCalendar();
                return;
            }

            if (isHourSelected(dateStr, hour)) {
                const currentHours = selection.endHour - selection.startHour;
                if (currentHours === 1) {
                    clearSelection();
                } else {
                    selection = {
                        dateStr,
                        startHour: hour,
                        endHour: hour + 1
                    };
                    syncInputsFromSelection();
                }
                renderCalendar();
                return;
            }

            const newStart = Math.min(selection.startHour, hour);
            const newEnd = Math.max(selection.endHour, hour + 1);
            const spanHours = newEnd - newStart;

            if (spanHours > MAX_HOURS) {
                showHint(
                    `Maximum booking duration is ${MAX_HOURS} consecutive hours. Starting a new 1-hour selection.`
                );
                selection = {
                    dateStr,
                    startHour: hour,
                    endHour: hour + 1
                };
                syncInputsFromSelection();
                renderCalendar();
                return;
            }

            if (!isRangeAvailable(dateStr, newStart, newEnd, now)) {
                showHint('Cannot span across unavailable/booked/past slots. Starting a new 1-hour selection.');
                selection = {
                    dateStr,
                    startHour: hour,
                    endHour: hour + 1
                };
                syncInputsFromSelection();
                renderCalendar();
                return;
            }

            selection = {
                dateStr,
                startHour: newStart,
                endHour: newEnd
            };
            syncInputsFromSelection();
            renderCalendar();
        }

        function updateNavButtons(today, maxDate) {
            prevBtn.classList.toggle('hidden', dayOffset <= 0);
            const nextOffset = dayOffset + DAYS_PER_PAGE;
            nextBtn.disabled = addDays(today, nextOffset) > maxDate;
        }

        window.setBookedLabSlots = function(slots = []) {
            if (!Array.isArray(slots)) slots = [];
            if (slots.length && typeof slots[0] === 'string') {
                legacyBookedKeys = new Set(slots);
                rawBookedSlots = [];
            } else {
                legacyBookedKeys = new Set();
                rawBookedSlots = slots;
            }
            if (selection && !isRangeAvailable(selection.dateStr, selection.startHour, selection.endHour)) {
                clearSelection();
                showHint('Selected slot is no longer available and was cleared.');
            }
            renderCalendar();
        };

        function renderCalendar() {
            const now = campusNow();
            const today = startOfDay(now);
            const maxDate = addDays(today, MAX_DAYS_AHEAD);

            const weekStart = addDays(today, dayOffset);
            const days = [];
            for (let i = 0; i < DAYS_PER_PAGE; i++) {
                const d = addDays(weekStart, i);
                if (d <= maxDate) {
                    days.push(d);
                }
            }

            const firstVisible = days[0] || today;
            const lastVisible = days[days.length - 1] || today;
            weekRangeEl.textContent = `${formatShortDate(firstVisible)} – ${formatShortDate(lastVisible)}`;

            updateNavButtons(today, maxDate);

            headerRow.innerHTML =
                `<th class="p-2 text-left font-semibold border-r border-slate-200 w-24">Time</th>`;
            days.forEach((d) => {
                const isToday = formatDateISO(d) === formatDateISO(today);
                const th = document.createElement('th');
                th.className = `p-2 text-center font-semibold border-r last:border-r-0 border-slate-200 min-w-20 ${
                    isToday ? 'bg-indigo-50/70 text-indigo-900' : 'text-slate-700'
                }`;
                th.innerHTML =
                    `<div>${formatDayName(d)}</div><div class="text-[11px] font-normal text-slate-500">${formatShortDate(d)}</div>`;
                headerRow.appendChild(th);
            });

            bodyEl.innerHTML = '';
            const room = labSelect.selectedOptions[0]?.dataset;
            const hours = document.getElementById('lab-hours');
            if (!room?.open || !room.close) {
                hours.textContent = labSelect.options.length > 1 && labSelect.options[1].value && !labSelect.options[1].disabled
                    ? 'Select a room' : 'No active labs';
                return;
            }
            hours.textContent = room.open.slice(0, 5) + '–' + room.close.slice(0, 5);
            const firstHour = Number(room.open.slice(0, 2)) + (room.open.slice(3) > '00:00' ? 1 : 0);
            const endHour = Number(room.close.slice(0, 2));
            if (firstHour >= endHour) showHint('No full one-hour slots available for this room.');
            for (let hour = firstHour; hour < endHour; hour++) {
                const tr = document.createElement('tr');
                const timeLabel = `${pad2(hour)}:00–${pad2(hour + 1)}:00`;

                const timeTd = document.createElement('td');
                timeTd.className =
                    'p-1.5 font-medium text-slate-600 bg-slate-50/60 border-r border-slate-200 whitespace-nowrap';
                timeTd.textContent = timeLabel;
                tr.appendChild(timeTd);

                days.forEach((d) => {
                    const dateStr = formatDateISO(d);
                    const slotKey = `${dateStr}T${pad2(hour)}:00`;
                    const past = isPastSlot(d, hour, now);
                    const blockStatus = past ? null : getSlotBlockStatus(d, hour);
                    const unavailable = past || blockStatus !== null;
                    const selected = !unavailable && isHourSelected(dateStr, hour);

                    const td = document.createElement('td');
                    td.className = 'p-1 border-r last:border-r-0 border-slate-200 text-center';

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.dataset.slotKey = slotKey;

                    if (past) {
                        btn.disabled = true;
                        btn.setAttribute('aria-disabled', 'true');
                        btn.className =
                            'w-full rounded py-1.5 px-1 text-[11px] font-medium bg-slate-200 text-slate-400 cursor-not-allowed select-none';
                        btn.textContent = 'Past';
                    } else if (blockStatus === 'approved') {
                        btn.disabled = true;
                        btn.setAttribute('aria-disabled', 'true');
                        btn.className =
                            'w-full rounded py-1.5 px-1 text-[11px] font-medium bg-rose-50 text-rose-500 border border-rose-200 cursor-not-allowed select-none';
                        btn.textContent = 'Booked';
                    } else if (blockStatus === 'pending') {
                        btn.disabled = true;
                        btn.setAttribute('aria-disabled', 'true');
                        btn.className =
                            'w-full rounded py-1.5 px-1 text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200 cursor-not-allowed select-none';
                        btn.textContent = 'Pending';
                    } else if (selected) {
                        btn.className =
                            'w-full rounded py-1.5 px-1 text-[11px] font-semibold bg-indigo-600 text-white cursor-pointer transition-colors';
                        btn.textContent = 'Selected';
                    } else {
                        btn.className =
                            'w-full rounded py-1.5 px-1 text-[11px] font-medium bg-white text-slate-700 hover:bg-indigo-50 hover:text-indigo-700 border border-slate-200 cursor-pointer transition-colors';
                        btn.textContent = 'Open';
                    }

                    if (!unavailable) {
                        btn.addEventListener('click', () => handleSlotClick(d, hour));
                    }
                    td.appendChild(btn);
                    tr.appendChild(td);
                });

                bodyEl.appendChild(tr);
            }
        }

        prevBtn.addEventListener('click', () => {
            dayOffset = Math.max(0, dayOffset - DAYS_PER_PAGE);
            renderCalendar();
        });

        nextBtn.addEventListener('click', () => {
            const today = startOfDay(campusNow());
            const maxDate = addDays(today, MAX_DAYS_AHEAD);
            const candidate = dayOffset + DAYS_PER_PAGE;
            if (addDays(today, candidate) <= maxDate) {
                dayOffset = candidate;
                renderCalendar();
            }
        });

        clearBtn?.addEventListener('click', () => {
            clearSelection();
            renderCalendar();
        });

        labSelect?.addEventListener('change', () => {
            clearSelection();
            renderCalendar();
        });

        renderCalendar();
    })();
</script>
