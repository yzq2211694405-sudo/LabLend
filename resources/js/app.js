const state = {
    availableEquipment: [],
    equipmentDirectory: new Map(),
    selectedEquipmentIds: new Set(),
    loans: [],
    sessionBookings: [],
    approvalsLog: [],
    maintenanceLog: [],
    activeWindow: { start_at: "", end_at: "" },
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

function formatDateTimeForApi(value) {
    if (!value) return "";
    const normalized = String(value).replace("T", " ");
    return normalized.length === 16 ? `${normalized}:00` : normalized;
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

function switchTab(tabName) {
    if (!document.querySelector(`[data-tab-panel="${tabName}"]`)) return;

    document.querySelectorAll("[data-tab-panel]").forEach((panel) => {
        panel.classList.toggle("hidden", panel.dataset.tabPanel !== tabName);
    });
    document.querySelectorAll("[data-tab-btn]").forEach((btn) => {
        const active = btn.dataset.tabBtn === tabName;
        btn.classList.toggle("border-indigo-600", active);
        btn.classList.toggle("text-indigo-600", active);
        btn.classList.toggle("border-transparent", !active);
        btn.classList.toggle("text-slate-600", !active);
    });

    if (history.replaceState) {
        history.replaceState(null, "", `#${tabName}`);
    }
}

async function loadAvailability(
    startInputVal,
    endInputVal,
    formForErrors = null
) {
    const errorBox = document.getElementById("avail-error");
    if (errorBox) errorBox.classList.add("hidden");
    if (formForErrors) clearFormErrors(formForErrors);

    const start_at = formatDateTimeForApi(startInputVal);
    const end_at = formatDateTimeForApi(endInputVal);
    state.activeWindow = { start_at, end_at };

    const qs = new URLSearchParams({ start_at, end_at }).toString();

    try {
        const res = await apiFetch(`${config().routes.availability}?${qs}`);
        const list = Array.isArray(res.data?.available_equipment)
            ? res.data.available_equipment
            : [];
        state.availableEquipment = list;
        list.forEach((item) =>
            state.equipmentDirectory.set(Number(item.id), item)
        );

        populateCategoryOptions();
        renderAvailabilityTable();
        renderLoanEquipmentPicker();
        renderOverview();
    } catch (err) {
        state.availableEquipment = [];
        if (err.status === 422 && err.errors && formForErrors) {
            showFormErrors(formForErrors, err.errors);
        }
        if (errorBox) {
            errorBox.textContent = err.message;
            errorBox.classList.remove("hidden");
        }
        renderAvailabilityTable();
        renderLoanEquipmentPicker();
        renderOverview();
    }
}

function populateCategoryOptions() {
    const select = document.getElementById("avail-category");
    if (!select) return;

    const prev = select.value;
    const seen = new Map();
    state.availableEquipment.forEach((item) => {
        const label = categoryLabel(item);
        const key = String(item.category_id ?? label);
        if (label !== "—") seen.set(key, label);
    });

    select.innerHTML =
        `<option value="">All Categories</option>` +
        [...seen.entries()]
            .sort((a, b) => a[1].localeCompare(b[1]))
            .map(
                ([key, label]) =>
                    `<option value="${escapeHtml(key)}">${escapeHtml(
                        label
                    )}</option>`
            )
            .join("");
    select.value = prev;
}

function renderAvailabilityTable() {
    const tbody = document.getElementById("avail-tbody");
    const empty = document.getElementById("avail-empty");
    const count = document.getElementById("avail-count");
    if (!tbody) return;

    const search = (document.getElementById("avail-search")?.value || "")
        .trim()
        .toLowerCase();
    const cat = document.getElementById("avail-category")?.value || "";

    const filtered = state.availableEquipment.filter((item) => {
        const matchesSearch =
            !search ||
            String(item.name || "")
                .toLowerCase()
                .includes(search) ||
            String(item.asset_tag || "")
                .toLowerCase()
                .includes(search);
        const matchesCat =
            !cat || String(item.category_id ?? categoryLabel(item)) === cat;
        return matchesSearch && matchesCat;
    });

    if (count)
        count.textContent = `${filtered.length} device${
            filtered.length === 1 ? "" : "s"
        } available`;

    if (!filtered.length) {
        tbody.innerHTML = "";
        empty?.classList.remove("hidden");
        return;
    }

    empty?.classList.add("hidden");
    tbody.innerHTML = filtered
        .map(
            (item) => `
        <tr class="hover:bg-slate-50 transition-colors">
            <td class="px-5 py-3 font-mono text-xs text-slate-600 tabular-nums">${escapeHtml(
                item.asset_tag || `#${item.id}`
            )}</td>
            <td class="px-5 py-3 font-medium text-slate-900">${escapeHtml(
                item.name
            )}</td>
            <td class="px-5 py-3 text-slate-600">${escapeHtml(
                categoryLabel(item)
            )}</td>
            <td class="px-5 py-3">${statusBadge(item.status)}</td>
            <td class="px-5 py-3 text-right">
                <button type="button" data-select-for-loan="${escapeHtml(
                    item.id
                )}"
                    class="rounded-md border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-100 transition-colors cursor-pointer">
                    + Add to Loan
                </button>
            </td>
        </tr>
    `
        )
        .join("");

    tbody.querySelectorAll("[data-select-for-loan]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const id = Number(btn.dataset.selectForLoan);
            state.selectedEquipmentIds.add(id);
            const loanStart = document.getElementById("loan-start");
            const loanEnd = document.getElementById("loan-end");
            const availStart = document.getElementById("avail-start");
            const availEnd = document.getElementById("avail-end");
            if (loanStart && availStart) loanStart.value = availStart.value;
            if (loanEnd && availEnd) loanEnd.value = availEnd.value;
            renderLoanEquipmentPicker();
            switchTab("loans");
            showToast("Device added to your loan selection.", "info");
        });
    });
}

function renderLoanEquipmentPicker() {
    const picker = document.getElementById("loan-equipment-picker");
    const chips = document.getElementById("loan-selected-chips");
    const countLabel = document.getElementById("loan-selected-count");
    if (!picker) return;

    const availableIdSet = new Set(
        state.availableEquipment.map((item) => Number(item.id))
    );

    if (countLabel) {
        countLabel.textContent = `(${state.selectedEquipmentIds.size} selected)`;
    }

    if (chips) {
        if (state.selectedEquipmentIds.size === 0) {
            chips.classList.add("hidden");
            chips.innerHTML = "";
        } else {
            chips.classList.remove("hidden");
            chips.innerHTML = [...state.selectedEquipmentIds]
                .map((id) => {
                    const info = state.equipmentDirectory.get(id);
                    const label = info
                        ? `${info.asset_tag || `#${id}`} · ${info.name}`
                        : `Equipment #${id}`;
                    const stillAvailable = availableIdSet.has(id);
                    const cls = stillAvailable
                        ? "bg-indigo-50 text-indigo-700 border-indigo-200"
                        : "bg-rose-50 text-rose-700 border-rose-200";
                    return `
                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium ${cls}">
                        <span>${escapeHtml(label)}${
                        stillAvailable ? "" : " (unavailable)"
                    }</span>
                        <button type="button" data-remove-selected="${escapeHtml(
                            id
                        )}" class="hover:opacity-70 cursor-pointer" aria-label="Remove">&times;</button>
                    </span>
                `;
                })
                .join("");

            chips.querySelectorAll("[data-remove-selected]").forEach((btn) => {
                btn.addEventListener("click", () => {
                    state.selectedEquipmentIds.delete(
                        Number(btn.dataset.removeSelected)
                    );
                    renderLoanEquipmentPicker();
                });
            });
        }
    }

    if (!state.availableEquipment.length) {
        picker.innerHTML = `<p class="text-sm text-slate-500 col-span-full py-4 text-center">No devices available for the chosen dates. Try another window.</p>`;
        return;
    }

    picker.innerHTML = state.availableEquipment
        .map((item) => {
            const id = Number(item.id);
            const checked = state.selectedEquipmentIds.has(id);
            return `
            <label class="flex items-start gap-2.5 rounded-lg border p-3 cursor-pointer transition-colors ${
                checked
                    ? "border-indigo-500 bg-indigo-50/40"
                    : "border-slate-200 hover:bg-slate-50"
            }">
                <input type="checkbox" value="${escapeHtml(id)}" ${
                checked ? "checked" : ""
            }
                    class="loan-device-checkbox mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span class="min-w-0">
                    <span class="block text-sm font-medium text-slate-900 truncate">${escapeHtml(
                        item.name
                    )}</span>
                    <span class="block text-xs text-slate-500 font-mono">${escapeHtml(
                        item.asset_tag || `#${id}`
                    )} &middot; ${escapeHtml(categoryLabel(item))}</span>
                </span>
            </label>
        `;
        })
        .join("");

    picker.querySelectorAll(".loan-device-checkbox").forEach((cb) => {
        cb.addEventListener("change", () => {
            const id = Number(cb.value);
            if (cb.checked) {
                state.selectedEquipmentIds.add(id);
            } else {
                state.selectedEquipmentIds.delete(id);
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
                ? `<div class="mt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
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
                                <span class="font-mono text-[10px] text-slate-400">Item #${escapeHtml(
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
            : `<p class="px-5 py-6 text-center text-slate-400">${
                  signedIn
                      ? "No loan records yet."
                      : "Sign in to view your loans."
              }</p>`;
    }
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

document.addEventListener("DOMContentLoaded", () => {
    const defaults = getDefaultWindow();
    const setDefaultDates = (startId, endId) => {
        const s = document.getElementById(startId);
        const e = document.getElementById(endId);
        if (s && !s.value) s.value = defaults.start;
        if (e && !e.value) e.value = defaults.end;
    };
    setDefaultDates("avail-start", "avail-end");
    setDefaultDates("booking-start", "booking-end");
    setDefaultDates("loan-start", "loan-end");

    document.querySelectorAll("[data-tab-btn]").forEach((btn) => {
        btn.addEventListener("click", () => switchTab(btn.dataset.tabBtn));
    });
    document.querySelectorAll("[data-jump-tab]").forEach((btn) => {
        btn.addEventListener("click", () => switchTab(btn.dataset.jumpTab));
    });
    const hash = window.location.hash.replace("#", "");
    if (hash && document.querySelector(`[data-tab-panel="${hash}"]`)) {
        switchTab(hash);
    }

    document
        .getElementById("btn-refresh-overview")
        ?.addEventListener("click", () => {
            loadAvailability(
                document.getElementById("avail-start")?.value || defaults.start,
                document.getElementById("avail-end")?.value || defaults.end
            );
            loadLoans();
        });
    document
        .getElementById("btn-loans-refresh")
        ?.addEventListener("click", loadLoans);

    bindForm("form-availability-window", async ({ form }) => {
        const s = document.getElementById("avail-start").value;
        const e = document.getElementById("avail-end").value;
        await loadAvailability(s, e, form);
    });
    document
        .getElementById("btn-avail-reset")
        ?.addEventListener("click", () => {
            const fresh = getDefaultWindow();
            document.getElementById("avail-start").value = fresh.start;
            document.getElementById("avail-end").value = fresh.end;
            document.getElementById("avail-search").value = "";
            document.getElementById("avail-category").value = "";
            loadAvailability(fresh.start, fresh.end);
        });
    document
        .getElementById("avail-search")
        ?.addEventListener("input", renderAvailabilityTable);
    document
        .getElementById("avail-category")
        ?.addEventListener("change", renderAvailabilityTable);

    document
        .getElementById("loans-search")
        ?.addEventListener("input", renderLoansList);
    document
        .getElementById("loans-status-filter")
        ?.addEventListener("change", renderLoansList);
    document
        .getElementById("btn-loan-clear-selection")
        ?.addEventListener("click", () => {
            state.selectedEquipmentIds.clear();
            renderLoanEquipmentPicker();
        });
    document
        .getElementById("btn-loan-check-availability")
        ?.addEventListener("click", () => {
            const s = document.getElementById("loan-start").value;
            const e = document.getElementById("loan-end").value;
            loadAvailability(s, e, document.getElementById("form-loan"));
        });
    ["loan-start", "loan-end"].forEach((id) => {
        document.getElementById(id)?.addEventListener("change", () => {
            const s = document.getElementById("loan-start").value;
            const e = document.getElementById("loan-end").value;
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
        if (res.data?.booking) {
            state.sessionBookings.unshift(res.data.booking);
            renderSessionBookings();
        }
        document.getElementById("booking-purpose").value = "";
        showToast(res.data?.message || "Booking submitted.", "success");
    });

    bindForm("form-loan", async ({ form }) => {
        if (state.selectedEquipmentIds.size === 0) {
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
                    equipment_ids: [...state.selectedEquipmentIds],
                },
            });
            state.selectedEquipmentIds.clear();
            document.getElementById("loan-purpose").value = "";
            showToast(
                res.data?.message || "Equipment loan submitted.",
                "success"
            );
            await Promise.all([
                loadLoans(),
                loadAvailability(startVal, endVal),
            ]);
        } catch (err) {
            if (err.status === 409) {
                await loadAvailability(startVal, endVal);
                showToast(
                    `${err.message} Valid selections were kept—remove any unavailable device and retry.`,
                    "error"
                );
                return;
            }
            throw err;
        }
    });

    const bindDecisionForm = (
        formId,
        idField,
        approveTpl,
        rejectTpl,
        labelPrefix
    ) => {
        bindForm(formId, async ({ form, event }) => {
            const action = event.submitter?.dataset.action || "approve";
            const id = new FormData(form).get(idField);
            const url = buildUrl(
                action === "reject" ? rejectTpl : approveTpl,
                id
            );
            try {
                const res = await apiFetch(url, { method: "POST" });
                const msg =
                    res.data?.message || `${labelPrefix} #${id} ${action}d.`;
                appendLog("admin-approvals-log", state.approvalsLog, {
                    ok: true,
                    status: res.status,
                    label: `${labelPrefix} #${id} (${action})`,
                    message: msg,
                });
                showToast(msg, "success");
                form.reset();
                if (labelPrefix === "Loan") await loadLoans();
            } catch (err) {
                appendLog("admin-approvals-log", state.approvalsLog, {
                    ok: false,
                    status: err.status || "ERR",
                    label: `${labelPrefix} #${id} (${action})`,
                    message: err.message,
                });
                throw err;
            }
        });
    };
    bindDecisionForm(
        "form-booking-approval",
        "booking_id",
        config().routes.bookingApprove,
        config().routes.bookingReject,
        "Booking"
    );
    bindDecisionForm(
        "form-loan-approval",
        "loan_id",
        config().routes.loanApprove,
        config().routes.loanReject,
        "Loan"
    );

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

    loadAvailability(defaults.start, defaults.end);
    loadLoans();
});
