import { setupResources } from './resources.js';

const refreshResources = setupResources(document.getElementById('resource-manager'), { apiFetch, statusBadge, showToast });

const state = {
    availableEquipment: [],
    equipmentDirectory: new Map(),
    selectedEquipmentIds: new Set(),
    loans: [],
    pendingBookings: [],
    pendingLoans: [],
    sessionBookings: [],
    approvalsLog: [],
    maintenanceLog: [],
    activeWindow: { start_at: "", end_at: "" },
    bookings: [],
    bookedSlots: [],
    equipmentGroups: [],
    selectedGroupQty: new Map(),
    maintenanceData: {
        pending_loans: [],
        active_loan_items: [],
        recently_returned_items: [],
        maintenance_equipment: [],
        active_equipment: [],
    },
};

function config() {
    return window.LABLEND_CONFIG || { routes: {}, permissions: {} };
}

function buildUrl(template, id) {
    return String(template || "").replace("__ID__", encodeURIComponent(id));
}

function escapeHtml(value) {
    if (value === null || value === undefined) return "";
    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function pad2(n) {
    return String(n).padStart(2, "0");
}

function toLocalInputValue(date) {
    return `${date.getFullYear()}-${pad2(date.getMonth() + 1)}-${pad2(
        date.getDate()
    )}T${pad2(date.getHours())}:${pad2(date.getMinutes())}`;
}

function getDefaultWindow() {
    const start = new Date();
    start.setSeconds(0, 0);
    start.setMinutes(0);
    start.setHours(start.getHours() + 2);

    const end = new Date(start.getTime() + 2 * 60 * 60 * 1000);
    return {
        start: toLocalInputValue(start),
        end: toLocalInputValue(end),
    };
}

function formatDateTimeForApi(localVal) {
    if (!localVal) return "";
    const raw = String(localVal).trim();
    const normalized = raw.includes("T") ? raw : raw.replace(" ", "T");
    const d = new Date(normalized);
    if (Number.isNaN(d.getTime())) return raw;

    return `${d.getUTCFullYear()}-${pad2(d.getUTCMonth() + 1)}-${pad2(
        d.getUTCDate()
    )} ${pad2(d.getUTCHours())}:${pad2(d.getUTCMinutes())}:00`;
}

function formatDisplayDate(value) {
    if (!value) return "—";
    const d = new Date(String(value).replace(" ", "T"));
    if (Number.isNaN(d.getTime())) return String(value);
    return d.toLocaleString("en-MY", {
        day: "2-digit",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
}

function statusBadge(status) {
    const raw = String(status || "unknown").toLowerCase();
    const styles = {
        active: "bg-emerald-50 text-emerald-700 border-emerald-200",
        approved: "bg-emerald-50 text-emerald-700 border-emerald-200",
        resolved: "bg-emerald-50 text-emerald-700 border-emerald-200",
        pending: "bg-amber-50 text-amber-700 border-amber-200",
        open: "bg-amber-50 text-amber-700 border-amber-200",
        in_progress: "bg-indigo-50 text-indigo-700 border-indigo-200",
        maintenance: "bg-amber-50 text-amber-700 border-amber-200",
        rejected: "bg-rose-50 text-rose-700 border-rose-200",
        cancelled: "bg-slate-100 text-slate-600 border-slate-200",
        retired: "bg-slate-100 text-slate-600 border-slate-200",
    };
    const dots = {
        active: "bg-emerald-500",
        approved: "bg-emerald-500",
        resolved: "bg-emerald-500",
        pending: "bg-amber-500",
        open: "bg-amber-500",
        in_progress: "bg-indigo-500",
        maintenance: "bg-amber-500",
        rejected: "bg-rose-500",
        cancelled: "bg-slate-400",
        retired: "bg-slate-400",
    };
    const cls = styles[raw] || "bg-slate-100 text-slate-600 border-slate-200";
    const dot = dots[raw] || "bg-slate-400";
    return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium border ${cls}"><span class="w-1.5 h-1.5 rounded-full ${dot}"></span>${escapeHtml(
        raw.replace(/_/g, " ")
    )}</span>`;
}

function categoryLabel(item) {
    if (item?.category?.name) return item.category.name;
    if (item?.category_id !== undefined && item?.category_id !== null)
        return `Category #${item.category_id}`;
    return "—";
}

function showToast(message, type = "info") {
    const container = document.getElementById("toast-container");
    if (!container) return;

    const palette = {
        success: "bg-emerald-900 text-white border-emerald-700",
        error: "bg-rose-900 text-white border-rose-700",
        warning: "bg-amber-900 text-white border-amber-700",
        info: "bg-slate-900 text-white border-slate-700",
    };

    const toast = document.createElement("div");
    toast.className = `pointer-events-auto rounded-xl border px-4 py-3 text-sm shadow-lg flex items-start justify-between gap-3 transition-opacity ${
        palette[type] || palette.info
    }`;
    toast.innerHTML = `
        <span class="leading-snug">${escapeHtml(message)}</span>
        <button type="button" class="text-white/70 hover:text-white text-base leading-none cursor-pointer" aria-label="Dismiss">&times;</button>
    `;
    toast
        .querySelector("button")
        .addEventListener("click", () => toast.remove());
    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add("opacity-0");
        setTimeout(() => toast.remove(), 250);
    }, 4500);
}

function clearFormErrors(form) {
    form.querySelectorAll("[data-error-for]").forEach((el) => {
        el.textContent = "";
        el.classList.add("hidden");
    });
}

function showFormErrors(form, errors = {}) {
    Object.entries(errors).forEach(([field, messages]) => {
        const msg = Array.isArray(messages) ? messages[0] : String(messages);
        const slot =
            form.querySelector(`[data-error-for="${CSS.escape(field)}"]`) ||
            form.querySelector(
                `[data-error-for="${CSS.escape(field.split(".")[0])}"]`
            );
        if (slot) {
            slot.textContent = msg;
            slot.classList.remove("hidden");
        }
    });
}

async function apiFetch(url, options = {}) {
    const csrf =
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content") || "";
    const hasBody = options.body !== undefined;
    const headers = {
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-TOKEN": csrf,
        ...(hasBody ? { "Content-Type": "application/json" } : {}),
        ...(options.headers || {}),
    };

    const response = await fetch(url, {
        ...options,
        headers,
        body: hasBody ? JSON.stringify(options.body) : undefined,
    });

    const contentType = response.headers.get("content-type") || "";
    const data = contentType.includes("application/json")
        ? await response.json().catch(() => null)
        : null;

    if (!response.ok) {
        const fallback =
            response.status === 401
                ? "Authentication required (HTTP 401)."
                : response.status === 403
                ? "Forbidden: active lab_admin account required (HTTP 403)."
                : response.status === 409
                ? "Action blocked due to a conflict (HTTP 409)."
                : response.status === 419
                ? "CSRF token expired (HTTP 419). Reload the page."
                : `Request failed (HTTP ${response.status}).`;

        const err = new Error(data?.message || fallback);
        err.status = response.status;
        err.errors = data?.errors || null;
        err.payload = data;
        throw err;
    }

    return { ok: true, status: response.status, data };
}

function openSidebar() {
    const sidebar = document.getElementById("app-sidebar");
    const backdrop = document.getElementById("sidebar-backdrop");
    if (!sidebar || !backdrop) return;
    sidebar.classList.remove("-translate-x-full");
    sidebar.classList.add("translate-x-0");
    backdrop.classList.remove("hidden");
}

function closeSidebar() {
    const sidebar = document.getElementById("app-sidebar");
    const backdrop = document.getElementById("sidebar-backdrop");
    if (!sidebar || !backdrop) return;
    sidebar.classList.add("-translate-x-full");
    sidebar.classList.remove("translate-x-0");
    backdrop.classList.add("hidden");
}

function switchTab(tabName) {
    if (!document.querySelector(`[data-tab-panel="${tabName}"]`)) return;

    document.querySelectorAll("[data-tab-panel]").forEach((panel) => {
        panel.classList.toggle("hidden", panel.dataset.tabPanel !== tabName);
    });

    if (tabName === "resources") refreshResources?.();
    if (tabName === "bookings") loadBookings();
    if (tabName === "loans") {
        loadLoans();
        const s = document.getElementById("loan-start")?.value;
        const e = document.getElementById("loan-end")?.value;
        if (s && e) loadAvailability(s, e);
    }
    if (tabName === "approvals" && config().permissions?.manageApprovals) {
        loadApprovalsQueue();
    }
    if (tabName === "maintenance" && config().permissions?.manageMaintenance) {
        loadMaintenanceData();
    }

    let activeLabel = tabName;
    document.querySelectorAll("[data-tab-btn]").forEach((btn) => {
        const active = btn.dataset.tabBtn === tabName;
        const activeClasses = (btn.dataset.activeClass || "")
            .split(" ")
            .filter(Boolean);
        const inactiveClasses = (btn.dataset.inactiveClass || "")
            .split(" ")
            .filter(Boolean);

        if (active) {
            btn.classList.remove(...inactiveClasses);
            btn.classList.add(...activeClasses);
            btn.setAttribute("aria-current", "page");
            if (btn.dataset.tabLabel) activeLabel = btn.dataset.tabLabel;
        } else {
            btn.classList.remove(...activeClasses);
            btn.classList.add(...inactiveClasses);
            btn.removeAttribute("aria-current");
        }
    });

    const titleEl = document.getElementById("topbar-title");
    if (titleEl) titleEl.textContent = activeLabel;

    closeSidebar();

    if (history.replaceState) {
        history.replaceState(null, "", `#${tabName}`);
    }
}

function postJson(url, payload = {}) {
    return apiFetch(url, {
        method: "POST",
        body: payload,
    });
}

function getSelectedEquipmentIds() {
    const ids = [];
    for (const group of state.equipmentGroups) {
        const qty = state.selectedGroupQty.get(group.group_key) || 0;
        if (qty > 0 && Array.isArray(group.available_equipment_ids)) {
            ids.push(...group.available_equipment_ids.slice(0, qty));
        }
    }
    return ids;
}

function buildFallbackGroups(devices) {
    const map = new Map();
    for (const item of devices) {
        const key = `${item.category_id ?? 0}::${String(item.name || "")
            .trim()
            .toLowerCase()}`;
        if (!map.has(key)) {
            map.set(key, {
                group_key: key,
                name: item.name,
                category_id: item.category_id,
                category: item.category || null,
                total_count: 0,
                available_count: 0,
                available_equipment_ids: [],
                asset_tags: [],
                is_full: false,
            });
        }
        const g = map.get(key);
        g.total_count += 1;
        g.available_count += 1;
        g.available_equipment_ids.push(item.id);
        if (item.asset_tag) g.asset_tags.push(item.asset_tag);
    }
    return Array.from(map.values()).sort((a, b) =>
        String(a.name).localeCompare(String(b.name), undefined, {
            numeric: true,
        })
    );
}

async function loadAvailability(
    startAt = state.activeWindow.start_at,
    endAt = state.activeWindow.end_at
) {
    const errorBox = document.getElementById("loan-avail-error");
    if (errorBox) errorBox.classList.add("hidden");

    const params = new URLSearchParams({ start_at: formatDateTimeForApi(startAt), end_at: formatDateTimeForApi(endAt) });
    try {
        const res = await apiFetch(
            `${config().routes.availability}?${params.toString()}`
        );
        state.activeWindow = { start_at: startAt, end_at: endAt };
        state.availableEquipment = Array.isArray(res.data?.available_equipment)
            ? res.data.available_equipment
            : [];
        state.equipmentGroups = Array.isArray(res.data?.equipment_groups)
            ? res.data.equipment_groups
            : buildFallbackGroups(state.availableEquipment);

        const groupMap = new Map(
            state.equipmentGroups.map((g) => [g.group_key, g])
        );
        let adjusted = false;
        for (const [key, qty] of Array.from(state.selectedGroupQty.entries())) {
            const g = groupMap.get(key);
            if (!g || g.available_count <= 0) {
                state.selectedGroupQty.delete(key);
                adjusted = true;
            } else if (qty > g.available_count) {
                state.selectedGroupQty.set(key, g.available_count);
                adjusted = true;
            }
        }
        if (adjusted) {
            showToast(
                "Selection updated because stock changed for the selected dates.",
                "info"
            );
        }

        populateCategoryOptions();
        renderLoanEquipmentPicker();
        renderOverview();
    } catch (err) {
        state.availableEquipment = [];
        state.equipmentGroups = [];
        if (errorBox) {
            errorBox.textContent = err.message;
            errorBox.classList.remove("hidden");
        }
        populateCategoryOptions();
        renderLoanEquipmentPicker();
        renderOverview();
    }
}

function populateCategoryOptions() {
    const select = document.getElementById("loan-device-category");
    if (!select) return;

    const current = select.value;
    const labels = new Set();
    const source = state.equipmentGroups.length
        ? state.equipmentGroups
        : state.availableEquipment;

    source.forEach((item) => {
        const label = categoryLabel(item);
        if (label && label !== "—") labels.add(label);
    });

    const sorted = Array.from(labels).sort((a, b) => a.localeCompare(b));
    select.innerHTML =
        `<option value="">All Categories</option>` +
        sorted
            .map(
                (label) =>
                    `<option value="${escapeHtml(label)}">${escapeHtml(
                        label
                    )}</option>`
            )
            .join("");

    if (sorted.includes(current)) {
        select.value = current;
    }
}

function renderLoanEquipmentPicker() {
    const picker = document.getElementById("loan-equipment-picker");
    const countEl = document.getElementById("loan-device-count");
    const selectedCountEl = document.getElementById("loan-selected-count");
    const chipsEl = document.getElementById("loan-selected-chips");
    if (!picker) return;

    const search = (document.getElementById("loan-device-search")?.value || "")
        .trim()
        .toLowerCase();
    const category =
        document.getElementById("loan-device-category")?.value || "";

    const totalAvailUnits = state.equipmentGroups.reduce(
        (sum, g) => sum + (Number(g.available_count) || 0),
        0
    );
    if (countEl) {
        countEl.textContent = `${totalAvailUnits} unit${
            totalAvailUnits === 1 ? "" : "s"
        } available (${state.equipmentGroups.length} type${
            state.equipmentGroups.length === 1 ? "" : "s"
        })`;
    }

    const totalSelectedUnits = Array.from(
        state.selectedGroupQty.values()
    ).reduce((sum, n) => sum + n, 0);
    if (selectedCountEl) {
        selectedCountEl.textContent = `(${totalSelectedUnits} selected)`;
    }

    if (chipsEl) {
        const selectedGroups = state.equipmentGroups.filter(
            (g) => (state.selectedGroupQty.get(g.group_key) || 0) > 0
        );
        if (!selectedGroups.length) {
            chipsEl.innerHTML = "";
            chipsEl.classList.add("hidden");
        } else {
            chipsEl.classList.remove("hidden");
            chipsEl.innerHTML = selectedGroups
                .map((g) => {
                    const qty = state.selectedGroupQty.get(g.group_key) || 0;
                    const idx = state.equipmentGroups.indexOf(g);
                    return `
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700">
                            <span>${escapeHtml(g.name)} &times; ${qty}</span>
                            <button type="button" data-remove-group-idx="${idx}" aria-label="Remove"
                                class="text-indigo-500 hover:text-indigo-800 cursor-pointer font-bold leading-none">&times;</button>
                        </span>
                    `;
                })
                .join("");

            chipsEl
                .querySelectorAll("[data-remove-group-idx]")
                .forEach((btn) => {
                    btn.addEventListener("click", () => {
                        const g =
                            state.equipmentGroups[
                                Number(btn.dataset.removeGroupIdx)
                            ];
                        if (g) state.selectedGroupQty.delete(g.group_key);
                        renderLoanEquipmentPicker();
                    });
                });
        }
    }

    const filtered = state.equipmentGroups.filter((g) => {
        const cat = categoryLabel(g);
        if (category && cat !== category) return false;
        if (search) {
            const hay = `${g.name || ""} ${(g.asset_tags || []).join(
                " "
            )} ${cat}`.toLowerCase();
            if (!hay.includes(search)) return false;
        }
        return true;
    });

    if (!filtered.length) {
        picker.innerHTML = `<p class="text-sm text-slate-400 col-span-full py-6 text-center">No equipment matches the current filter.</p>`;
        return;
    }

    picker.innerHTML = filtered
        .map((g) => {
            const idx = state.equipmentGroups.indexOf(g);
            const avail = Number(g.available_count) || 0;
            const total = Number(g.total_count) || 0;
            const isFull = avail <= 0;
            const qty = state.selectedGroupQty.get(g.group_key) || 0;
            const checked = !isFull && qty > 0;
            const cat = categoryLabel(g);

            const stockBadge = isFull
                ? `<span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-700">Fully Booked (0 / ${total})</span>`
                : `<span class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">${avail} / ${total} available</span>`;

            const cardClass = isFull
                ? "border-slate-200 bg-slate-50/90 opacity-65 cursor-not-allowed"
                : checked
                ? "border-indigo-500 bg-indigo-50/40 ring-1 ring-indigo-500/30 cursor-pointer"
                : "border-slate-200 bg-white hover:border-slate-300 cursor-pointer";

            const stepper =
                checked && avail > 1
                    ? `<div class="mt-2 pt-2 border-t border-indigo-100 flex items-center justify-between text-xs">
                        <span class="text-slate-600">Quantity</span>
                        <div class="inline-flex items-center gap-1.5">
                            <button type="button" data-qty-minus="${idx}"
                                class="w-6 h-6 rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 font-semibold cursor-pointer">&minus;</button>
                            <span class="w-5 text-center font-semibold text-slate-900 tabular-nums">${qty}</span>
                            <button type="button" data-qty-plus="${idx}" ${
                          qty >= avail ? "disabled" : ""
                      }
                                class="w-6 h-6 rounded border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 font-semibold disabled:opacity-40 cursor-pointer">+</button>
                        </div>
                    </div>`
                    : "";

            return `
                <div class="rounded-xl border p-3 transition-colors ${cardClass}">
                    <label class="flex items-start gap-2.5 ${
                        isFull ? "cursor-not-allowed" : "cursor-pointer"
                    }">
                        <input type="checkbox" data-group-idx="${idx}" ${
                checked ? "checked" : ""
            } ${isFull ? "disabled" : ""}
                            class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:cursor-not-allowed">
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-sm font-semibold text-slate-900 leading-snug break-words">${escapeHtml(
                                    g.name
                                )}</p>
                            </div>
                            <p class="text-[11px] text-slate-500 truncate">${escapeHtml(
                                cat
                            )}</p>
                            <div>${stockBadge}</div>
                        </div>
                    </label>
                    ${stepper}
                </div>
            `;
        })
        .join("");

    picker.querySelectorAll("input[data-group-idx]").forEach((cb) => {
        cb.addEventListener("change", () => {
            const g = state.equipmentGroups[Number(cb.dataset.groupIdx)];
            if (!g || g.available_count <= 0) return;
            if (cb.checked) {
                state.selectedGroupQty.set(g.group_key, 1);
            } else {
                state.selectedGroupQty.delete(g.group_key);
            }
            renderLoanEquipmentPicker();
        });
    });

    picker.querySelectorAll("[data-qty-minus]").forEach((btn) => {
        btn.addEventListener("click", (e) => {
            e.preventDefault();
            e.stopPropagation();
            const g = state.equipmentGroups[Number(btn.dataset.qtyMinus)];
            if (!g) return;
            const next = (state.selectedGroupQty.get(g.group_key) || 1) - 1;
            if (next <= 0) {
                state.selectedGroupQty.delete(g.group_key);
            } else {
                state.selectedGroupQty.set(g.group_key, next);
            }
            renderLoanEquipmentPicker();
        });
    });

    picker.querySelectorAll("[data-qty-plus]").forEach((btn) => {
        btn.addEventListener("click", (e) => {
            e.preventDefault();
            e.stopPropagation();
            const g = state.equipmentGroups[Number(btn.dataset.qtyPlus)];
            if (!g) return;
            const curr = state.selectedGroupQty.get(g.group_key) || 0;
            if (curr < g.available_count) {
                state.selectedGroupQty.set(g.group_key, curr + 1);
            }
            renderLoanEquipmentPicker();
        });
    });
}

async function loadLoans() {
    const errorBox = document.getElementById("loans-error");
    if (errorBox) errorBox.classList.add("hidden");

    if (!config().user) {
        state.loans = [];
        renderLoansList();
        renderOverview();
        return;
    }

    try {
        const res = await apiFetch(config().routes.loansIndex);
        state.loans = Array.isArray(res.data?.loans) ? res.data.loans : [];
        renderLoansList();
        renderOverview();
    } catch (err) {
        state.loans = [];
        if (errorBox) {
            errorBox.textContent = err.message;
            errorBox.classList.remove("hidden");
        }
        renderLoansList();
        renderOverview();
    }
}

function renderLoansList() {
    const listEl = document.getElementById("loans-list");
    const emptyEl = document.getElementById("loans-empty");
    if (!listEl) return;

    if (!config().user) {
        listEl.innerHTML = `<p class="px-5 py-8 text-center text-sm text-slate-500">Sign in to view your equipment loans.</p>`;
        emptyEl?.classList.add("hidden");
        return;
    }

    const search = (document.getElementById("loans-search")?.value || "")
        .trim()
        .toLowerCase();
    const status = (
        document.getElementById("loans-status-filter")?.value || ""
    ).toLowerCase();

    const filtered = state.loans.filter((loan) => {
        const hay = `${loan.id ?? ""} ${loan.purpose ?? ""}`.toLowerCase();
        const st = String(loan.status || "").toLowerCase();
        if (search && !hay.includes(search)) return false;
        if (status && st !== status) return false;
        return true;
    });

    if (!filtered.length) {
        listEl.innerHTML = "";
        emptyEl?.classList.remove("hidden");
        return;
    }

    emptyEl?.classList.add("hidden");
    listEl.innerHTML = filtered
        .map((loan) => {
            const items = Array.isArray(loan.items) ? loan.items : [];
            const itemsHtml = items.length
                ? `<div class="mt-3 grid grid-cols-1 gap-2">
                ${items
                    .map((item) => {
                        const eqLabel = item.equipment?.asset_tag
                            ? `${item.equipment.asset_tag} · ${
                                  item.equipment.name || ""
                              }`
                            : `Equipment #${item.equipment_id}`;
                        const stateText = item.returned_at
                            ? `Returned ${formatDisplayDate(item.returned_at)}`
                            : item.checked_out_at
                            ? `Checked out ${formatDisplayDate(
                                  item.checked_out_at
                              )}`
                            : "Not picked up yet";
                        return `
                        <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium text-slate-800 truncate">${escapeHtml(
                                    eqLabel
                                )}</span>
                                <span class="font-mono text-[10px] text-slate-400 shrink-0">Item #${escapeHtml(
                                    item.id
                                )}</span>
                            </div>
                            <p class="mt-1 text-slate-500">${escapeHtml(
                                stateText
                            )}</p>
                            ${
                                item.condition_on_return
                                    ? `<p class="mt-0.5 text-slate-600">Condition: ${escapeHtml(
                                          item.condition_on_return
                                      )}</p>`
                                    : ""
                            }
                        </div>
                    `;
                    })
                    .join("")}
               </div>`
                : `<p class="mt-2 text-xs text-slate-400">No items attached.</p>`;

            return `
            <div class="p-5">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs text-slate-500">Loan #${escapeHtml(
                                loan.id
                            )}</span>
                            ${statusBadge(loan.status)}
                        </div>
                        <p class="mt-1 text-sm font-medium text-slate-900">${escapeHtml(
                            loan.purpose
                        )}</p>
                        <p class="text-xs text-slate-500 mt-0.5">
                            ${escapeHtml(
                                formatDisplayDate(loan.start_at)
                            )} &rarr; ${escapeHtml(
                formatDisplayDate(loan.end_at)
            )}
                        </p>
                    </div>
                    <span class="text-xs text-slate-500 shrink-0">${
                        items.length
                    } device${items.length === 1 ? "" : "s"}</span>
                </div>
                ${itemsHtml}
            </div>
        `;
        })
        .join("");
}

async function loadBookings() {
    const errorBox = document.getElementById("bookings-error");
    if (errorBox) errorBox.classList.add("hidden");

    if (!config().user || !config().routes.bookingsIndex) {
        state.bookings = [];
        renderBookingsList();
        renderOverview();
        return;
    }

    try {
        const res = await apiFetch(config().routes.bookingsIndex);
        state.bookings = Array.isArray(res.data?.bookings)
            ? res.data.bookings
            : [];
        renderBookingsList();
        renderOverview();
    } catch (err) {
        state.bookings = [];
        if (errorBox) {
            errorBox.textContent = err.message;
            errorBox.classList.remove("hidden");
        }
        renderBookingsList();
        renderOverview();
    }

    await loadBookedSlots();
}

function parseApiDate(value) {
    if (!value) return null;
    const raw = String(value).trim();
    const normalized = raw.includes("T") ? raw : raw.replace(" ", "T");
    const hasTz = /(Z|[+-]\d{2}:?\d{2})$/i.test(normalized);
    const d = new Date(hasTz ? normalized : `${normalized}Z`);
    return Number.isNaN(d.getTime()) ? null : d;
}

function getSlotBlockStatus(labId, slotStartDate, slotEndDate) {
    const targetLabId = Number(labId);
    const startMs = slotStartDate.getTime();
    const endMs = slotEndDate.getTime();
    let blocked = null;

    for (const slot of state.bookedSlots) {
        if (Number(slot.lab_id) !== targetLabId) continue;

        const bStart = parseApiDate(slot.start_at);
        const bEnd = parseApiDate(slot.end_at);
        if (!bStart || !bEnd) continue;

        if (startMs < bEnd.getTime() && endMs > bStart.getTime()) {
            const st = String(slot.status || "").toLowerCase();
            if (st === "approved") return "approved";
            if (st === "pending") blocked = "pending";
        }
    }

    return blocked;
}

async function loadBookedSlots() {
    if (!config().user || !config().routes.bookedSlots) return;

    try {
        const res = await apiFetch(config().routes.bookedSlots);
        state.bookedSlots = Array.isArray(res.data?.booked_slots)
            ? res.data.booked_slots
            : [];
    } catch {
        state.bookedSlots = [];
    }

    if (typeof window.setBookedLabSlots === "function") {
        window.setBookedLabSlots(state.bookedSlots);
    }
}

function renderBookingsList() {
    const listEl = document.getElementById("bookings-list");
    const emptyEl = document.getElementById("bookings-empty");
    if (!listEl) return;

    const status = (
        document.getElementById("bookings-status-filter")?.value || ""
    ).toLowerCase();
    const filtered = state.bookings.filter((b) => {
        if (status && String(b.status || "").toLowerCase() !== status)
            return false;
        return true;
    });

    if (!filtered.length) {
        listEl.innerHTML = "";
        emptyEl?.classList.remove("hidden");
        return;
    }

    emptyEl?.classList.add("hidden");
    listEl.innerHTML = filtered
        .map((b) => {
            const labName = b.lab?.name || `Lab #${b.lab_id}`;
            const labBuilding = b.lab?.building ? ` · ${b.lab.building}` : "";
            const decidedText = b.decided_at
                ? `<p class="text-[11px] text-slate-400">Decided ${escapeHtml(
                      formatDisplayDate(b.decided_at)
                  )}</p>`
                : "";

            return `
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm space-y-1">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-medium text-slate-900">Booking #${escapeHtml(
                        b.id
                    )} &middot; ${escapeHtml(labName)}${escapeHtml(
                labBuilding
            )}</span>
                    ${statusBadge(b.status)}
                </div>
                <p class="text-xs text-slate-600">${escapeHtml(b.purpose)}</p>
                <p class="text-[11px] text-slate-400">${escapeHtml(
                    formatDisplayDate(b.start_at)
                )} &rarr; ${escapeHtml(formatDisplayDate(b.end_at))}</p>
                ${decidedText}
            </div>
        `;
        })
        .join("");
}

async function handleApprovalDecision(btn, kind, id, action) {
    const routeKey =
        kind === "booking"
            ? action === "approve"
                ? "bookingApprove"
                : "bookingReject"
            : action === "approve"
            ? "loanApprove"
            : "loanReject";
    const url = buildUrl(config().routes[routeKey], id);
    const label = `${action === "approve" ? "Approve" : "Reject"} ${
        kind === "booking" ? "Booking" : "Loan"
    } #${id}`;
    const logContainer =
        kind === "booking" ? "admin-approvals-log" : "admin-maintenance-log";
    const logArr =
        kind === "booking" ? state.approvalsLog : state.maintenanceLog;

    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Processing...";

    try {
        const res = await postJson(url, {});
        appendLog(logContainer, logArr, {
            ok: true,
            status: res.status,
            label,
            message: res.data?.message || "Decision saved.",
        });
        showToast(`${label}: succeeded.`, "success");

        const tasks = [loadLoans(), loadBookings()];
        if (config().permissions?.manageApprovals)
            tasks.push(loadApprovalsQueue());
        if (config().permissions?.manageMaintenance)
            tasks.push(loadMaintenanceData());
        if (state.activeWindow.start_at && state.activeWindow.end_at) {
            tasks.push(
                loadAvailability(
                    state.activeWindow.start_at,
                    state.activeWindow.end_at
                )
            );
        }
        await Promise.all(tasks);
    } catch (err) {
        appendLog(logContainer, logArr, {
            ok: false,
            status: err.status || "ERR",
            label,
            message: err.message,
        });
        showToast(err.message, "error");
        btn.disabled = false;
        btn.textContent = origText;
    }
}

function overviewBaseName(name) {
    const trimmed = String(name || "").trim();
    const stripped = trimmed.replace(/\s+#?\d{1,2}$/, "");
    return stripped || trimmed || "Unnamed Device";
}

function overviewWaitTime(dateInput) {
    if (!dateInput) return "";
    const ts = new Date(dateInput).getTime();
    if (!Number.isFinite(ts)) return "";
    const diffMs = Date.now() - ts;
    if (diffMs < 60000) return "Just now";
    const mins = Math.floor(diffMs / 60000);
    if (mins < 60) return `Waiting ${mins}m`;
    const hours = Math.floor(mins / 60);
    if (hours < 24) return `Waiting ${hours}h`;
    const days = Math.floor(hours / 24);
    return `Waiting ${days}d`;
}

function overviewIsCheckedOut(item) {
    return Boolean(
        item?.is_checked_out || (item?.checked_out_at && !item?.returned_at)
    );
}

function renderAdminOverview() {
    if (!document.getElementById("admin-overview-dashboard")) return;

    const setText = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = String(val ?? "");
    };

    const pendingBookings = Array.isArray(state.pendingBookings)
        ? state.pendingBookings
        : [];
    const maint = state.maintenanceData || {};
    const pendingLoans = Array.isArray(maint.pending_loans)
        ? maint.pending_loans
        : [];
    const activeItems = Array.isArray(maint.active_loan_items)
        ? maint.active_loan_items
        : [];
    const returnedItems = Array.isArray(maint.recently_returned_items)
        ? maint.recently_returned_items
        : [];
    const maintenanceEq = Array.isArray(maint.maintenance_equipment)
        ? maint.maintenance_equipment
        : [];
    const activeEq = Array.isArray(maint.active_equipment)
        ? maint.active_equipment
        : [];

    const totalPending = pendingBookings.length + pendingLoans.length;
    const checkedOutItems = activeItems.filter(overviewIsCheckedOut);
    const awaitingPickupCount = activeItems.length - checkedOutItems.length;
    const totalEq = activeEq.length + maintenanceEq.length;
    const overdueCount = activeItems.filter((item) => {
        const end = item.loan?.end_at || item.end_at;
        const endMs = end ? new Date(end).getTime() : NaN;
        return (
            Number.isFinite(endMs) &&
            endMs < Date.now() &&
            !item.returned_at &&
            overviewIsCheckedOut(item)
        );
    }).length;

    // 1. KPI Cards
    setText("ov-kpi-bookings", pendingBookings.length);
    setText(
        "ov-kpi-bookings-sub",
        pendingBookings.length > 0 ? "Awaiting lab approval" : "All caught up"
    );

    setText("ov-kpi-loans", pendingLoans.length);
    setText(
        "ov-kpi-loans-sub",
        pendingLoans.length > 0 ? "Awaiting loan approval" : "All caught up"
    );

    setText("ov-kpi-active-out", checkedOutItems.length);
    setText(
        "ov-kpi-active-out-sub",
        overdueCount > 0
            ? `${overdueCount} overdue · ${awaitingPickupCount} awaiting pickup`
            : `${awaitingPickupCount} approved, awaiting pickup`
    );

    setText("ov-kpi-health", `${activeEq.length} / ${totalEq}`);
    const healthSub = document.getElementById("ov-kpi-health-sub");
    if (healthSub) {
        if (maintenanceEq.length > 0) {
            healthSub.textContent = `${maintenanceEq.length} hidden for maintenance`;
            healthSub.className = "mt-1 text-xs font-medium text-[#DC2626]";
        } else {
            healthSub.textContent =
                totalEq > 0 ? "All devices healthy" : "No inventory loaded";
            healthSub.className = "mt-1 text-xs text-slate-500";
        }
    }

    const totalBadge = document.getElementById("ov-pending-total-badge");
    if (totalBadge) {
        totalBadge.textContent = String(totalPending);
        totalBadge.classList.toggle("hidden", totalPending === 0);
    }

    // 2. Needs Attention Queue (oldest first, max 6)
    const attentionEl = document.getElementById("ov-needs-attention-list");
    if (attentionEl) {
        const combined = [
            ...pendingBookings.map((b) => ({
                kind: "lab",
                id: b.id,
                title:
                    b.lab_room?.name ||
                    b.room?.name ||
                    b.lab?.name ||
                    `Lab Booking #${b.id}`,
                requester: b.user?.name || "Member",
                startAt: b.start_at,
                createdAt: b.created_at || b.start_at,
            })),
            ...pendingLoans.map((l) => {
                const counts = new Map();
                (Array.isArray(l.items) ? l.items : []).forEach((it) => {
                    const base = overviewBaseName(
                        it.equipment?.name || `Device #${it.equipment_id}`
                    );
                    counts.set(base, (counts.get(base) || 0) + 1);
                });
                const summary = counts.size
                    ? [...counts.entries()]
                          .map(([name, qty]) => `${name} ×${qty}`)
                          .join(", ")
                    : `Equipment Loan #${l.id}`;
                return {
                    kind: "loan",
                    id: l.id,
                    title: summary,
                    requester: l.user?.name || "Student",
                    startAt: l.start_at,
                    createdAt: l.created_at || l.start_at,
                };
            }),
        ]
            .sort((a, b) => {
                const ta = new Date(a.createdAt || 0).getTime() || 0;
                const tb = new Date(b.createdAt || 0).getTime() || 0;
                return ta - tb;
            })
            .slice(0, 6);

        if (!combined.length) {
            attentionEl.innerHTML = `<p class="px-5 py-10 text-center text-sm text-slate-500">Queue is clear &mdash; no pending bookings or loans right now.</p>`;
        } else {
            attentionEl.innerHTML = combined
                .map((row) => {
                    const badgeClass =
                        row.kind === "lab"
                            ? "bg-[#DBEAFE] text-[#1E40AF]"
                            : "bg-[#FFE4E6] text-[#BE123C]";
                    const badgeLabel = row.kind === "lab" ? "Lab" : "Loan";
                    const waitText = overviewWaitTime(row.createdAt);
                    const startText = row.startAt
                        ? formatDisplayDate(row.startAt)
                        : "—";
                    return `
                        <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[#FFF1F2]/60 transition-colors">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium ${badgeClass}">${badgeLabel}</span>
                                    <span class="font-medium text-sm text-slate-900 truncate">${escapeHtml(
                                        row.title
                                    )}</span>
                                    <span class="font-mono text-[11px] text-slate-400 shrink-0">#${escapeHtml(
                                        row.id
                                    )}</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500 truncate">
                                    ${escapeHtml(
                                        row.requester
                                    )} &middot; Scheduled ${escapeHtml(
                        startText
                    )}
                                </p>
                            </div>
                            ${
                                waitText
                                    ? `<span class="shrink-0 rounded-full bg-[#FEF3C7] px-2.5 py-0.5 font-mono text-[11px] font-medium text-[#92400E]">${escapeHtml(
                                          waitText
                                      )}</span>`
                                    : ""
                            }
                        </div>
                    `;
                })
                .join("");
        }
    }

    // 3. Stock Health by Model
    const stockEl = document.getElementById("ov-stock-health-list");
    if (stockEl) {
        const checkedOutEqIds = new Set(
            checkedOutItems
                .map((it) => it.equipment_id ?? it.equipment?.id)
                .filter((id) => id !== undefined && id !== null)
        );
        const allUnits = [
            ...activeEq.map((eq) => ({ ...eq, _isMaint: false })),
            ...maintenanceEq.map((eq) => ({ ...eq, _isMaint: true })),
        ];

        const groups = new Map();
        for (const eq of allUnits) {
            const base = overviewBaseName(eq.name);
            const key = `${eq.category_id ?? 0}::${base.toLowerCase()}`;
            if (!groups.has(key)) {
                groups.set(key, {
                    name: base,
                    category: eq.category?.name || "Equipment",
                    available: 0,
                    checkedOut: 0,
                    maintenance: 0,
                });
            }
            const g = groups.get(key);
            if (eq._isMaint) {
                g.maintenance += 1;
            } else if (checkedOutEqIds.has(eq.id)) {
                g.checkedOut += 1;
            } else {
                g.available += 1;
            }
        }

        const sortedGroups = [...groups.values()].sort((a, b) =>
            a.name.localeCompare(b.name, undefined, {
                numeric: true,
                sensitivity: "base",
            })
        );

        if (!sortedGroups.length) {
            stockEl.innerHTML = `<p class="py-8 text-center text-sm text-slate-500">No equipment inventory data available.</p>`;
        } else {
            stockEl.innerHTML = sortedGroups
                .map((g) => {
                    const total = g.available + g.checkedOut + g.maintenance;
                    const avPct = total
                        ? ((g.available / total) * 100).toFixed(2)
                        : 0;
                    const outPct = total
                        ? ((g.checkedOut / total) * 100).toFixed(2)
                        : 0;
                    const maintPct = total
                        ? ((g.maintenance / total) * 100).toFixed(2)
                        : 0;
                    const healthy = g.available + g.checkedOut;
                    return `
                        <div>
                            <div class="flex items-baseline justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="text-sm font-semibold text-slate-900 truncate">${escapeHtml(
                                        g.name
                                    )}</span>
                                    <span class="ml-1.5 text-[11px] text-slate-400">${escapeHtml(
                                        g.category
                                    )}</span>
                                </div>
                                <span class="font-mono text-xs font-medium text-slate-600 shrink-0 tabular-nums">${healthy}/${total} active</span>
                            </div>
                            <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-100 flex">
                                ${
                                    g.available > 0
                                        ? `<span class="h-full bg-[#16A34A]" style="width:${avPct}%" title="In lab: ${g.available}"></span>`
                                        : ""
                                }
                                ${
                                    g.checkedOut > 0
                                        ? `<span class="h-full bg-[#2563EB]" style="width:${outPct}%" title="Checked out: ${g.checkedOut}"></span>`
                                        : ""
                                }
                                ${
                                    g.maintenance > 0
                                        ? `<span class="h-full bg-[#E11D48]" style="width:${maintPct}%" title="Maintenance: ${g.maintenance}"></span>`
                                        : ""
                                }
                            </div>
                        </div>
                    `;
                })
                .join("");
        }
    }

    // 4. Upcoming & Overdue Returns (max 5)
    const dueEl = document.getElementById("ov-due-list");
    if (dueEl) {
        const sortedActive = [...activeItems]
            .map((it) => {
                const endAt = it.loan?.end_at || it.end_at;
                const endMs = endAt ? new Date(endAt).getTime() : NaN;
                const isOut = overviewIsCheckedOut(it);
                const isOverdue =
                    Number.isFinite(endMs) && endMs < Date.now() && isOut;
                const isDueSoon =
                    Number.isFinite(endMs) &&
                    !isOverdue &&
                    endMs - Date.now() <= 24 * 60 * 60 * 1000 &&
                    isOut;
                return { it, endAt, endMs, isOut, isOverdue, isDueSoon };
            })
            .sort((a, b) => {
                if (a.isOverdue !== b.isOverdue) return a.isOverdue ? -1 : 1;
                const ta = Number.isFinite(a.endMs) ? a.endMs : Infinity;
                const tb = Number.isFinite(b.endMs) ? b.endMs : Infinity;
                return ta - tb;
            })
            .slice(0, 5);

        if (!sortedActive.length) {
            dueEl.innerHTML = `<p class="px-5 py-8 text-center text-sm text-slate-500">No active equipment loans right now.</p>`;
        } else {
            dueEl.innerHTML = sortedActive
                .map(({ it, endAt, isOut, isOverdue, isDueSoon }) => {
                    const eqTitle = it.equipment?.asset_tag
                        ? `${it.equipment.asset_tag} · ${
                              it.equipment.name || ""
                          }`
                        : it.equipment?.name || `Equipment #${it.equipment_id}`;
                    const borrower = it.loan?.user?.name || "Student";
                    const dueLabel = endAt ? formatDisplayDate(endAt) : "—";
                    let pill = `<span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">Not Picked Up</span>`;
                    if (isOverdue) {
                        pill = `<span class="shrink-0 rounded-full bg-[#FEF2F2] px-2.5 py-0.5 text-[11px] font-semibold text-[#DC2626]">Overdue</span>`;
                    } else if (isDueSoon) {
                        pill = `<span class="shrink-0 rounded-full bg-[#FEF3C7] px-2.5 py-0.5 text-[11px] font-medium text-[#92400E]">Due Soon</span>`;
                    } else if (isOut) {
                        pill = `<span class="shrink-0 rounded-full bg-[#DBEAFE] px-2.5 py-0.5 text-[11px] font-medium text-[#1E40AF]">Checked Out</span>`;
                    }
                    return `
                        <div class="px-5 py-3.5 flex items-center justify-between gap-3 ${
                            isOverdue ? "bg-[#FEF2F2]/60" : "hover:bg-slate-50"
                        } transition-colors">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-900 truncate">${escapeHtml(
                                    eqTitle
                                )}</p>
                                <p class="mt-0.5 text-xs text-slate-500 truncate">${escapeHtml(
                                    borrower
                                )} &middot; Due ${escapeHtml(dueLabel)}</p>
                            </div>
                            ${pill}
                        </div>
                    `;
                })
                .join("");
        }
    }

    // 5. Maintenance Holds & Recent Returns
    const healthEl = document.getElementById("ov-health-activity-list");
    if (healthEl) {
        const holdsHtml = maintenanceEq.slice(0, 3).map((eq) => {
            const label = eq.asset_tag
                ? `${eq.asset_tag} · ${eq.name || ""}`
                : eq.name || `Equipment #${eq.id}`;
            return `
                <div class="px-5 py-3.5 flex items-center justify-between gap-3 bg-[#FFF1F2]/60">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900 truncate">${escapeHtml(
                            label
                        )}</p>
                        <p class="mt-0.5 text-xs text-[#BE123C]">Hidden from students &middot; Needs inspection</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-[#FFE4E6] px-2.5 py-0.5 text-[11px] font-semibold text-[#BE123C]">Maintenance</span>
                </div>
            `;
        });

        const returnsHtml = returnedItems.slice(0, 4).map((it) => {
            const label = it.equipment?.asset_tag
                ? `${it.equipment.asset_tag} · ${it.equipment.name || ""}`
                : it.equipment?.name || `Equipment #${it.equipment_id}`;
            const condRaw = String(it.condition_on_return || "").trim();
            const isBad =
                Boolean(it.suspected_fault) ||
                /not\s*good|damag|fault|broken|bad/i.test(condRaw);
            const chipClass = isBad
                ? "bg-[#FEF2F2] text-[#DC2626]"
                : "bg-[#DCFCE7] text-[#166534]";
            const chipLabel = isBad ? "Not Good" : "Good";
            const retAt = it.returned_at
                ? formatDisplayDate(it.returned_at)
                : "—";
            return `
                <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-900 truncate">${escapeHtml(
                            label
                        )}</p>
                        <p class="mt-0.5 text-xs text-slate-500 truncate">Returned ${escapeHtml(
                            retAt
                        )}${
                condRaw ? ` &middot; ${escapeHtml(condRaw)}` : ""
            }</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium ${chipClass}">${chipLabel}</span>
                </div>
            `;
        });

        const rows = [...holdsHtml, ...returnsHtml];
        healthEl.innerHTML = rows.length
            ? rows.join("")
            : `<p class="px-5 py-8 text-center text-sm text-slate-500">All equipment is healthy and no returns are recorded yet.</p>`;
    }

    const updatedEl = document.getElementById("admin-overview-updated");
    if (updatedEl) {
        const now = new Date();
        updatedEl.textContent = `Updated ${now.toLocaleTimeString([], {
            hour: "2-digit",
            minute: "2-digit",
        })}`;
    }
}

async function loadApprovalsQueue() {
    const errorBox = document.getElementById("approvals-error");
    if (errorBox) errorBox.classList.add("hidden");

    if (
        !config().user ||
        !config().permissions?.manageApprovals ||
        !config().routes.approvalsIndex
    ) {
        state.pendingBookings = [];
        renderApprovalsQueue();
        return;
    }

    try {
        const res = await apiFetch(config().routes.approvalsIndex);
        state.pendingBookings = Array.isArray(res.data?.pending_bookings)
            ? res.data.pending_bookings
            : [];
        renderApprovalsQueue();
        renderAdminOverview();
    } catch (err) {
        state.pendingBookings = [];
        if (errorBox) {
            errorBox.textContent = err.message;
            errorBox.classList.remove("hidden");
        }
        renderApprovalsQueue();
        renderAdminOverview();
    }
}

function renderApprovalsQueue() {
    const bookingsCount = document.getElementById(
        "approvals-pending-bookings-count"
    );
    const badge = document.getElementById("sidebar-approvals-badge");
    const bookingsTbody = document.getElementById("approvals-bookings-tbody");
    const bookingsEmpty = document.getElementById("approvals-bookings-empty");

    const bCount = state.pendingBookings.length;
    if (bookingsCount) bookingsCount.textContent = String(bCount);
    if (badge) {
        badge.textContent = String(bCount);
        badge.classList.toggle("hidden", bCount === 0);
    }

    if (!bookingsTbody) return;
    if (!bCount) {
        bookingsTbody.innerHTML = "";
        bookingsEmpty?.classList.remove("hidden");
        return;
    }

    bookingsEmpty?.classList.add("hidden");
    bookingsTbody.innerHTML = state.pendingBookings
        .map((b) => {
            const requester =
                b.user?.name ||
                b.user?.email ||
                (b.user_id ? `User #${b.user_id}` : "—");
            const labName = b.lab?.name || `Lab #${b.lab_id}`;
            return `
            <tr class="hover:bg-slate-50 transition-colors">
                <td class="px-5 py-3 font-mono text-xs text-slate-600">#${escapeHtml(
                    b.id
                )}</td>
                <td class="px-5 py-3 text-slate-700">${escapeHtml(
                    requester
                )}</td>
                <td class="px-5 py-3 font-medium text-slate-900">${escapeHtml(
                    labName
                )}</td>
                <td class="px-5 py-3 text-xs text-slate-600 whitespace-nowrap">
                    ${escapeHtml(formatDisplayDate(b.start_at))}<br>
                    <span class="text-slate-400">to ${escapeHtml(
                        formatDisplayDate(b.end_at)
                    )}</span>
                </td>
                <td class="px-5 py-3 text-slate-600 max-w-xs truncate">${escapeHtml(
                    b.purpose || "—"
                )}</td>
                <td class="px-5 py-3 text-right whitespace-nowrap">
                    <div class="inline-flex gap-1.5">
                        <button type="button" data-approval-kind="booking" data-approval-action="approve" data-approval-id="${escapeHtml(
                            b.id
                        )}"
                            class="rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                            Approve
                        </button>
                        <button type="button" data-approval-kind="booking" data-approval-action="reject" data-approval-id="${escapeHtml(
                            b.id
                        )}"
                            class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer">
                            Reject
                        </button>
                    </div>
                </td>
            </tr>
        `;
        })
        .join("");

    bookingsTbody.querySelectorAll("[data-approval-action]").forEach((btn) => {
        btn.addEventListener("click", () =>
            handleApprovalDecision(
                btn,
                btn.dataset.approvalKind,
                btn.dataset.approvalId,
                btn.dataset.approvalAction
            )
        );
    });
}

async function runMaintenanceAction(btn, label, url, payload = {}) {
    const orig = btn.textContent;
    btn.disabled = true;
    btn.textContent = "Working...";
    try {
        const res = await postJson(url, payload);
        appendLog("admin-maintenance-log", state.maintenanceLog, {
            ok: true,
            status: res.status,
            label,
            message: res.data?.message || "Saved.",
        });
        showToast(`${label}: done.`, "success");
        const tasks = [loadMaintenanceData()];
        if (state.activeWindow.start_at && state.activeWindow.end_at) {
            tasks.push(
                loadAvailability(
                    state.activeWindow.start_at,
                    state.activeWindow.end_at
                )
            );
        }
        await Promise.all(tasks);
    } catch (err) {
        appendLog("admin-maintenance-log", state.maintenanceLog, {
            ok: false,
            status: err.status || "ERR",
            label,
            message: err.message,
        });
        showToast(err.message, "error");
        btn.disabled = false;
        btn.textContent = orig;
    }
}

async function loadMaintenanceData() {
    const errorBox = document.getElementById("maintenance-error");
    if (errorBox) errorBox.classList.add("hidden");

    if (
        !config().user ||
        !config().permissions?.manageMaintenance ||
        !config().routes.maintenanceIndex
    ) {
        return;
    }

    try {
        const res = await apiFetch(config().routes.maintenanceIndex);
        state.maintenanceData = {
            pending_loans: Array.isArray(res.data?.pending_loans)
                ? res.data.pending_loans
                : [],
            active_loan_items: Array.isArray(res.data?.active_loan_items)
                ? res.data.active_loan_items
                : [],
            recently_returned_items: Array.isArray(
                res.data?.recently_returned_items
            )
                ? res.data.recently_returned_items
                : [],
            maintenance_equipment: Array.isArray(
                res.data?.maintenance_equipment
            )
                ? res.data.maintenance_equipment
                : [],
            active_equipment: Array.isArray(res.data?.active_equipment)
                ? res.data.active_equipment
                : [],
        };
        renderMaintenancePage();
        renderAdminOverview();
    } catch (err) {
        if (errorBox) {
            errorBox.textContent = err.message;
            errorBox.classList.remove("hidden");
        }
    }
}

function renderMaintenancePage() {
    const data = state.maintenanceData;
    const setText = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = String(val);
    };

    setText("maint-kpi-pending-loans", data.pending_loans.length);
    setText("maint-kpi-active-items", data.active_loan_items.length);
    setText("maint-kpi-damaged", data.maintenance_equipment.length);
    setText("maint-kpi-active-eq", data.active_equipment.length);
    const subtabApprovalBadge = document.getElementById(
        "maint-subtab-approval-badge"
    );
    if (subtabApprovalBadge) {
        const count = data.pending_loans.length;
        subtabApprovalBadge.textContent = String(count);
        subtabApprovalBadge.classList.toggle("hidden", count === 0);
    }

    const subtabMaintBadge = document.getElementById(
        "maint-subtab-maintenance-badge"
    );
    if (subtabMaintBadge) {
        const count =
            data.active_loan_items.length + data.maintenance_equipment.length;
        subtabMaintBadge.textContent = String(count);
        subtabMaintBadge.classList.toggle("hidden", count === 0);
    }

    const badge = document.getElementById("sidebar-maintenance-badge");
    if (badge) {
        const badgeCount =
            data.pending_loans.length + data.maintenance_equipment.length;
        badge.textContent = String(badgeCount);
        badge.classList.toggle("hidden", badgeCount === 0);
    }

    // 1. Pending Equipment Loans
    const pendingEl = document.getElementById("maint-pending-loans-list");
    const pendingEmpty = document.getElementById("maint-pending-loans-empty");
    if (pendingEl) {
        if (!data.pending_loans.length) {
            pendingEl.innerHTML = "";
            pendingEmpty?.classList.remove("hidden");
        } else {
            pendingEmpty?.classList.add("hidden");
            pendingEl.innerHTML = data.pending_loans
                .map((loan) => {
                    const requester =
                        loan.user?.name ||
                        loan.user?.email ||
                        `User #${loan.user_id}`;
                    const items = Array.isArray(loan.items) ? loan.items : [];
                    const chips = items
                        .map((item) => {
                            const lbl = item.equipment?.asset_tag
                                ? `${item.equipment.asset_tag} · ${
                                      item.equipment.name || ""
                                  }`
                                : `Equipment #${item.equipment_id}`;
                            return `<span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[11px] font-medium text-slate-700">${escapeHtml(
                                lbl
                            )}</span>`;
                        })
                        .join("");
                    return `
                        <div class="p-5 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-mono text-xs text-slate-500">Loan #${escapeHtml(
                                            loan.id
                                        )}</span>
                                        <span class="text-xs text-slate-400">&middot;</span>
                                        <span class="text-xs font-medium text-slate-700">${escapeHtml(
                                            requester
                                        )}</span>
                                        ${statusBadge(loan.status)}
                                    </div>
                                    <p class="text-sm font-medium text-slate-900">${escapeHtml(
                                        loan.purpose || "—"
                                    )}</p>
                                    <p class="text-xs text-slate-500">${escapeHtml(
                                        formatDisplayDate(loan.start_at)
                                    )} &rarr; ${escapeHtml(
                        formatDisplayDate(loan.end_at)
                    )}</p>
                                </div>
                                <div class="inline-flex gap-2 shrink-0">
                                    <button type="button" data-maint-loan-action="approve" data-loan-id="${escapeHtml(
                                        loan.id
                                    )}"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                                        Approve
                                    </button>
                                    <button type="button" data-maint-loan-action="reject" data-loan-id="${escapeHtml(
                                        loan.id
                                    )}"
                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer">
                                        Reject
                                    </button>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5">${chips}</div>
                        </div>
                    `;
                })
                .join("");

            pendingEl
                .querySelectorAll("[data-maint-loan-action]")
                .forEach((btn) => {
                    btn.addEventListener("click", () =>
                        handleApprovalDecision(
                            btn,
                            "loan",
                            btn.dataset.loanId,
                            btn.dataset.maintLoanAction
                        )
                    );
                });
        }
    }

    // 2. Approved Loans — Checkout / Return & Condition Check
    const activeItemsEl = document.getElementById("maint-active-items-list");
    const activeItemsEmpty = document.getElementById(
        "maint-active-items-empty"
    );
    if (activeItemsEl) {
        if (!data.active_loan_items.length) {
            activeItemsEl.innerHTML = "";
            activeItemsEmpty?.classList.remove("hidden");
        } else {
            activeItemsEmpty?.classList.add("hidden");
            activeItemsEl.innerHTML = data.active_loan_items
                .map((item) => {
                    const eq = item.equipment || {};
                    const loan = item.loan || {};
                    const borrower =
                        loan.user?.name ||
                        loan.user?.email ||
                        `User #${loan.user_id || "?"}`;
                    const checkedOut = Boolean(item.checked_out_at);
                    const pickupStart = parseApiDate(loan.start_at);
                    const pickupEnd = parseApiDate(loan.end_at);
                    const pickupMessage = eq.status !== "active" ? "Device unavailable"
                        : !pickupStart || !pickupEnd ? "Pickup times unavailable"
                        : Date.now() < pickupStart ? "Not yet open · refresh at pickup time"
                        : Date.now() >= pickupEnd ? "Pickup expired" : "";
                    const statePill = checkedOut
                        ? `<span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">Checked Out</span>`
                        : `<span class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Approved &middot; Not Picked Up</span>`;

                    const controls = checkedOut
                        ? `<div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <input type="text" data-return-note="${escapeHtml(
                                item.id
                            )}" maxlength="255" placeholder="Notes (required if damaged, e.g. Screen cracked)"
                                class="flex-1 min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-indigo-500 outline-none">
                            <div class="inline-flex gap-2 shrink-0">
                                <button type="button" data-return-good="${escapeHtml(
                                    item.id
                                )}" data-eq-name="${escapeHtml(eq.name || "")}"
                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                                    Good (Return)
                                </button>
                                <button type="button" data-return-bad="${escapeHtml(
                                    item.id
                                )}" data-eq-name="${escapeHtml(eq.name || "")}"
                                    class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-rose-700 disabled:opacity-50 cursor-pointer">
                                    Not Good (Hide)
                                </button>
                            </div>
                        </div>`
                        : pickupMessage
                        ? `<span class="text-xs font-medium text-slate-500">${pickupMessage}</span>`
                        : `<button type="button" data-item-checkout="${escapeHtml(
                              item.id
                          )}" data-eq-name="${escapeHtml(eq.name || "")}"
                            class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-indigo-700 disabled:opacity-50 cursor-pointer">
                            Mark Checked Out
                        </button>`;

                    return `
                        <div class="p-4 sm:p-5 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-semibold text-sm text-slate-900">${escapeHtml(
                                            eq.name ||
                                                `Equipment #${item.equipment_id}`
                                        )}</span>
                                        <span class="font-mono text-xs text-slate-500">${escapeHtml(
                                            eq.asset_tag || ""
                                        )}</span>
                                        ${statePill}
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Loan #${escapeHtml(
                                            item.loan_id
                                        )} &middot; ${escapeHtml(
                        borrower
                    )} &middot; ${escapeHtml(loan.purpose || "")}
                                    </p>
                                    <p class="text-[11px] text-slate-400">
                                        ${escapeHtml(
                                            formatDisplayDate(loan.start_at)
                                        )} &rarr; ${escapeHtml(
                        formatDisplayDate(loan.end_at)
                    )}
                                    </p>
                                </div>
                                ${
                                    checkedOut
                                        ? ""
                                        : `<div class="shrink-0">${controls}</div>`
                                }
                            </div>
                            ${checkedOut ? controls : ""}
                        </div>
                    `;
                })
                .join("");

            activeItemsEl
                .querySelectorAll("[data-item-checkout]")
                .forEach((btn) => {
                    btn.addEventListener("click", () => {
                        const id = btn.dataset.itemCheckout;
                        runMaintenanceAction(
                            btn,
                            `Check out ${btn.dataset.eqName || `Item #${id}`}`,
                            buildUrl(config().routes.itemCheckout, id),
                            {}
                        );
                    });
                });

            activeItemsEl
                .querySelectorAll("[data-return-good]")
                .forEach((btn) => {
                    btn.addEventListener("click", () => {
                        const id = btn.dataset.returnGood;
                        const note = (
                            activeItemsEl.querySelector(
                                `[data-return-note="${id}"]`
                            )?.value || ""
                        ).trim();
                        runMaintenanceAction(
                            btn,
                            `Return Good: ${
                                btn.dataset.eqName || `Item #${id}`
                            }`,
                            buildUrl(config().routes.itemReturn, id),
                            {
                                condition_on_return: note || "Good",
                                suspected_fault: false,
                            }
                        );
                    });
                });

            activeItemsEl
                .querySelectorAll("[data-return-bad]")
                .forEach((btn) => {
                    btn.addEventListener("click", () => {
                        const id = btn.dataset.returnBad;
                        const input = activeItemsEl.querySelector(
                            `[data-return-note="${id}"]`
                        );
                        const note = (input?.value || "").trim();
                        if (!note) {
                            showToast(
                                "Please enter the damage/condition note first.",
                                "error"
                            );
                            input?.focus();
                            return;
                        }
                        runMaintenanceAction(
                            btn,
                            `Return Damaged: ${
                                btn.dataset.eqName || `Item #${id}`
                            }`,
                            buildUrl(config().routes.itemReturn, id),
                            {
                                condition_on_return: note,
                                suspected_fault: true,
                            }
                        );
                    });
                });
        }
    }

    // 3. Damaged / Under Maintenance
    const damagedEl = document.getElementById("maint-damaged-list");
    const damagedEmpty = document.getElementById("maint-damaged-empty");
    if (damagedEl) {
        if (!data.maintenance_equipment.length) {
            damagedEl.innerHTML = "";
            damagedEmpty?.classList.remove("hidden");
        } else {
            damagedEmpty?.classList.add("hidden");
            damagedEl.innerHTML = data.maintenance_equipment
                .map((eq) => {
                    const records = Array.isArray(eq.maintenance_records)
                        ? eq.maintenance_records
                        : [];
                    const ticket = records.find((r) => r.status !== "resolved");

                    let badgeHtml = "";
                    let bodyHtml = "";

                    if (!ticket) {
                        badgeHtml = `<span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">On Hold (Hidden)</span>`;
                        bodyHtml = `
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-2">
                                <button type="button" data-clear-hold="${escapeHtml(
                                    eq.id
                                )}" data-eq-name="${escapeHtml(eq.name)}"
                                    class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer shrink-0">
                                    Mark as Good (Show to Students)
                                </button>
                                <input type="text" data-ticket-desc="${escapeHtml(
                                    eq.id
                                )}" maxlength="2000" placeholder="Optional: confirm fault description to open repair ticket"
                                    class="flex-1 min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-amber-500">
                                <button type="button" data-open-ticket="${escapeHtml(
                                    eq.id
                                )}" data-eq-name="${escapeHtml(eq.name)}"
                                    class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-amber-700 disabled:opacity-50 cursor-pointer shrink-0">
                                    Open Repair Ticket
                                </button>
                            </div>
                        `;
                    } else if (ticket.status === "open") {
                        badgeHtml = `<span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-700">Repair Open</span>`;
                        bodyHtml = `
                            <p class="text-xs text-slate-600 mt-1">Fault: <span class="font-medium text-slate-800">${escapeHtml(
                                ticket.description
                            )}</span></p>
                            <div class="pt-2">
                                <button type="button" data-start-repair="${escapeHtml(
                                    ticket.id
                                )}" data-eq-name="${escapeHtml(eq.name)}"
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-700 disabled:opacity-50 cursor-pointer">
                                    Start Repair
                                </button>
                            </div>
                        `;
                    } else {
                        badgeHtml = `<span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">In Repair</span>`;
                        bodyHtml = `
                            <p class="text-xs text-slate-600 mt-1">Fault: <span class="font-medium text-slate-800">${escapeHtml(
                                ticket.description
                            )}</span></p>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-2">
                                <input type="text" data-inspect-note="${escapeHtml(
                                    ticket.id
                                )}" maxlength="2000" placeholder="Inspection notes (required)"
                                    class="flex-1 min-w-0 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs outline-none focus:border-emerald-500">
                                <div class="inline-flex gap-2 shrink-0">
                                    <button type="button" data-inspect-pass="${escapeHtml(
                                        ticket.id
                                    )}" data-eq-name="${escapeHtml(eq.name)}"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-emerald-700 disabled:opacity-50 cursor-pointer">
                                        Pass &amp; Mark Good
                                    </button>
                                    <button type="button" data-inspect-fail="${escapeHtml(
                                        ticket.id
                                    )}" data-eq-name="${escapeHtml(eq.name)}"
                                        class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer">
                                        Fail (Keep Hidden)
                                    </button>
                                </div>
                            </div>
                        `;
                    }

                    return `
                        <div class="p-4 sm:p-5 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-sm text-slate-900">${escapeHtml(
                                    eq.name
                                )}</span>
                                <span class="font-mono text-xs text-slate-500">${escapeHtml(
                                    eq.asset_tag
                                )}</span>
                                <span class="text-xs text-slate-400">&middot; ${escapeHtml(
                                    categoryLabel(eq)
                                )}</span>
                                ${badgeHtml}
                            </div>
                            ${bodyHtml}
                        </div>
                    `;
                })
                .join("");

            damagedEl.querySelectorAll("[data-clear-hold]").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const id = btn.dataset.clearHold;
                    runMaintenanceAction(
                        btn,
                        `Restore ${btn.dataset.eqName}`,
                        buildUrl(config().routes.equipmentClearHold, id),
                        {}
                    );
                });
            });

            damagedEl.querySelectorAll("[data-open-ticket]").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const id = btn.dataset.openTicket;
                    const input = damagedEl.querySelector(
                        `[data-ticket-desc="${id}"]`
                    );
                    const desc = (input?.value || "").trim();
                    if (!desc) {
                        showToast(
                            "Enter a fault description to open a repair ticket.",
                            "error"
                        );
                        input?.focus();
                        return;
                    }
                    runMaintenanceAction(
                        btn,
                        `Open Ticket: ${btn.dataset.eqName}`,
                        buildUrl(config().routes.repairStore, id),
                        { description: desc }
                    );
                });
            });

            damagedEl.querySelectorAll("[data-start-repair]").forEach((btn) => {
                btn.addEventListener("click", () => {
                    const id = btn.dataset.startRepair;
                    runMaintenanceAction(
                        btn,
                        `Start Repair: ${btn.dataset.eqName}`,
                        buildUrl(config().routes.repairStart, id),
                        {}
                    );
                });
            });

            const bindInspect = (selector, accepted) => {
                damagedEl.querySelectorAll(selector).forEach((btn) => {
                    btn.addEventListener("click", () => {
                        const id = accepted
                            ? btn.dataset.inspectPass
                            : btn.dataset.inspectFail;
                        const input = damagedEl.querySelector(
                            `[data-inspect-note="${id}"]`
                        );
                        const notes = (input?.value || "").trim();
                        if (!notes) {
                            showToast(
                                "Enter inspection notes before submitting.",
                                "error"
                            );
                            input?.focus();
                            return;
                        }
                        runMaintenanceAction(
                            btn,
                            `${accepted ? "Pass" : "Fail"} Inspection: ${
                                btn.dataset.eqName
                            }`,
                            buildUrl(config().routes.repairInspect, id),
                            { accepted, resolution_notes: notes }
                        );
                    });
                });
            };
            bindInspect("[data-inspect-pass]", true);
            bindInspect("[data-inspect-fail]", false);
        }
    }

    // 4. Active Inventory Quick Report
    renderMaintenanceActiveInventory();

    // 5. Recent Return History
    const retBody = document.getElementById("maint-returned-tbody");
    const retEmpty = document.getElementById("maint-returned-empty");
    if (retBody) {
        if (!data.recently_returned_items.length) {
            retBody.innerHTML = "";
            retEmpty?.classList.remove("hidden");
        } else {
            retEmpty?.classList.add("hidden");
            retBody.innerHTML = data.recently_returned_items
                .map((item) => {
                    const eq = item.equipment || {};
                    const borrower =
                        item.loan?.user?.name ||
                        item.loan?.user?.email ||
                        `User #${item.loan?.user_id || "?"}`;
                    return `
                        <tr>
                            <td class="px-5 py-3">
                                <span class="font-medium text-slate-900">${escapeHtml(
                                    eq.name || `Equipment #${item.equipment_id}`
                                )}</span>
                                <span class="block font-mono text-[11px] text-slate-500">${escapeHtml(
                                    eq.asset_tag || ""
                                )}</span>
                            </td>
                            <td class="px-5 py-3 text-slate-700">${escapeHtml(
                                borrower
                            )}</td>
                            <td class="px-5 py-3 text-xs text-slate-600 whitespace-nowrap">${escapeHtml(
                                formatDisplayDate(item.returned_at)
                            )}</td>
                            <td class="px-5 py-3 text-xs text-slate-700">${escapeHtml(
                                item.condition_on_return || "—"
                            )}</td>
                            <td class="px-5 py-3">${statusBadge(
                                eq.status || "active"
                            )}</td>
                        </tr>
                    `;
                })
                .join("");
        }
    }
}

function renderMaintenanceActiveInventory() {
    const tbody = document.getElementById("maint-active-eq-tbody");
    const emptyEl = document.getElementById("maint-active-eq-empty");
    if (!tbody) return;

    const search = (
        document.getElementById("maint-active-eq-search")?.value || ""
    )
        .trim()
        .toLowerCase();

    const filtered = state.maintenanceData.active_equipment.filter((eq) => {
        if (!search) return true;
        return `${eq.name || ""} ${eq.asset_tag || ""} ${categoryLabel(eq)}`
            .toLowerCase()
            .includes(search);
    });

    if (!filtered.length) {
        tbody.innerHTML = "";
        emptyEl?.classList.remove("hidden");
        return;
    }

    emptyEl?.classList.add("hidden");
    tbody.innerHTML = filtered
        .map((eq) => {
            const busy = Boolean(eq.is_checked_out);
            return `
                <tr class="hover:bg-slate-50">
                    <td class="px-5 py-3 font-mono text-xs text-slate-600">${escapeHtml(
                        eq.asset_tag
                    )}</td>
                    <td class="px-5 py-3 font-medium text-slate-900">${escapeHtml(
                        eq.name
                    )}</td>
                    <td class="px-5 py-3 text-slate-600">${escapeHtml(
                        categoryLabel(eq)
                    )}</td>
                    <td class="px-5 py-3">${
                        busy
                            ? `<span class="inline-flex items-center rounded-full border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">Checked Out</span>`
                            : statusBadge(eq.status)
                    }</td>
                    <td class="px-5 py-3 text-right whitespace-nowrap">
                        ${
                            busy
                                ? `<span class="text-xs text-slate-400">Record return first</span>`
                                : `<button type="button" data-quick-damage="${escapeHtml(
                                      eq.id
                                  )}" data-eq-name="${escapeHtml(eq.name)}"
                                    class="rounded-md border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-medium text-rose-700 hover:bg-rose-100 disabled:opacity-50 cursor-pointer">
                                    Report Not Good
                                </button>`
                        }
                    </td>
                </tr>
            `;
        })
        .join("");

    tbody.querySelectorAll("[data-quick-damage]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const reason = window.prompt(
                `Describe the fault for ${btn.dataset.eqName}:`
            );
            if (!reason || !reason.trim()) return;
            runMaintenanceAction(
                btn,
                `Report Damaged: ${btn.dataset.eqName}`,
                buildUrl(config().routes.repairStore, btn.dataset.quickDamage),
                { description: reason.trim() }
            );
        });
    });
}

function renderOverview() {
    const availCount = document.getElementById("kpi-available-count");
    const totalLoans = document.getElementById("kpi-total-loans");
    const pendingLoans = document.getElementById("kpi-pending-loans");
    const approvedLoans = document.getElementById("kpi-approved-loans");
    const windowLabel = document.getElementById("kpi-window-label");

    if (availCount)
        availCount.textContent = String(state.availableEquipment.length);
    if (windowLabel && state.activeWindow.start_at) {
        windowLabel.textContent = `${formatDisplayDate(
            state.activeWindow.start_at
        )} – ${formatDisplayDate(state.activeWindow.end_at)}`;
    }

    const signedIn = Boolean(config().user);
    if (totalLoans)
        totalLoans.textContent = signedIn ? String(state.loans.length) : "—";
    if (pendingLoans) {
        pendingLoans.textContent = signedIn
            ? String(state.loans.filter((l) => l.status === "pending").length)
            : "—";
    }
    if (approvedLoans) {
        approvedLoans.textContent = signedIn
            ? String(state.loans.filter((l) => l.status === "approved").length)
            : "—";
    }

    const eqPreview = document.getElementById("overview-equipment-preview");
    if (eqPreview) {
        const sample = state.availableEquipment.slice(0, 5);
        eqPreview.innerHTML = sample.length
            ? sample
                  .map(
                      (item) => `
                <div class="px-5 py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900 truncate">${escapeHtml(
                            item.name
                        )}</p>
                        <p class="text-xs text-slate-500 font-mono truncate">${escapeHtml(
                            item.asset_tag || `#${item.id}`
                        )} &middot; ${escapeHtml(categoryLabel(item))}</p>
                    </div>
                    ${statusBadge(item.status)}
                </div>
            `
                  )
                  .join("")
            : `<p class="px-5 py-6 text-center text-slate-400">No devices available for the selected slot.</p>`;
    }

    const loanPreview = document.getElementById("overview-loans-preview");
    if (loanPreview) {
        const sample = state.loans.slice(0, 5);
        loanPreview.innerHTML = sample.length
            ? sample
                  .map(
                      (loan) => `
                <div class="px-5 py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900 truncate">${escapeHtml(
                            loan.purpose
                        )}</p>
                        <p class="text-xs text-slate-500 truncate">Loan #${escapeHtml(
                            loan.id
                        )} &middot; ${escapeHtml(
                          formatDisplayDate(loan.start_at)
                      )}</p>
                    </div>
                    ${statusBadge(loan.status)}
                </div>
            `
                  )
                  .join("")
            : `<p class="px-5 py-6 text-center text-slate-400">No loan records yet.</p>`;
    }

    const bookingPreview = document.getElementById("overview-bookings-preview");
    if (bookingPreview) {
        const sample = state.bookings.slice(0, 5);
        bookingPreview.innerHTML = sample.length
            ? sample
                  .map((b) => {
                      const labName = b.lab?.name || `Lab #${b.lab_id}`;
                      return `
                <div class="px-5 py-3 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-900 truncate">${escapeHtml(
                            labName
                        )} &middot; ${escapeHtml(b.purpose)}</p>
                        <p class="text-xs text-slate-500 truncate">Booking #${escapeHtml(
                            b.id
                        )} &middot; ${escapeHtml(
                          formatDisplayDate(b.start_at)
                      )}</p>
                    </div>
                    ${statusBadge(b.status)}
                </div>
            `;
                  })
                  .join("")
            : `<p class="px-5 py-6 text-center text-slate-400">No lab booking records yet.</p>`;
    }
    renderStudentOverview();
}

function renderSessionBookings() {
    const list = document.getElementById("booking-session-list");
    if (!list) return;
    if (!state.sessionBookings.length) {
        list.innerHTML = `<p class="text-sm text-slate-400 py-6 text-center">No lab bookings submitted yet.</p>`;
        return;
    }
    list.innerHTML = state.sessionBookings
        .map(
            (b) => `
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm space-y-1">
            <div class="flex items-center justify-between gap-2">
                <span class="font-medium text-slate-900">Booking #${escapeHtml(
                    b.id
                )} &middot; Lab #${escapeHtml(b.lab_id)}</span>
                ${statusBadge(b.status)}
            </div>
            <p class="text-xs text-slate-600">${escapeHtml(b.purpose)}</p>
            <p class="text-[11px] text-slate-400">${escapeHtml(
                formatDisplayDate(b.start_at)
            )} &rarr; ${escapeHtml(formatDisplayDate(b.end_at))}</p>
        </div>
    `
        )
        .join("");
}

function appendLog(containerId, arr, entry) {
    arr.unshift({ time: new Date().toLocaleTimeString("en-MY"), ...entry });
    const el = document.getElementById(containerId);
    if (!el) return;
    el.innerHTML = arr
        .slice(0, 10)
        .map(
            (item) => `
        <div class="rounded-lg border ${
            item.ok
                ? "border-emerald-200 bg-emerald-50"
                : "border-rose-200 bg-rose-50"
        } px-3 py-2">
            <div class="flex items-center justify-between gap-2">
                <span class="font-medium ${
                    item.ok ? "text-emerald-800" : "text-rose-800"
                }">${escapeHtml(item.label)}</span>
                <span class="font-mono text-[11px] text-slate-500">HTTP ${escapeHtml(
                    item.status
                )} &middot; ${escapeHtml(item.time)}</span>
            </div>
            <p class="mt-0.5 text-slate-700">${escapeHtml(item.message)}</p>
        </div>
    `
        )
        .join("");
}

function bindForm(formId, handler) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        clearFormErrors(form);

        const btn =
            event.submitter || form.querySelector('button[type="submit"]');
        const label = btn ? btn.textContent : "";
        if (btn) {
            btn.disabled = true;
            btn.textContent = "Processing...";
        }

        try {
            await handler({ form, event });
        } catch (err) {
            if (err.status === 422 && err.errors) {
                showFormErrors(form, err.errors);
            }
            showToast(err.message, "error");
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = label;
            }
        }
    });
}

function renderStudentOverview() {
    if (!document.getElementById("student-overview-dashboard")) return;

    const setText = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = String(val ?? "");
    };

    const signedIn = Boolean(config().user);
    const bookings = Array.isArray(state.bookings) ? state.bookings : [];
    const loans = Array.isArray(state.loans) ? state.loans : [];

    // Helper: baca daftar grup stok dari equipmentGroups (atau fallback dari availableEquipment)
    let groups = [];
    if (Array.isArray(state.equipmentGroups) && state.equipmentGroups.length) {
        groups = state.equipmentGroups.map((g) => {
            const avail = Number(
                g.available_count ??
                    g.available ??
                    (Array.isArray(g.available_equipment_ids)
                        ? g.available_equipment_ids.length
                        : 0)
            );
            const total = Math.max(
                avail,
                Number(
                    g.total_count ?? g.total_active_count ?? g.total ?? avail
                )
            );
            const name =
                g.base_name ||
                g.name ||
                g.display_name ||
                g.model ||
                overviewBaseName(g.sample_name || "Equipment");
            const category =
                g.category_name ||
                (typeof g.category === "string"
                    ? g.category
                    : g.category?.name) ||
                "Equipment";
            return { name, category, available: avail, total };
        });
    } else if (
        Array.isArray(state.availableEquipment) &&
        state.availableEquipment.length
    ) {
        const map = new Map();
        state.availableEquipment.forEach((eq) => {
            const name = overviewBaseName(eq.name);
            const key = `${eq.category_id ?? 0}::${name.toLowerCase()}`;
            if (!map.has(key)) {
                map.set(key, {
                    name,
                    category: eq.category?.name || "Equipment",
                    available: 0,
                    total: 0,
                });
            }
            const g = map.get(key);
            g.available += 1;
            g.total += 1;
        });
        groups = [...map.values()];
    }
    groups.sort((a, b) =>
        a.name.localeCompare(b.name, undefined, {
            numeric: true,
            sensitivity: "base",
        })
    );

    const totalAvail = groups.reduce((s, g) => s + g.available, 0);
    const totalUnits = groups.reduce((s, g) => s + g.total, 0);

    // Hitung status booking & loan pribadi
    const norm = (v) => String(v || "").toLowerCase();
    const pendingBookings = bookings.filter(
        (b) => norm(b.status) === "pending"
    );
    const approvedBookings = bookings.filter(
        (b) => norm(b.status) === "approved"
    );
    const pendingLoans = loans.filter((l) => norm(l.status) === "pending");
    const approvedLoans = loans.filter((l) => norm(l.status) === "approved");

    const nowMs = Date.now();
    const activeLoanItems = [];
    const checkedOutLoanIds = new Set();
    const awaitingPickupLoanIds = new Set();

    approvedLoans.forEach((loan) => {
        const items = Array.isArray(loan.items) ? loan.items : [];
        items.forEach((it) => {
            if (it.returned_at) return;
            const isOut = overviewIsCheckedOut(it);
            if (isOut) checkedOutLoanIds.add(loan.id);
            else awaitingPickupLoanIds.add(loan.id);
            activeLoanItems.push({ it, loan, isOut });
        });
    });

    const checkedOutItems = activeLoanItems.filter((x) => x.isOut);
    const overdueCount = checkedOutItems.filter(({ loan }) => {
        const endMs = loan?.end_at ? new Date(loan.end_at).getTime() : NaN;
        return Number.isFinite(endMs) && endMs < nowMs;
    }).length;

    const upcomingBookings = approvedBookings.filter((b) => {
        const endMs = b.end_at ? new Date(b.end_at).getTime() : NaN;
        return !Number.isFinite(endMs) || endMs >= nowMs;
    });

    // 1. KPI Cards
    if (!signedIn) {
        setText("stu-kpi-pending", "—");
        setText("stu-kpi-pending-sub", "Sign in to view");
        setText("stu-kpi-approved", "—");
        setText("stu-kpi-approved-sub", "Sign in to view");
        setText("stu-kpi-borrowed", "—");
        setText("stu-kpi-borrowed-sub", "Sign in to view");
    } else {
        const totalPending = pendingBookings.length + pendingLoans.length;
        setText("stu-kpi-pending", totalPending);
        setText(
            "stu-kpi-pending-sub",
            totalPending > 0
                ? `${pendingBookings.length} lab · ${pendingLoans.length} equipment`
                : "No requests waiting"
        );

        const totalApprovedUpcoming =
            upcomingBookings.length + awaitingPickupLoanIds.size;
        setText("stu-kpi-approved", totalApprovedUpcoming);
        setText(
            "stu-kpi-approved-sub",
            `${upcomingBookings.length} lab · ${awaitingPickupLoanIds.size} awaiting pickup`
        );

        setText("stu-kpi-borrowed", checkedOutItems.length);
        const borrowedSub = document.getElementById("stu-kpi-borrowed-sub");
        if (borrowedSub) {
            if (overdueCount > 0) {
                borrowedSub.textContent = `${overdueCount} overdue return${
                    overdueCount > 1 ? "s" : ""
                }`;
                borrowedSub.className =
                    "mt-1 text-xs font-medium text-[#DC2626]";
            } else {
                borrowedSub.textContent = checkedOutItems.length
                    ? `Across ${checkedOutLoanIds.size} active loan${
                          checkedOutLoanIds.size > 1 ? "s" : ""
                      }`
                    : "No items checked out";
                borrowedSub.className = "mt-1 text-xs text-slate-500";
            }
        }
    }

    setText(
        "stu-kpi-available",
        totalUnits > 0 ? `${totalAvail} / ${totalUnits}` : "—"
    );
    setText(
        "stu-kpi-available-sub",
        groups.length
            ? `Across ${groups.length} equipment model${
                  groups.length > 1 ? "s" : ""
              }`
            : "Checking availability..."
    );

    const windowEl = document.getElementById("stu-stock-window-label");
    if (
        windowEl &&
        state.activeWindow?.start_at &&
        state.activeWindow?.end_at
    ) {
        windowEl.textContent = `Window: ${formatDisplayDate(
            state.activeWindow.start_at
        )} – ${formatDisplayDate(state.activeWindow.end_at)}`;
    }

    // Helper ringkas nama barang dalam 1 loan
    const loanSummary = (loan) => {
        const counts = new Map();
        (Array.isArray(loan.items) ? loan.items : []).forEach((it) => {
            const base = overviewBaseName(
                it.equipment?.name || `Device #${it.equipment_id}`
            );
            counts.set(base, (counts.get(base) || 0) + 1);
        });
        return counts.size
            ? [...counts.entries()].map(([n, q]) => `${n} ×${q}`).join(", ")
            : `Equipment Loan #${loan.id}`;
    };

    // 2. My Schedule & Active Requests (max 6)
    const scheduleEl = document.getElementById("stu-schedule-list");
    const scheduleBadge = document.getElementById("stu-schedule-badge");
    if (scheduleEl) {
        if (!signedIn) {
            scheduleBadge?.classList.add("hidden");
            scheduleEl.innerHTML = `<p class="px-5 py-10 text-center text-sm text-slate-500">Sign in to see your upcoming lab bookings and equipment loan requests.</p>`;
        } else {
            const activeSchedule = [
                ...pendingBookings.map((b) => ({
                    kind: "lab",
                    id: b.id,
                    title: b.lab?.name || `Lab #${b.lab_id}`,
                    meta: b.lab?.building || "",
                    startAt: b.start_at,
                    endAt: b.end_at,
                    status: "pending",
                    sortRank: 1,
                })),
                ...upcomingBookings.map((b) => ({
                    kind: "lab",
                    id: b.id,
                    title: b.lab?.name || `Lab #${b.lab_id}`,
                    meta: b.lab?.building || "",
                    startAt: b.start_at,
                    endAt: b.end_at,
                    status: "approved",
                    sortRank: 2,
                })),
                ...pendingLoans.map((l) => ({
                    kind: "loan",
                    id: l.id,
                    title: loanSummary(l),
                    meta: "",
                    startAt: l.start_at,
                    endAt: l.end_at,
                    status: "pending",
                    sortRank: 1,
                })),
                ...approvedLoans
                    .filter((l) => {
                        const items = Array.isArray(l.items) ? l.items : [];
                        return (
                            items.length === 0 ||
                            items.some((it) => !it.returned_at)
                        );
                    })
                    .map((l) => {
                        const isOut = checkedOutLoanIds.has(l.id);
                        return {
                            kind: "loan",
                            id: l.id,
                            title: loanSummary(l),
                            meta: "",
                            startAt: l.start_at,
                            endAt: l.end_at,
                            status: isOut ? "checked_out" : "approved",
                            sortRank: isOut ? 0 : 2,
                        };
                    }),
            ].sort((a, b) => {
                if (a.sortRank !== b.sortRank) return a.sortRank - b.sortRank;
                const ta = new Date(a.startAt || 0).getTime() || Infinity;
                const tb = new Date(b.startAt || 0).getTime() || Infinity;
                return ta - tb;
            });

            if (scheduleBadge) {
                scheduleBadge.textContent = String(activeSchedule.length);
                scheduleBadge.classList.toggle(
                    "hidden",
                    activeSchedule.length === 0
                );
            }

            if (!activeSchedule.length) {
                scheduleEl.innerHTML = `<p class="px-5 py-10 text-center text-sm text-slate-500">You have no pending or upcoming bookings or loans.</p>`;
            } else {
                scheduleEl.innerHTML = activeSchedule
                    .slice(0, 6)
                    .map((row) => {
                        const kindCls =
                            row.kind === "lab"
                                ? "bg-[#DBEAFE] text-[#1E40AF]"
                                : "bg-[#FFE4E6] text-[#BE123C]";
                        const kindLabel = row.kind === "lab" ? "Lab" : "Loan";

                        let stCls = "bg-[#FEF3C7] text-[#92400E]";
                        let stLabel = "Pending";
                        if (row.status === "approved") {
                            stCls = "bg-[#DCFCE7] text-[#166534]";
                            stLabel = "Approved";
                        } else if (row.status === "checked_out") {
                            stCls = "bg-[#DBEAFE] text-[#1E40AF]";
                            stLabel = "Checked Out";
                        }

                        const range = row.startAt
                            ? row.endAt
                                ? `${formatDisplayDate(
                                      row.startAt
                                  )} – ${formatDisplayDate(row.endAt)}`
                                : formatDisplayDate(row.startAt)
                            : "—";

                        return `
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[#FFF1F2]/60 transition-colors">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium ${kindCls}">${kindLabel}</span>
                                        <span class="font-medium text-sm text-slate-900 truncate">${escapeHtml(
                                            row.title
                                        )}</span>
                                        <span class="font-mono text-[11px] text-slate-400 shrink-0">#${escapeHtml(
                                            row.id
                                        )}</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500 truncate">
                                        ${
                                            row.meta
                                                ? `${escapeHtml(
                                                      row.meta
                                                  )} &middot; `
                                                : ""
                                        }${escapeHtml(range)}
                                    </p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium ${stCls}">${stLabel}</span>
                            </div>
                        `;
                    })
                    .join("");
            }
        }
    }

    // 3. Live Equipment Stock (progress bar per model)
    const stockEl = document.getElementById("stu-stock-list");
    if (stockEl) {
        if (!groups.length) {
            stockEl.innerHTML = `<p class="py-8 text-center text-sm text-slate-500">No equipment available for the selected time window.</p>`;
        } else {
            stockEl.innerHTML = groups
                .map((g) => {
                    const reserved = Math.max(0, g.total - g.available);
                    const avPct = g.total
                        ? ((g.available / g.total) * 100).toFixed(2)
                        : 0;
                    const resPct = g.total
                        ? ((reserved / g.total) * 100).toFixed(2)
                        : 0;
                    return `
                        <div>
                            <div class="flex items-baseline justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="text-sm font-semibold text-slate-900 truncate">${escapeHtml(
                                        g.name
                                    )}</span>
                                    <span class="ml-1.5 text-[11px] text-slate-400">${escapeHtml(
                                        g.category
                                    )}</span>
                                </div>
                                <span class="font-mono text-xs font-medium text-slate-600 shrink-0 tabular-nums">${
                                    g.available
                                }/${g.total} available</span>
                            </div>
                            <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-100 flex">
                                ${
                                    g.available > 0
                                        ? `<span class="h-full bg-[#16A34A]" style="width:${avPct}%" title="Available: ${g.available}"></span>`
                                        : ""
                                }
                                ${
                                    reserved > 0
                                        ? `<span class="h-full bg-[#2563EB]" style="width:${resPct}%" title="Reserved / In Use: ${reserved}"></span>`
                                        : ""
                                }
                            </div>
                        </div>
                    `;
                })
                .join("");
        }
    }

    // 4. Return Deadlines & Pickups (max 5)
    const dueEl = document.getElementById("stu-due-list");
    if (dueEl) {
        if (!signedIn) {
            dueEl.innerHTML = `<p class="px-5 py-8 text-center text-sm text-slate-500">Sign in to track pickup times and return deadlines.</p>`;
        } else {
            const ranked = activeLoanItems
                .map(({ it, loan, isOut }) => {
                    const endMs = loan?.end_at
                        ? new Date(loan.end_at).getTime()
                        : NaN;
                    const startMs = loan?.start_at
                        ? new Date(loan.start_at).getTime()
                        : NaN;
                    const isOverdue =
                        Number.isFinite(endMs) && endMs < nowMs && isOut;
                    const isDueSoon =
                        Number.isFinite(endMs) &&
                        !isOverdue &&
                        endMs - nowMs <= 24 * 60 * 60 * 1000 &&
                        isOut;
                    return {
                        it,
                        loan,
                        isOut,
                        isOverdue,
                        isDueSoon,
                        endMs,
                        startMs,
                    };
                })
                .sort((a, b) => {
                    if (a.isOverdue !== b.isOverdue)
                        return a.isOverdue ? -1 : 1;
                    if (a.isOut !== b.isOut) return a.isOut ? -1 : 1;
                    const ta = a.isOut ? a.endMs : a.startMs;
                    const tb = b.isOut ? b.endMs : b.startMs;
                    return (
                        (Number.isFinite(ta) ? ta : Infinity) -
                        (Number.isFinite(tb) ? tb : Infinity)
                    );
                })
                .slice(0, 5);

            if (!ranked.length) {
                dueEl.innerHTML = `<p class="px-5 py-8 text-center text-sm text-slate-500">No items awaiting pickup or return.</p>`;
            } else {
                dueEl.innerHTML = ranked
                    .map(({ it, loan, isOut, isOverdue, isDueSoon }) => {
                        const eqLabel = it.equipment?.asset_tag
                            ? `${it.equipment.asset_tag} · ${
                                  it.equipment.name || ""
                              }`
                            : it.equipment?.name ||
                              `Equipment #${it.equipment_id}`;
                        const metaText = isOut
                            ? `Loan #${loan.id} · Due ${
                                  loan.end_at
                                      ? formatDisplayDate(loan.end_at)
                                      : "—"
                              }`
                            : `Loan #${loan.id} · Pickup ${
                                  loan.start_at
                                      ? formatDisplayDate(loan.start_at)
                                      : "—"
                              }`;

                        let pill = `<span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">Ready Pickup</span>`;
                        if (isOverdue) {
                            pill = `<span class="shrink-0 rounded-full bg-[#FEF2F2] px-2.5 py-0.5 text-[11px] font-semibold text-[#DC2626]">Overdue</span>`;
                        } else if (isDueSoon) {
                            pill = `<span class="shrink-0 rounded-full bg-[#FEF3C7] px-2.5 py-0.5 text-[11px] font-medium text-[#92400E]">Due Soon</span>`;
                        } else if (isOut) {
                            pill = `<span class="shrink-0 rounded-full bg-[#DBEAFE] px-2.5 py-0.5 text-[11px] font-medium text-[#1E40AF]">Checked Out</span>`;
                        }

                        return `
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3 ${
                                isOverdue
                                    ? "bg-[#FEF2F2]/60"
                                    : "hover:bg-slate-50"
                            } transition-colors">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-900 truncate">${escapeHtml(
                                        eqLabel
                                    )}</p>
                                    <p class="mt-0.5 text-xs text-slate-500 truncate">${escapeHtml(
                                        metaText
                                    )}</p>
                                </div>
                                ${pill}
                            </div>
                        `;
                    })
                    .join("");
            }
        }
    }

    // 5. Recent Request Decisions (max 5)
    const decisionsEl = document.getElementById("stu-decisions-list");
    if (decisionsEl) {
        if (!signedIn) {
            decisionsEl.innerHTML = `<p class="px-5 py-8 text-center text-sm text-slate-500">Sign in to view approval and rejection updates.</p>`;
        } else {
            const decided = [
                ...bookings
                    .filter((b) => norm(b.status) !== "pending")
                    .map((b) => ({
                        kind: "lab",
                        id: b.id,
                        title: b.lab?.name || `Lab #${b.lab_id}`,
                        status: norm(b.status),
                        at: b.decided_at || b.updated_at || b.created_at,
                    })),
                ...loans
                    .filter((l) => norm(l.status) !== "pending")
                    .map((l) => ({
                        kind: "loan",
                        id: l.id,
                        title: loanSummary(l),
                        status: norm(l.status),
                        at: l.decided_at || l.updated_at || l.created_at,
                    })),
            ]
                .sort((a, b) => {
                    const ta = new Date(a.at || 0).getTime() || 0;
                    const tb = new Date(b.at || 0).getTime() || 0;
                    return tb - ta;
                })
                .slice(0, 5);

            if (!decided.length) {
                decisionsEl.innerHTML = `<p class="px-5 py-8 text-center text-sm text-slate-500">No decided requests yet.</p>`;
            } else {
                decisionsEl.innerHTML = decided
                    .map((row) => {
                        const kindCls =
                            row.kind === "lab"
                                ? "bg-[#DBEAFE] text-[#1E40AF]"
                                : "bg-[#FFE4E6] text-[#BE123C]";
                        const kindLabel = row.kind === "lab" ? "Lab" : "Loan";

                        let stCls = "bg-[#F3F4F6] text-[#6B7280]";
                        let stLabel =
                            row.status.charAt(0).toUpperCase() +
                            row.status.slice(1);
                        if (row.status === "approved") {
                            stCls = "bg-[#DCFCE7] text-[#166534]";
                        } else if (row.status === "rejected") {
                            stCls = "bg-[#FEF2F2] text-[#DC2626]";
                        } else if (
                            row.status === "returned" ||
                            row.status === "completed"
                        ) {
                            stCls = "bg-[#DBEAFE] text-[#1E40AF]";
                        }

                        const atText = row.at ? formatDisplayDate(row.at) : "—";
                        return `
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium ${kindCls}">${kindLabel}</span>
                                        <p class="text-sm font-medium text-slate-900 truncate">${escapeHtml(
                                            row.title
                                        )}</p>
                                        <span class="font-mono text-[11px] text-slate-400 shrink-0">#${escapeHtml(
                                            row.id
                                        )}</span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500">Updated ${escapeHtml(
                                        atText
                                    )}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-medium ${stCls}">${escapeHtml(
                            stLabel
                        )}</span>
                            </div>
                        `;
                    })
                    .join("");
            }
        }
    }

    const updatedEl = document.getElementById("student-overview-updated");
    if (updatedEl) {
        const now = new Date();
        updatedEl.textContent = `Updated ${now.toLocaleTimeString([], {
            hour: "2-digit",
            minute: "2-digit",
        })}`;
    }
}

document.addEventListener("DOMContentLoaded", () => {
    const defaults = getDefaultWindow();
    const setDefaultDates = (startId, endId) => {
        const s = document.getElementById(startId);
        const e = document.getElementById(endId);
        if (s && !s.value) s.value = defaults.start;
        if (e && !e.value) e.value = defaults.end;
    };
    setDefaultDates("booking-start", "booking-end");
    setDefaultDates("loan-start", "loan-end");

    document
        .getElementById("btn-sidebar-open")
        ?.addEventListener("click", openSidebar);
    document
        .getElementById("btn-sidebar-close")
        ?.addEventListener("click", closeSidebar);
    document
        .getElementById("sidebar-backdrop")
        ?.addEventListener("click", closeSidebar);
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") closeSidebar();
    });

    document.querySelectorAll("[data-tab-btn]").forEach((btn) => {
        btn.addEventListener("click", () => switchTab(btn.dataset.tabBtn));
    });
    document.querySelectorAll("[data-jump-tab]").forEach((btn) => {
        btn.addEventListener("click", () => switchTab(btn.dataset.jumpTab));
    });

    const hash = window.location.hash.replace("#", "");
    if (
        hash === "availability" &&
        document.querySelector('[data-tab-panel="loans"]')
    ) {
        switchTab("loans");
    } else if (hash && document.querySelector(`[data-tab-panel="${hash}"]`)) {
        switchTab(hash);
    }

    loadBookings();

    document
        .getElementById("btn-loans-refresh")
        ?.addEventListener("click", () => {
            loadLoans();
            const s =
                document.getElementById("loan-start")?.value || defaults.start;
            const e =
                document.getElementById("loan-end")?.value || defaults.end;
            loadAvailability(s, e);
        });
    document
        .getElementById("btn-approvals-refresh")
        ?.addEventListener("click", loadApprovalsQueue);

    document
        .getElementById("btn-maintenance-refresh")
        ?.addEventListener("click", loadMaintenanceData);
    document
        .getElementById("maint-active-eq-search")
        ?.addEventListener("input", renderMaintenanceActiveInventory);

    document
        .getElementById("btn-loan-reset-window")
        ?.addEventListener("click", () => {
            const fresh = getDefaultWindow();
            const s = document.getElementById("loan-start");
            const e = document.getElementById("loan-end");
            const search = document.getElementById("loan-device-search");
            const cat = document.getElementById("loan-device-category");
            if (s) s.value = fresh.start;
            if (e) e.value = fresh.end;
            if (search) search.value = "";
            if (cat) cat.value = "";
            loadAvailability(
                fresh.start,
                fresh.end,
                document.getElementById("form-loan")
            );
        });
    document
        .getElementById("loan-device-search")
        ?.addEventListener("input", renderLoanEquipmentPicker);
    document
        .getElementById("loan-device-category")
        ?.addEventListener("change", renderLoanEquipmentPicker);

    document
        .getElementById("loans-search")
        ?.addEventListener("input", renderLoansList);
    document
        .getElementById("loans-status-filter")
        ?.addEventListener("change", renderLoansList);
    document
        .getElementById("btn-loan-clear-selection")
        ?.addEventListener("click", () => {
            state.selectedGroupQty.clear();
            renderLoanEquipmentPicker();
        });
    document
        .getElementById("btn-loan-check-availability")
        ?.addEventListener("click", () => {
            const s = document.getElementById("loan-start")?.value || "";
            const e = document.getElementById("loan-end")?.value || "";
            loadAvailability(s, e, document.getElementById("form-loan"));
        });
    ["loan-start", "loan-end"].forEach((id) => {
        document.getElementById(id)?.addEventListener("change", () => {
            const s = document.getElementById("loan-start")?.value;
            const e = document.getElementById("loan-end")?.value;
            if (s && e)
                loadAvailability(s, e, document.getElementById("form-loan"));
        });
    });

    bindForm("form-booking", async ({ form }) => {
        const fd = new FormData(form);
        const res = await apiFetch(config().routes.bookingsStore, {
            method: "POST",
            body: {
                lab_id: Number(fd.get("lab_id")),
                start_at: formatDateTimeForApi(fd.get("start_at")),
                end_at: formatDateTimeForApi(fd.get("end_at")),
                purpose: String(fd.get("purpose") || "").trim(),
            },
        });

        await loadBookings();

        document.getElementById("booking-purpose").value = "";
        showToast(res.data?.message || "Booking submitted.", "success");
        loadApprovalsQueue();
    });

    bindForm("form-loan", async ({ form }) => {
        const equipmentIds = getSelectedEquipmentIds();
        if (equipmentIds.length === 0) {
            showFormErrors(form, {
                equipment_ids: ["Select at least one available device."],
            });
            showToast(
                "Select at least one device before submitting.",
                "warning"
            );
            return;
        }

        const startVal = document.getElementById("loan-start").value;
        const endVal = document.getElementById("loan-end").value;
        const purpose = document.getElementById("loan-purpose").value.trim();

        try {
            const res = await apiFetch(config().routes.loansStore, {
                method: "POST",
                body: {
                    start_at: formatDateTimeForApi(startVal),
                    end_at: formatDateTimeForApi(endVal),
                    purpose,
                    equipment_ids: equipmentIds,
                },
            });

            state.selectedGroupQty.clear();
            document.getElementById("loan-purpose").value = "";
            showToast(
                res.data?.message || "Equipment loan submitted.",
                "success"
            );

            const refreshTasks = [
                loadLoans(),
                loadAvailability(startVal, endVal),
            ];
            if (config().permissions?.manageMaintenance) {
                refreshTasks.push(loadMaintenanceData());
            }
            await Promise.all(refreshTasks);
        } catch (err) {
            if (err.status === 409) {
                await loadAvailability(startVal, endVal);
                showToast(
                    `${err.message} Selection updated—please review and retry.`,
                    "error"
                );
                return;
            }
            throw err;
        }
    });

    const runMaint = async (label, url, body, onSuccess) => {
        try {
            const res = await apiFetch(url, { method: "POST", body });
            appendLog("admin-maintenance-log", state.maintenanceLog, {
                ok: true,
                status: res.status,
                label,
                message: "Saved successfully.",
            });
            showToast(`${label}: succeeded.`, "success");
            if (onSuccess) await onSuccess(res.data);
        } catch (err) {
            appendLog("admin-maintenance-log", state.maintenanceLog, {
                ok: false,
                status: err.status || "ERR",
                label,
                message: err.message,
            });
            throw err;
        }
    };

    bindForm("form-item-return", async ({ form }) => {
        const fd = new FormData(form);
        const itemId = fd.get("item_id");
        await runMaint(
            `Return Item #${itemId}`,
            buildUrl(config().routes.itemReturn, itemId),
            {
                condition_on_return: String(
                    fd.get("condition_on_return") || ""
                ).trim(),
                suspected_fault: Boolean(
                    document.getElementById("ret-suspected-fault")?.checked
                ),
            },
            async () => {
                form.reset();
                await Promise.all([
                    loadLoans(),
                    loadAvailability(
                        state.activeWindow.start_at,
                        state.activeWindow.end_at
                    ),
                ]);
            }
        );
    });

    bindForm("form-repair-store", async ({ form }) => {
        const fd = new FormData(form);
        const eqId = fd.get("equipment_id");
        await runMaint(
            `Open Repair (Equipment #${eqId})`,
            buildUrl(config().routes.repairStore, eqId),
            { description: String(fd.get("description") || "").trim() },
            async (data) => {
                form.reset();
                if (data?.id)
                    showToast(
                        `Repair Ticket #${data.id} created (status: open).`,
                        "info"
                    );
                await loadAvailability(
                    state.activeWindow.start_at,
                    state.activeWindow.end_at
                );
            }
        );
    });

    bindForm("form-clear-hold", async ({ form }) => {
        const eqId = new FormData(form).get("equipment_id");
        await runMaint(
            `Clear Hold (Equipment #${eqId})`,
            buildUrl(config().routes.equipmentClearHold, eqId),
            undefined,
            async () => {
                form.reset();
                await loadAvailability(
                    state.activeWindow.start_at,
                    state.activeWindow.end_at
                );
            }
        );
    });

    bindForm("form-repair-start", async ({ form }) => {
        const repairId = new FormData(form).get("repair_id");
        await runMaint(
            `Start Repair #${repairId}`,
            buildUrl(config().routes.repairStart, repairId),
            undefined,
            async () => form.reset()
        );
    });

    bindForm("form-repair-inspect", async ({ form }) => {
        const fd = new FormData(form);
        const repairId = fd.get("repair_id");
        const accepted = String(fd.get("accepted")) === "1";
        await runMaint(
            `Inspect Repair #${repairId} (${accepted ? "Pass" : "Fail"})`,
            buildUrl(config().routes.repairInspect, repairId),
            {
                accepted,
                resolution_notes: String(
                    fd.get("resolution_notes") || ""
                ).trim(),
            },
            async () => {
                form.reset();
                await loadAvailability(
                    state.activeWindow.start_at,
                    state.activeWindow.end_at
                );
            }
        );
    });
    const maintSubtabActiveClasses = [
        "bg-indigo-600",
        "text-white",
        "shadow-xs",
    ];
    const maintSubtabInactiveClasses = [
        "text-slate-600",
        "hover:bg-slate-100",
        "hover:text-slate-900",
    ];
    const switchMaintSubtab = (subtabName) => {
        document.querySelectorAll("[data-maint-subpanel]").forEach((panel) => {
            panel.classList.toggle(
                "hidden",
                panel.dataset.maintSubpanel !== subtabName
            );
        });
        document.querySelectorAll("[data-maint-subtab]").forEach((btn) => {
            const active = btn.dataset.maintSubtab === subtabName;
            btn.setAttribute("aria-selected", active ? "true" : "false");
            btn.classList.remove(
                ...(active
                    ? maintSubtabInactiveClasses
                    : maintSubtabActiveClasses)
            );
            btn.classList.add(
                ...(active
                    ? maintSubtabActiveClasses
                    : maintSubtabInactiveClasses)
            );
            const badge = btn.querySelector("[data-maint-subtab-badge]");
            if (badge) {
                badge.classList.toggle("bg-white/20", active);
                badge.classList.toggle("text-white", active);
                badge.classList.toggle("bg-amber-100", !active);
                badge.classList.toggle("text-amber-800", !active);
            }
        });
    };
    document.querySelectorAll("[data-maint-subtab]").forEach((btn) => {
        btn.addEventListener("click", () =>
            switchMaintSubtab(btn.dataset.maintSubtab)
        );
    });
    document.querySelectorAll("[data-maint-jump-subtab]").forEach((card) => {
        card.addEventListener("click", () =>
            switchMaintSubtab(card.dataset.maintJumpSubtab)
        );
    });
    switchMaintSubtab("approval");
    const adminOverviewRefreshBtn = document.getElementById(
        "btn-admin-overview-refresh"
    );
    if (adminOverviewRefreshBtn) {
        adminOverviewRefreshBtn.addEventListener("click", async () => {
            const orig = adminOverviewRefreshBtn.textContent;
            adminOverviewRefreshBtn.disabled = true;
            adminOverviewRefreshBtn.textContent = "Refreshing...";
            try {
                const tasks = [];
                if (config().permissions?.manageApprovals) {
                    tasks.push(loadApprovalsQueue());
                }
                if (config().permissions?.manageMaintenance) {
                    tasks.push(loadMaintenanceData());
                }
                await Promise.all(tasks);
            } finally {
                adminOverviewRefreshBtn.disabled = false;
                adminOverviewRefreshBtn.textContent = orig;
            }
        });
    }
    renderAdminOverview();
    const studentOverviewRefreshBtn = document.getElementById(
        "btn-student-overview-refresh"
    );
    if (studentOverviewRefreshBtn) {
        studentOverviewRefreshBtn.addEventListener("click", async () => {
            const orig = studentOverviewRefreshBtn.textContent;
            studentOverviewRefreshBtn.disabled = true;
            studentOverviewRefreshBtn.textContent = "Refreshing...";
            try {
                const s =
                    state.activeWindow?.start_at ||
                    document.getElementById("loan-start")?.value ||
                    defaults.start;
                const e =
                    state.activeWindow?.end_at ||
                    document.getElementById("loan-end")?.value ||
                    defaults.end;
                const tasks = [loadAvailability(s, e)];
                if (config().user) {
                    tasks.push(loadBookings(), loadLoans());
                }
                await Promise.all(tasks);
                renderStudentOverview();
            } finally {
                studentOverviewRefreshBtn.disabled = false;
                studentOverviewRefreshBtn.textContent = orig;
            }
        });
    }
    renderStudentOverview();
    loadAvailability(defaults.start, defaults.end);
    loadLoans();
    if (config().permissions?.manageApprovals) loadApprovalsQueue();
    if (config().permissions?.manageMaintenance) loadMaintenanceData();
});
