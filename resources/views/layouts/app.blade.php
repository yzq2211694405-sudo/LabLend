@php
    $user = auth()->user();
    $canManageApprovals = \Illuminate\Support\Facades\Gate::allows('manage-approvals');
    $canManageMaintenance = \Illuminate\Support\Facades\Gate::allows('manage-maintenance');
    $isAdmin = $canManageApprovals || $canManageMaintenance;

    $lablendConfig = [
        'user' => $user
            ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_active' => (bool) $user->is_active,
            ]
            : null,
        'permissions' => [
            'manageApprovals' => $canManageApprovals,
            'manageMaintenance' => $canManageMaintenance,
        ],
        'routes' => [
            'availability' => url('/availability'),
            'bookingsStore' => url('/bookings'),
            'bookingsIndex' => url('/bookings'),
            'bookedSlots' => url('/bookings/slots'),
            'loansIndex' => url('/loans'),
            'loansStore' => url('/loans'),
            'approvalsIndex' => url('/admin/approvals'),
            'maintenanceIndex' => url('/admin/maintenance'),
            'bookingApprove' => url('/admin/bookings/__ID__/approve'),
            'bookingReject' => url('/admin/bookings/__ID__/reject'),
            'loanApprove' => url('/admin/loans/__ID__/approve'),
            'loanReject' => url('/admin/loans/__ID__/reject'),
            'itemCheckout' => url('/admin/items/__ID__/checkout'),
            'itemReturn' => url('/admin/items/__ID__/return'),
            'repairStore' => url('/admin/equipment/__ID__/repairs'),
            'equipmentClearHold' => url('/admin/equipment/__ID__/clear-hold'),
            'repairStart' => url('/admin/repairs/__ID__/start'),
            'repairInspect' => url('/admin/repairs/__ID__/inspect'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LabLend — FSKTM Lab & Equipment Portal')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-800">
    @include('partials.sidebar', [
        'canManageApprovals' => $canManageApprovals,
        'canManageMaintenance' => $canManageMaintenance,
    ])

    <div class="lg:pl-64 min-h-screen flex flex-col">
        {{-- Topbar ringkas --}}
        <header
            class="sticky top-0 z-30 h-16 bg-white/95 backdrop-blur border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" id="btn-sidebar-open" aria-label="Open menu"
                    class="lg:hidden rounded-lg border border-slate-200 bg-white p-2 text-slate-600 hover:bg-slate-50 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"
                        aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <div class="min-w-0">
                    <p id="topbar-title" class="text-sm font-semibold text-slate-900 truncate">Overview</p>
                    <p class="text-[11px] text-slate-500 truncate hidden sm:block">FSKTM Lab Room &amp; Equipment
                        Booking System</p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <span
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border {{ $isAdmin ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $isAdmin ? 'bg-indigo-500' : 'bg-emerald-500' }}"></span>
                    {{ $isAdmin ? 'Lab Admin' : 'Member' }}
                </span>
            </div>
        </header>

        <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
            @include('partials.alerts')
            @yield('content')
        </main>

        <footer class="border-t border-slate-200/80 bg-white mt-auto">
            <div
                class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
                <p class="font-medium text-slate-600">LabLend &middot; FSKTM Lab Room &amp; Equipment Booking System</p>
                <p>CCS3402 Database Application Development</p>
            </div>
        </footer>
    </div>

    <script>
        window.LABLEND_CONFIG = @json($lablendConfig);
    </script>
</body>

</html>
