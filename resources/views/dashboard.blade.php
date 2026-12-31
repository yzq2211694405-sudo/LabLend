@extends('layouts.app')

@section('title', 'LabLend — FSKTM Lab & Equipment Portal')

@section('content')
    @guest
        <div
            class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="font-medium">No active session detected.</p>
                <p class="text-xs text-amber-800 mt-0.5">
                    You can browse equipment availability now. Submitting bookings, viewing/submitting loans, and accessing
                    admin controls require an authenticated session.
                </p>
            </div>
            @if (Route::has('login'))
                <a href="{{ route('login') }}"
                    class="shrink-0 inline-flex items-center justify-center rounded-lg bg-amber-900 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-amber-800 transition-colors">
                    Sign In &rarr;
                </a>
            @endif
        </div>
    @endguest

    {{-- OVERVIEW --}}
    @canany(['manage-approvals', 'manage-maintenance'])
        <div data-tab-panel="overview" id="admin-overview-dashboard" class="space-y-6">
            {{-- HERO BANNER LAB ADMIN (tanpa tombol duplikat ke sidebar) --}}
            <div
                class="rounded-2xl bg-gradient-to-br from-indigo-950 via-slate-900 to-indigo-900 text-white p-6 sm:p-8 shadow-xs border border-indigo-500/20">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                    <div class="max-w-2xl">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-indigo-400/15 border border-indigo-300/30 px-2.5 py-0.5 text-xs font-medium text-indigo-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-300"></span>
                            Lab Admin Console
                        </span>
                        <h1 class="mt-3 text-2xl sm:text-3xl font-semibold tracking-tight text-white"
                            style="color: #ffffff;">
                            Manage approvals, returns &amp; maintenance.
                        </h1>
                        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                            Signed in as {{ auth()->user()->name }}. Live overview of pending lab bookings, equipment loans,
                            stock health, and return deadlines.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <span id="admin-overview-updated" class="font-mono text-xs text-slate-300">Syncing...</span>
                        <button type="button" id="btn-admin-overview-refresh"
                            class="inline-flex items-center justify-center rounded-lg border border-white/30 bg-white/10 px-4 py-2 text-sm font-medium text-white hover:bg-white/20 transition-colors cursor-pointer">
                            Refresh
                        </button>
                    </div>
                </div>
            </div>

            {{-- 4 KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#FACC15]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pending Lab Bookings</p>
                    <p id="ov-kpi-bookings" class="mt-2 font-mono text-3xl font-bold text-[#D97706] tabular-nums">&mdash;</p>
                    <p id="ov-kpi-bookings-sub" class="mt-1 text-xs text-slate-500">Awaiting review</p>
                </div>

                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#E11D48]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pending Equipment Loans</p>
                    <p id="ov-kpi-loans" class="mt-2 font-mono text-3xl font-bold text-[#E11D48] tabular-nums">&mdash;</p>
                    <p id="ov-kpi-loans-sub" class="mt-1 text-xs text-slate-500">Awaiting review</p>
                </div>

                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#2563EB]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Active / Checked Out</p>
                    <p id="ov-kpi-active-out" class="mt-2 font-mono text-3xl font-bold text-[#2563EB] tabular-nums">&mdash;</p>
                    <p id="ov-kpi-active-out-sub" class="mt-1 text-xs text-slate-500">Loading active items...</p>
                </div>

                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#16A34A]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Equipment Health</p>
                    <p id="ov-kpi-health" class="mt-2 font-mono text-3xl font-bold text-[#16A34A] tabular-nums">&mdash;</p>
                    <p id="ov-kpi-health-sub" class="mt-1 text-xs text-slate-500">Loading inventory...</p>
                </div>
            </div>

            {{-- Asymmetric Grid (7 / 5) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div
                    class="lg:col-span-7 rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Needs Attention</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Oldest pending lab bookings &amp; equipment loans awaiting
                                decision.</p>
                        </div>
                        <span id="ov-pending-total-badge"
                            class="hidden rounded-full bg-[#FACC15] px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-900 tabular-nums">
                            0
                        </span>
                    </div>
                    <div id="ov-needs-attention-list" class="divide-y divide-slate-100">
                        <p class="px-5 py-8 text-center text-sm text-slate-400">Loading pending queue...</p>
                    </div>
                </div>

                <div
                    class="lg:col-span-5 rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] flex flex-col">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h2 class="text-base font-semibold text-slate-900">Stock Health by Model</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Grouped view of physical assets across all states.</p>
                    </div>
                    <div id="ov-stock-health-list" class="p-5 space-y-4 flex-1">
                        <p class="py-6 text-center text-sm text-slate-400">Loading inventory breakdown...</p>
                    </div>
                    <div
                        class="px-5 py-3 border-t border-slate-100 bg-slate-50/70 rounded-b-2xl flex flex-wrap items-center gap-4 text-[11px] font-medium text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span
                                class="w-2.5 h-2.5 rounded-full bg-[#16A34A]"></span>In Lab</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="w-2.5 h-2.5 rounded-full bg-[#2563EB]"></span>Checked Out</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="w-2.5 h-2.5 rounded-full bg-[#E11D48]"></span>Maintenance</span>
                    </div>
                </div>
            </div>

            {{-- Bottom Split (50 / 50) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div
                    class="rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h2 class="text-base font-semibold text-slate-900">Upcoming &amp; Overdue Returns</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Approved equipment items sorted by earliest return deadline.
                        </p>
                    </div>
                    <div id="ov-due-list" class="divide-y divide-slate-100">
                        <p class="px-5 py-8 text-center text-sm text-slate-400">Loading return deadlines...</p>
                    </div>
                </div>

                <div
                    class="rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h2 class="text-base font-semibold text-slate-900">Maintenance Holds &amp; Recent Returns</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Hidden damaged devices and latest condition inspections.</p>
                    </div>
                    <div id="ov-health-activity-list" class="divide-y divide-slate-100">
                        <p class="px-5 py-8 text-center text-sm text-slate-400">Loading activity...</p>
                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- STUDENT / MEMBER COMMAND CENTER OVERVIEW --}}
        <div data-tab-panel="overview" id="student-overview-dashboard" class="space-y-6">
            {{-- HERO BANNER MEMBER (tanpa tombol duplikat ke sidebar) --}}
            <div
                class="rounded-2xl bg-gradient-to-br from-emerald-950 via-slate-900 to-teal-950 text-white p-6 sm:p-8 shadow-xs border border-emerald-500/20">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                    <div class="max-w-2xl">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 border border-emerald-300/30 px-2.5 py-0.5 text-xs font-medium text-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-300"></span>
                            {{ auth()->check() ? 'Member Portal' : 'FSKTM Resource Portal' }}
                        </span>
                        <h1 class="mt-3 text-2xl sm:text-3xl font-semibold tracking-tight text-white"
                            style="color: #ffffff;">
                            Reserve lab rooms &amp; borrow shared equipment.
                        </h1>
                        <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                            {{ auth()->check() ? 'Signed in as ' . auth()->user()->name . '. ' : '' }}Live snapshot of your
                            booking requests, borrowed devices, return deadlines, and current equipment stock.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <span id="student-overview-updated" class="font-mono text-xs text-emerald-200/80">Syncing...</span>
                        <button type="button" id="btn-student-overview-refresh"
                            class="inline-flex items-center justify-center rounded-lg border border-white/30 bg-white/10 px-4 py-2 text-sm font-medium text-white hover:bg-white/20 transition-colors cursor-pointer">
                            Refresh
                        </button>
                    </div>
                </div>
            </div>

            {{-- 4 KPI Cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#FACC15]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pending Requests</p>
                    <p id="stu-kpi-pending" class="mt-2 font-mono text-3xl font-bold text-[#D97706] tabular-nums">&mdash;</p>
                    <p id="stu-kpi-pending-sub" class="mt-1 text-xs text-slate-500">Loading requests...</p>
                </div>

                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#E11D48]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Approved &amp; Upcoming</p>
                    <p id="stu-kpi-approved" class="mt-2 font-mono text-3xl font-bold text-[#E11D48] tabular-nums">&mdash;</p>
                    <p id="stu-kpi-approved-sub" class="mt-1 text-xs text-slate-500">Loading schedule...</p>
                </div>

                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#2563EB]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Currently Borrowed</p>
                    <p id="stu-kpi-borrowed" class="mt-2 font-mono text-3xl font-bold text-[#2563EB] tabular-nums">&mdash;</p>
                    <p id="stu-kpi-borrowed-sub" class="mt-1 text-xs text-slate-500">Loading active loans...</p>
                </div>

                <div
                    class="relative overflow-hidden rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md p-5 shadow-[0_8px_32px_rgba(0,0,0,0.08)]">
                    <span class="absolute inset-x-0 top-0 h-1 bg-[#16A34A]"></span>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Equipment Available</p>
                    <p id="stu-kpi-available" class="mt-2 font-mono text-3xl font-bold text-[#16A34A] tabular-nums">&mdash;</p>
                    <p id="stu-kpi-available-sub" class="mt-1 text-xs text-slate-500">Checking stock...</p>
                </div>
            </div>

            {{-- Asymmetric Grid (7 / 5) --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div
                    class="lg:col-span-7 rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">My Schedule &amp; Active Requests</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Your pending and approved lab bookings and equipment
                                loans.</p>
                        </div>
                        <span id="stu-schedule-badge"
                            class="hidden rounded-full bg-[#FACC15] px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-900 tabular-nums">
                            0
                        </span>
                    </div>
                    <div id="stu-schedule-list" class="divide-y divide-slate-100">
                        <p class="px-5 py-8 text-center text-sm text-slate-400">Loading your schedule...</p>
                    </div>
                </div>

                <div
                    class="lg:col-span-5 rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] flex flex-col">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h2 class="text-base font-semibold text-slate-900">Live Equipment Stock</h2>
                        <p id="stu-stock-window-label" class="text-xs text-slate-500 mt-0.5">Available units for the active
                            time window.</p>
                    </div>
                    <div id="stu-stock-list" class="p-5 space-y-4 flex-1">
                        <p class="py-6 text-center text-sm text-slate-400">Loading stock availability...</p>
                    </div>
                    <div
                        class="px-5 py-3 border-t border-slate-100 bg-slate-50/70 rounded-b-2xl flex flex-wrap items-center gap-4 text-[11px] font-medium text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span
                                class="w-2.5 h-2.5 rounded-full bg-[#16A34A]"></span>Available</span>
                        <span class="inline-flex items-center gap-1.5"><span
                                class="w-2.5 h-2.5 rounded-full bg-[#2563EB]"></span>Reserved / In Use</span>
                    </div>
                </div>
            </div>

            {{-- Bottom Split (50 / 50) --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div
                    class="rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h2 class="text-base font-semibold text-slate-900">Return Deadlines &amp; Pickups</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Track approved equipment awaiting pickup or return.</p>
                    </div>
                    <div id="stu-due-list" class="divide-y divide-slate-100">
                        <p class="px-5 py-8 text-center text-sm text-slate-400">Loading deadlines...</p>
                    </div>
                </div>

                <div
                    class="rounded-2xl border border-white/60 bg-white/80 backdrop-blur-md shadow-[0_8px_32px_rgba(0,0,0,0.08)] overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100">
                        <h2 class="text-base font-semibold text-slate-900">Recent Request Decisions</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Latest status updates on your bookings and loans.</p>
                    </div>
                    <div id="stu-decisions-list" class="divide-y divide-slate-100">
                        <p class="px-5 py-8 text-center text-sm text-slate-400">Loading recent decisions...</p>
                    </div>
                </div>
            </div>
        </div>
    @endcanany

    @include('sections.bookings')
    @include('sections.loans')

    @can('manage-approvals')
        @include('sections.admin-approvals')
    @endcan

    @can('manage-resources')
        @include('sections.resources')
    @endcan
    @can('manage-maintenance')
        @include('sections.admin-maintenance')
    @endcan
@endsection