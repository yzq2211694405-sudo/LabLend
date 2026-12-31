@php
    $isAdmin = $canManageApprovals || $canManageMaintenance;
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name ?? 'U')))
        ->filter()
        ->take(2)
        ->map(fn($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    $sidebarSurface = $isAdmin
        ? 'bg-slate-950 text-slate-200 border-r border-slate-800'
        : 'bg-white text-slate-700 border-r border-slate-200/80';

    $navGroupLabel = $isAdmin ? 'text-slate-500' : 'text-slate-400';

    $activeTabClass = $isAdmin ? 'bg-indigo-600 text-white shadow-xs' : 'bg-emerald-50 text-emerald-700 font-semibold';

    $inactiveTabClass = $isAdmin
        ? 'text-slate-300 hover:bg-slate-900 hover:text-white'
        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';

    $dividerClass = $isAdmin ? 'border-slate-800' : 'border-slate-200/80';
@endphp

{{-- Backdrop khusus mobile --}}
<div id="sidebar-backdrop" class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] hidden lg:hidden"
    aria-hidden="true"></div>

<aside id="app-sidebar" aria-label="Sidebar Navigation"
    class="fixed inset-y-0 left-0 z-50 w-64 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-out {{ $sidebarSurface }}">
    {{-- Brand --}}
    <div class="h-16 px-5 flex items-center justify-between border-b {{ $dividerClass }} shrink-0">
        <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
            <div
                class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-xs {{ $isAdmin ? 'bg-indigo-600 text-white' : 'bg-emerald-600 text-white' }}">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                    aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M9.75 3.104v5.714a2.25 2.25 0 0 1-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 0 1 4.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0 1 12 15a9.065 9.065 0 0 0-6.23-.693L5 14.5m14.8.8 1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0 1 12 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
                </svg>
            </div>
            <div class="leading-tight min-w-0">
                <span
                    class="block text-sm font-semibold truncate {{ $isAdmin ? 'text-white' : 'text-slate-900' }}">LabLend</span>
                <span class="block text-[11px] truncate {{ $isAdmin ? 'text-indigo-300' : 'text-emerald-600' }}">
                    {{ $isAdmin ? 'Admin Console' : 'Member Portal' }}
                </span>
            </div>
        </a>

        <button type="button" id="btn-sidebar-close" aria-label="Close sidebar"
            class="lg:hidden rounded-lg p-1.5 {{ $isAdmin ? 'text-slate-400 hover:bg-slate-800 hover:text-white' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900' }} cursor-pointer">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Menu Utama --}}
    <nav class="flex-1 overflow-y-auto px-3 py-5 space-y-6">
        <div>
            @unless (auth()->user()?->can('manage-approvals') || auth()->user()?->can('manage-maintenance'))
                <div class="space-y-1">
                    {{-- <button type="button" data-tab-btn="overview" data-tab-label="Overview"
                    data-active-class="{{ $activeTabClass }}" data-inactive-class="{{ $inactiveTabClass }}"
                    aria-current="page"
                    class="tab-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors cursor-pointer {{ $activeTabClass }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                    <span>Overview</span>
                </button> --}}

                    {{-- <button type="button" data-tab-btn="availability" data-tab-label="Equipment Availability"
                        data-active-class="{{ $activeTabClass }}" data-inactive-class="{{ $inactiveTabClass }}"
                        class="tab-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors cursor-pointer {{ $inactiveTabClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                        <span>Availability</span>
                    </button> --}}

                    <button type="button" data-tab-btn="bookings" data-tab-label="Lab Booking"
                        data-active-class="{{ $activeTabClass }}" data-inactive-class="{{ $inactiveTabClass }}"
                        class="tab-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors cursor-pointer {{ $inactiveTabClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                        </svg>
                        <span>Lab Booking</span>
                    </button>

                    <button type="button" data-tab-btn="loans" data-tab-label="Equipment Loans"
                        data-active-class="{{ $activeTabClass }}" data-inactive-class="{{ $inactiveTabClass }}"
                        class="tab-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors cursor-pointer {{ $inactiveTabClass }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M20.25 7.5l-.625 10.632a2.25 2.25 0 0 1-2.247 2.118H6.622a2.25 2.25 0 0 1-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z" />
                        </svg>
                        <span>Equipment Loans</span>
                    </button>
                </div>
            @endunless
        </div>

        @canany(['manage-approvals', 'manage-maintenance'])
            <div>
                <p class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider {{ $navGroupLabel }}">
                    Administration
                </p>
                <div class="space-y-1">
                    @can('manage-approvals')
                        <button type="button" data-tab-btn="approvals" data-tab-label="Approvals Queue"
                            data-active-class="{{ $activeTabClass }}" data-inactive-class="{{ $inactiveTabClass }}"
                            class="tab-btn w-full flex items-start justify-between gap-2 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors cursor-pointer {{ $inactiveTabClass }}">
                            <span class="flex items-center gap-3">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <span class=" text-left">Lab Booking Approvals</span>
                            </span>
                            <span id="sidebar-approvals-badge"
                                class="hidden min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-400 text-slate-950 text-[11px] font-bold tabular-nums">
                                0
                            </span>
                        </button>
                    @endcan

                    @can('manage-resources')
                        <button type="button" data-tab-btn="resources" data-tab-label="Resource Management"
                            data-active-class="{{ $activeTabClass }}" data-inactive-class="{{ $inactiveTabClass }}"
                            class="tab-btn flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium cursor-pointer {{ $inactiveTabClass }}">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/>
                            </svg>
                            Resource Management
                        </button>
                    @endcan
                    @can('manage-maintenance')
                        <button type="button" data-tab-btn="maintenance" data-tab-label="Equipment & Maintenance"
                            data-active-class="{{ $activeTabClass }}" data-inactive-class="{{ $inactiveTabClass }}"
                            class="tab-btn w-full flex items-start justify-between gap-2 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors cursor-pointer {{ $inactiveTabClass }}">
                            <span class="flex items-start gap-3">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z" />
                                </svg>
                                <span class="text-left">Equipment Approvals & Maintenance
                                </span>
                            </span>
                            <span id="sidebar-maintenance-badge"
                                class="hidden min-w-[20px] h-5 px-1.5 inline-flex items-center justify-center rounded-full bg-amber-400 text-slate-950 text-[11px] font-bold tabular-nums">
                                0
                            </span>
                        </button>
                    @endcan
                </div>
            </div>
        @endcanany
    </nav>

    {{-- Profil & Sign Out --}}
    <div class="p-4 border-t {{ $dividerClass }} shrink-0 space-y-3">
        <div class="flex items-center gap-3 min-w-0">
            <div
                class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-semibold shrink-0 {{ $isAdmin ? 'bg-indigo-500/20 text-indigo-200 ring-1 ring-indigo-400/30' : 'bg-emerald-100 text-emerald-700' }}">
                {{ $initials ?: 'U' }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold truncate {{ $isAdmin ? 'text-white' : 'text-slate-900' }}">
                    {{ $user->name }}</p>
                <p class="text-[11px] truncate {{ $isAdmin ? 'text-slate-400' : 'text-slate-500' }}">
                    {{ $user->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                class="w-full inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition-colors cursor-pointer {{ $isAdmin ? 'bg-slate-900 border border-slate-700 text-slate-200 hover:bg-slate-800' : 'bg-slate-50 border border-slate-300 text-slate-700 hover:bg-slate-100' }}">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                </svg>
                <span>Sign Out</span>
            </button>
        </form>
    </div>
</aside>
