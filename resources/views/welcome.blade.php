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
    <section data-tab-panel="overview" class="space-y-6">
        <div
            class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-indigo-950 text-white p-6 sm:p-8 shadow-xs">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-5">
                <div class="max-w-2xl">
                    <span
                        class="inline-flex items-center rounded-full bg-white/10 border border-white/15 px-2.5 py-0.5 text-xs font-medium text-indigo-200">
                        FSKTM Resource Portal
                    </span>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-semibold tracking-tight">
                        Reserve lab rooms &amp; borrow shared equipment.
                    </h1>
                    <p class="mt-2 text-sm text-slate-300 leading-relaxed">
                        Lab room bookings and multi-device equipment loans are handled independently—check real-time
                        availability before submitting your request.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <button type="button" data-jump-tab="bookings"
                        class="rounded-lg bg-white px-4 py-2 text-sm font-medium text-slate-900 hover:bg-slate-100 transition-colors cursor-pointer">
                        + Book a Lab
                    </button>
                    <button type="button" data-jump-tab="loans"
                        class="rounded-lg bg-indigo-500 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-400 transition-colors cursor-pointer">
                        + Borrow Equipment
                    </button>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-4">
            <h2 class="text-sm font-semibold text-slate-700 uppercase tracking-wider">Live Summary</h2>
            <button type="button" id="btn-refresh-overview"
                class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer">
                Refresh Data
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200/80 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Available Devices</p>
                <p id="kpi-available-count" class="mt-2 text-3xl font-semibold text-emerald-600 tabular-nums">&mdash;</p>
                <p id="kpi-window-label" class="mt-1 text-xs text-slate-500">For selected time slot</p>
            </div>

            <div class="bg-white border border-slate-200/80 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">My Loans</p>
                <p id="kpi-total-loans" class="mt-2 text-3xl font-semibold text-slate-900 tabular-nums">&mdash;</p>
                <p class="mt-1 text-xs text-slate-500">From <code class="text-slate-700">GET /loans</code></p>
            </div>

            <div class="bg-white border border-slate-200/80 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pending Loans</p>
                <p id="kpi-pending-loans" class="mt-2 text-3xl font-semibold text-amber-600 tabular-nums">&mdash;</p>
                <p class="mt-1 text-xs text-slate-500">Awaiting admin decision</p>
            </div>

            <div class="bg-white border border-slate-200/80 rounded-xl p-5 shadow-xs">
                <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Approved Loans</p>
                <p id="kpi-approved-loans" class="mt-2 text-3xl font-semibold text-indigo-600 tabular-nums">&mdash;</p>
                <p class="mt-1 text-xs text-slate-500">Ready for pickup / active</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Eligible Equipment Snapshot</h2>
                    <button type="button" data-jump-tab="availability"
                        class="text-xs font-medium text-indigo-600 hover:text-indigo-700 cursor-pointer">
                        Open Availability &rarr;
                    </button>
                </div>
                <div id="overview-equipment-preview" class="divide-y divide-slate-100 text-sm">
                    <p class="px-5 py-6 text-center text-slate-400">Loading available equipment...</p>
                </div>
            </div>

            <div class="bg-white border border-slate-200/80 rounded-xl overflow-hidden shadow-xs">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Recent Loans</h2>
                    <button type="button" data-jump-tab="loans"
                        class="text-xs font-medium text-indigo-600 hover:text-indigo-700 cursor-pointer">
                        View Loans &rarr;
                    </button>
                </div>
                <div id="overview-loans-preview" class="divide-y divide-slate-100 text-sm">
                    <p class="px-5 py-6 text-center text-slate-400">Loading your loans...</p>
                </div>
            </div>
        </div>
    </section>

    @include('sections.availability')
    @include('sections.bookings')
    @include('sections.loans')

    @can('manage-approvals')
        @include('sections.admin-approvals')
    @endcan

    @can('manage-maintenance')
        @include('sections.admin-maintenance')
    @endcan
@endsection
